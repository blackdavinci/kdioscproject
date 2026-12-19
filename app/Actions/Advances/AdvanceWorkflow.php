<?php

declare(strict_types=1);

namespace App\Actions\Advances;

use App\Actions\Expenses\ExpenseWorkflow;
use App\Enums\AdvanceStatus;
use App\Enums\DirectionPermission;
use App\Enums\ExpenseKind;
use App\Enums\ExpensePaymentMethod;
use App\Enums\ExpenseStatus;
use App\Enums\RateSource;
use App\Filament\App\Resources\Advances\AdvanceResource;
use App\Models\Advance;
use App\Models\AdvanceSettlement;
use App\Models\BudgetLine;
use App\Models\Expense;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Support\Conversion;
use App\Support\Direction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Avances aux agents, version simple du MVP 1 (CDC v2.5 §6.6).
 *
 * demande → validation (autre personne que le demandeur et le bénéficiaire)
 * → versement constaté (responsable financier) → justifications par des
 * dépenses, acceptées par le responsable financier (jamais le bénéficiaire)
 * et réglées par imputation sur l'avance (RM-11) → remboursement du reliquat
 * → clôture.
 */
final class AdvanceWorkflow
{
    public const DEFAULT_JUSTIFICATION_DAYS = 30;

    public static function justificationDays(?Organization $organization): int
    {
        $value = data_get($organization?->settings, 'finance.advance_justification_days');

        return is_numeric($value) && (int) $value > 0 ? (int) $value : self::DEFAULT_JUSTIFICATION_DAYS;
    }

    public static function isFinance(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'responsable_financier']);
    }

    // ── Validation de la demande ────────────────────────────────────────

    public static function whyCannotDecide(User $user, Advance $advance): ?string
    {
        if ($advance->status !== AdvanceStatus::Demandee) {
            return 'Cette avance a déjà été traitée.';
        }

        if ($advance->requested_by === $user->id) {
            return 'Vous avez demandé cette avance : une autre personne doit la valider.';
        }

        if ($advance->beneficiary_id === $user->id) {
            return 'Vous êtes le bénéficiaire de cette avance : une autre personne doit la valider.';
        }

        if (ExpenseWorkflow::exceedsThreshold($advance->organization_id, $advance->amount_requested, $advance->currency, $advance->created_at)) {
            return Direction::can($user, DirectionPermission::ValiderAuDelaSeuil) ? null : 'Au-delà du seuil, seule la direction peut valider cette avance.';
        }

        if (self::isFinance($user)) {
            return null;
        }

        if ($user->hasRole('chef_projet') && $advance->project()->whereHas('members', fn ($m) => $m->where('user_id', $user->id))->exists()) {
            return null;
        }

        return 'Seuls le chef de projet du projet ou le responsable financier peuvent valider cette avance.';
    }

    public static function canDecide(User $user, Advance $advance): bool
    {
        return self::whyCannotDecide($user, $advance) === null;
    }

    public static function validate(Advance $advance, User $user): void
    {
        self::guard(self::whyCannotDecide($user, $advance));

        $advance->update([
            'status' => AdvanceStatus::Validee,
            'decided_by' => $user->id,
            'decided_at' => now(),
            'rejection_reason' => null,
        ]);

        self::notify($advance->beneficiary, $advance, 'Avance validée', "« {$advance->purpose} » a été validée. Elle vous sera versée par le responsable financier.", 'success');
    }

    public static function reject(Advance $advance, User $user, string $reason): void
    {
        self::guard(self::whyCannotDecide($user, $advance));

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Le motif du refus est obligatoire.']);
        }

        $advance->update([
            'status' => AdvanceStatus::Rejetee,
            'decided_by' => $user->id,
            'decided_at' => now(),
            'rejection_reason' => trim($reason),
        ]);

        self::notify($advance->requester, $advance, 'Avance refusée', "« {$advance->purpose} » a été refusée : {$advance->rejection_reason}", 'danger');
    }

    // ── Versement ───────────────────────────────────────────────────────

    public static function canDisburse(User $user, Advance $advance): bool
    {
        return self::isFinance($user) && $advance->status === AdvanceStatus::Validee;
    }

    /**
     * Constate le versement ($amount en plus petite unité de la devise de
     * l'avance) et fige le taux vers la devise du projet (RM-09).
     *
     * @param  float|int|string|null  $manualRate  « 1 devise du projet = X devise de l'avance », sinon taux trouvé
     */
    public static function disburse(Advance $advance, User $user, int $amount, Carbon|string $on, ExpensePaymentMethod|string $method, ?string $reference = null, float|int|string|null $manualRate = null): void
    {
        self::guard(self::canDisburse($user, $advance) ? null : 'Seul le responsable financier verse une avance validée.');

        if ($amount <= 0 || $amount > $advance->amount_requested) {
            throw ValidationException::withMessages(['amount' => 'Le montant versé doit être compris entre 1 et '.$advance->money($advance->amount_requested).' (montant validé).']);
        }

        $date = Carbon::parse($on)->startOfDay();
        $conversion = Conversion::freeze(Project::query()->whereKey($advance->project_id)->firstOrFail(), $advance->currency, $amount, $date, $manualRate);

        $advance->update([
            'status' => AdvanceStatus::Versee,
            'disbursed' => $amount,
            'disbursed_counter' => $conversion['amount'],
            'rate' => $conversion['rate'],
            'rate_date' => $conversion['rate_date'],
            'rate_source' => $conversion['rate_source'],
            'disbursed_on' => $date->toDateString(),
            'disbursement_method' => $method instanceof ExpensePaymentMethod ? $method : ExpensePaymentMethod::from($method),
            'disbursement_reference' => filled($reference) ? $reference : null,
            'disbursed_by' => $user->id,
            'justify_by' => $date->copy()->addDays(self::justificationDays(Organization::find($advance->organization_id)))->toDateString(),
        ]);

        self::notify($advance->beneficiary, $advance, 'Avance versée', $advance->money($amount)." versés pour « {$advance->purpose} ». À justifier avant le {$advance->justify_by?->format('d/m/Y')}.", 'info');
    }

    // ── Justification ───────────────────────────────────────────────────

    /** Le bénéficiaire, ou le service financier pour son compte, présente des dépenses. */
    public static function canJustify(User $user, Advance $advance): bool
    {
        return $advance->isDisbursed()
            && ($advance->beneficiary_id === $user->id || self::isFinance($user));
    }

    /**
     * Crée une dépense « à valider » rattachée à l'avance. Elle suit ensuite le
     * circuit des dépenses ; son acceptation l'impute sur l'avance.
     *
     * Le montant ($data['amount'], plus petite unité) est dans la devise de
     * l'avance ; la dépense reprend le taux figé au versement : c'est l'argent
     * de l'avance, converti ce jour-là, qui a été dépensé.
     *
     * @param  array<string, mixed>  $data  budget_line_id, label, amount, spent_on, activity_id
     */
    public static function submitJustification(Advance $advance, User $user, array $data): Expense
    {
        self::guard(self::canJustify($user, $advance) ? null : 'Seul le bénéficiaire (ou le service financier) justifie une avance versée.');

        $line = BudgetLine::query()->whereKey($data['budget_line_id'] ?? null)->where('project_id', $advance->project_id)->first();

        if (! $line instanceof BudgetLine) {
            throw ValidationException::withMessages(['budget_line_id' => 'La ligne budgétaire doit appartenir au projet de l’avance.']);
        }

        $amount = is_numeric($data['amount'] ?? null) ? (int) $data['amount'] : 0;
        self::guard($amount > 0 ? null : 'Le montant doit être positif.', 'amount');

        $expense = Expense::create([
            'organization_id' => $advance->organization_id,
            'project_id' => $advance->project_id,
            'budget_line_id' => $line->id,
            'activity_id' => $data['activity_id'] ?? null,
            'advance_id' => $advance->id,
            'kind' => ExpenseKind::Realisee,
            'status' => ExpenseStatus::Demandee,
            'label' => (string) $data['label'],
            'original_amount' => $amount,
            'original_currency' => $advance->currency,
            'rate' => $advance->rate ?? 1,
            'rate_date' => $advance->rate_date ?? $advance->disbursed_on,
            'rate_source' => $advance->rate_source ?? RateSource::Identique,
            'amount' => $advance->counter($amount),
            'spent_on' => $data['spent_on'],
            'recorded_by' => $user->id,
        ]);

        foreach (self::financeTeam($advance)->reject(fn (User $u): bool => $u->id === $user->id || $u->id === $advance->beneficiary_id) as $validator) {
            self::notify($validator, $advance, 'Justification d’avance à accepter', "« {$expense->label} » · ".$advance->money($amount), 'warning');
        }

        return $expense;
    }

    /**
     * Règle d'acceptation d'une justification, appelée par ExpenseWorkflow :
     * responsable financier (ou admin), jamais le bénéficiaire de l'avance.
     */
    public static function whyCannotAcceptJustification(User $user, Expense $expense): ?string
    {
        $advance = $expense->advance;

        if (! $advance instanceof Advance) {
            return null;
        }

        if ($advance->beneficiary_id === $user->id) {
            return 'Vous êtes le bénéficiaire de l’avance : une autre personne doit accepter cette justification.';
        }

        return self::isFinance($user) ? null : 'Seul le responsable financier accepte la justification d’une avance.';
    }

    /**
     * Impute une justification acceptée sur l'avance, dans la limite du reste à
     * justifier. Le surplus éventuel reste à payer par un paiement direct.
     */
    public static function settle(Expense $expense, User $user): ?AdvanceSettlement
    {
        if ($expense->advance_id === null) {
            return null;
        }

        return DB::transaction(function () use ($expense, $user): ?AdvanceSettlement {
            /** @var Advance $advance */
            $advance = Advance::query()->whereKey($expense->advance_id)->lockForUpdate()->firstOrFail();
            $amount = min($expense->original_amount, $advance->remainingToJustify());

            if ($amount <= 0 || $expense->settlement()->exists()) {
                return null;
            }

            return AdvanceSettlement::create([
                'organization_id' => $advance->organization_id,
                'advance_id' => $advance->id,
                'expense_id' => $expense->id,
                'amount' => $amount,
                'counter_amount' => $expense->counterFor($amount),
                'created_by' => $user->id,
            ]);
        });
    }

    // ── Remboursement et clôture ────────────────────────────────────────

    public static function canRefund(User $user, Advance $advance): bool
    {
        return self::isFinance($user) && $advance->isDisbursed() && $advance->remainingToJustify() > 0;
    }

    public static function refund(Advance $advance, User $user, int $amount, Carbon|string $on, ?string $reference = null): void
    {
        self::guard(self::isFinance($user) && $advance->isDisbursed() ? null : 'Seul le responsable financier enregistre un remboursement.');

        DB::transaction(function () use ($advance, $amount, $on, $reference): void {
            /** @var Advance $locked */
            $locked = Advance::query()->whereKey($advance->getKey())->lockForUpdate()->firstOrFail();
            $remaining = $locked->remainingToJustify();

            if ($amount <= 0 || $amount > $remaining) {
                throw ValidationException::withMessages(['amount' => 'Le remboursement doit être compris entre 1 et '.$locked->money($remaining).' (reste à justifier).']);
            }

            $locked->update([
                'refunded' => $locked->refunded + $amount,
                'refunded_counter' => $locked->refunded_counter + $locked->counter($amount),
                'refunded_on' => Carbon::parse($on)->toDateString(),
                'refund_reference' => filled($reference) ? $reference : $locked->refund_reference,
            ]);
        });

        $advance->refresh();
    }

    public static function whyCannotClose(User $user, Advance $advance): ?string
    {
        if (! self::isFinance($user) || ! $advance->isDisbursed()) {
            return 'Seul le responsable financier clôture une avance versée.';
        }

        if ($advance->pendingJustificationsAmount() > 0) {
            return 'Des justifications attendent encore d’être acceptées ou refusées.';
        }

        if ($advance->remainingToJustify() > 0) {
            return 'Il reste '.$advance->money($advance->remainingToJustify()).' à justifier ou à rembourser.';
        }

        return null;
    }

    public static function close(Advance $advance, User $user): void
    {
        self::guard(self::whyCannotClose($user, $advance));

        $advance->update([
            'status' => AdvanceStatus::Cloturee,
            'closed_at' => now(),
            'closed_by' => $user->id,
        ]);
    }

    // ── Avis ────────────────────────────────────────────────────────────

    public static function notifyValidators(Advance $advance): void
    {
        $validators = User::query()->get()->filter(fn (User $u): bool => $u->isActive() && self::canDecide($u, $advance));

        foreach ($validators as $validator) {
            self::notify($validator, $advance, 'Avance à valider', "« {$advance->purpose} » · ".$advance->money($advance->amount_requested), 'warning');
        }
    }

    /**
     * Responsables financiers et administrateurs de l'organisation de l'avance.
     *
     * @return Collection<int, User>
     */
    public static function financeTeam(Advance $advance): Collection
    {
        return User::query()
            ->where('organization_id', $advance->organization_id)
            ->get()
            ->filter(fn (User $u): bool => $u->isActive() && self::isFinance($u))
            ->values();
    }

    public static function notify(?User $user, Advance $advance, string $title, string $body, string $status): void
    {
        if (! $user instanceof User) {
            return;
        }

        Notification::make()
            ->title($title)
            ->body($body)
            ->status($status)
            ->actions([
                Action::make('open')->label('Voir l’avance')->url(AdvanceResource::getUrl('view', ['record' => $advance], panel: 'app', tenant: Organization::find($advance->organization_id))),
            ])
            ->sendToDatabase($user);
    }

    private static function guard(?string $reason, string $field = 'status'): void
    {
        if ($reason !== null) {
            throw ValidationException::withMessages([$field => $reason]);
        }
    }
}
