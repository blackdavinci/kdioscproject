<?php

declare(strict_types=1);

namespace App\Actions\Expenses;

use App\Actions\Advances\AdvanceWorkflow;
use App\Enums\DirectionPermission;
use App\Enums\ExpensePaymentMethod;
use App\Enums\ExpenseStatus;
use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Models\Organization;
use App\Models\User;
use App\Support\Conversion;
use App\Support\Direction;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Circuit d'une dépense en MVP 1 (CDC v2.5 §6.6) :
 * demande → validation à un niveau, par une autre personne que le demandeur
 * (RM-10) → paiements constatés, en une ou plusieurs fois.
 *
 * Matrice de validation : sous le seuil, le chef de projet du projet ou le
 * responsable financier ; au-dessus, la direction (rôle admin tant que la
 * permission « valider au-delà du seuil » n'est pas attribuable à part).
 */
final class ExpenseWorkflow
{
    /**
     * Seuil de validation de l'organisation, saisi en unités de sa devise et
     * rendu en plus petite unité ; null = pas de seuil.
     */
    public static function threshold(?Organization $organization): ?int
    {
        $value = data_get($organization?->settings, 'finance.validation_threshold');

        return $organization instanceof Organization && is_numeric($value) && (float) $value > 0
            ? Money::toMinor($value, $organization->currency ?: 'GNF')
            : null;
    }

    /**
     * Un montant dépasse-t-il le seuil ? Il est ramené dans la devise de
     * l'organisation ; faute de taux pour le faire, on le considère au-dessus
     * (la direction valide) plutôt que de laisser passer.
     */
    public static function exceedsThreshold(string $organizationId, int $minor, string $currency, Carbon|string|null $date = null): bool
    {
        $organization = Organization::find($organizationId);
        $threshold = self::threshold($organization);

        if ($threshold === null || ! $organization instanceof Organization) {
            return false;
        }

        $inOrgCurrency = Conversion::toOrganization($minor, $currency, $organization, $date);

        return $inOrgCurrency === null || $inOrgCurrency > $threshold;
    }

    public static function isAboveThreshold(Expense $expense): bool
    {
        return self::exceedsThreshold($expense->organization_id, $expense->original_amount, $expense->original_currency, $expense->spent_on);
    }

    /** Raison pour laquelle $user ne peut pas décider de la dépense, ou null s'il le peut. */
    public static function whyCannotDecide(User $user, Expense $expense): ?string
    {
        if (! $expense->isPending()) {
            return 'Cette dépense a déjà été traitée.';
        }

        if ($expense->recorded_by === $user->id) {
            return 'Vous avez demandé cette dépense : une autre personne doit la valider.';
        }

        // Justification d'avance : le responsable financier l'accepte, jamais le bénéficiaire.
        if ($expense->advance_id !== null) {
            return AdvanceWorkflow::whyCannotAcceptJustification($user, $expense);
        }

        if (self::isAboveThreshold($expense)) {
            return Direction::can($user, DirectionPermission::ValiderAuDelaSeuil) ? null : 'Au-delà du seuil, seule la direction peut valider cette dépense.';
        }

        if ($user->hasAnyRole(['admin', 'responsable_financier'])) {
            return null;
        }

        if ($user->hasRole('chef_projet') && $expense->project()->whereHas('members', fn ($m) => $m->where('user_id', $user->id))->exists()) {
            return null;
        }

        return 'Seuls le chef de projet du projet ou le responsable financier peuvent valider cette dépense.';
    }

    public static function canDecide(User $user, Expense $expense): bool
    {
        return self::whyCannotDecide($user, $expense) === null;
    }

    public static function validate(Expense $expense, User $user): void
    {
        self::guardDecision($expense, $user);

        DB::transaction(function () use ($expense, $user): void {
            $expense->update([
                'status' => ExpenseStatus::Validee,
                'decided_by' => $user->id,
                'decided_at' => now(),
                'rejection_reason' => null,
            ]);

            // RM-11 : une justification acceptée est réglée par imputation sur l'avance.
            AdvanceWorkflow::settle($expense, $user);
        });

        self::notifyRequester($expense, 'Dépense validée', "« {$expense->label} » a été validée par {$user->getFilamentName()}.", 'success');
    }

    public static function reject(Expense $expense, User $user, string $reason): void
    {
        self::guardDecision($expense, $user);

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Le motif du refus est obligatoire.']);
        }

        $expense->update([
            'status' => ExpenseStatus::Rejetee,
            'decided_by' => $user->id,
            'decided_at' => now(),
            'rejection_reason' => trim($reason),
        ]);

        self::notifyRequester($expense, 'Dépense refusée', "« {$expense->label} » a été refusée : {$expense->rejection_reason}", 'danger');
    }

    /** Constater un paiement : responsable financier (ou admin), sur une dépense validée. */
    public static function canRecordPayment(User $user, Expense $expense): bool
    {
        return $user->hasAnyRole(['admin', 'responsable_financier'])
            && $expense->isValidated()
            && $expense->remainingToPayOriginal() > 0;
    }

    /**
     * Constate un paiement, en devise d'origine de la dépense ($amount en plus
     * petite unité). Sa contre-valeur est calculée au taux figé de la dépense.
     */
    public static function recordPayment(Expense $expense, User $user, int $amount, Carbon|string $paidOn, ExpensePaymentMethod|string $method, ?string $reference = null): ExpensePayment
    {
        if (! $user->hasAnyRole(['admin', 'responsable_financier'])) {
            throw ValidationException::withMessages(['amount' => 'Seul le responsable financier peut constater un paiement.']);
        }

        return DB::transaction(function () use ($expense, $user, $amount, $paidOn, $method, $reference): ExpensePayment {
            // Verrou : deux paiements simultanés ne doivent pas dépasser le montant.
            /** @var Expense $locked */
            $locked = Expense::query()->whereKey($expense->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isValidated()) {
                throw ValidationException::withMessages(['amount' => 'Seule une dépense validée peut être payée.']);
            }

            $remaining = $locked->remainingToPayOriginal();

            if ($amount <= 0 || $amount > $remaining) {
                throw ValidationException::withMessages(['amount' => 'Le montant doit être compris entre 1 et '.Money::format($remaining, $locked->original_currency, false).' '.$locked->original_currency.' (reste à payer).']);
            }

            return $locked->payments()->create([
                'organization_id' => $locked->organization_id,
                'original_amount' => $amount,
                'amount' => $locked->counterFor($amount),
                'paid_on' => Carbon::parse($paidOn)->toDateString(),
                'method' => $method instanceof ExpensePaymentMethod ? $method : ExpensePaymentMethod::from($method),
                'reference' => filled($reference) ? $reference : null,
                'recorded_by' => $user->id,
            ]);
        });
    }

    /**
     * Personnes qui peuvent valider la dépense, prévenues à sa création.
     *
     * @return Collection<int, User>
     */
    public static function validators(Expense $expense): Collection
    {
        return User::query()
            ->whereKeyNot($expense->recorded_by)
            ->get()
            ->filter(fn (User $u): bool => $u->isActive() && self::canDecide($u, $expense))
            ->values();
    }

    public static function notifyValidators(Expense $expense): void
    {
        $amount = Money::format($expense->original_amount, $expense->original_currency);

        foreach (self::validators($expense) as $validator) {
            Notification::make()
                ->title('Dépense à valider')
                ->body("« {$expense->label} » · {$amount}")
                ->icon('heroicon-o-receipt-percent')
                ->warning()
                ->actions([
                    Action::make('open')->label('Voir la dépense')->url(self::url($expense)),
                ])
                ->sendToDatabase($validator);
        }
    }

    private static function url(Expense $expense): string
    {
        return ExpenseResource::getUrl('view', ['record' => $expense], panel: 'app', tenant: Organization::find($expense->organization_id));
    }

    private static function guardDecision(Expense $expense, User $user): void
    {
        $reason = self::whyCannotDecide($user, $expense);

        if ($reason !== null) {
            throw ValidationException::withMessages(['status' => $reason]);
        }
    }

    private static function notifyRequester(Expense $expense, string $title, string $body, string $status): void
    {
        $requester = $expense->requester;

        if (! $requester instanceof User) {
            return;
        }

        Notification::make()
            ->title($title)
            ->body($body)
            ->status($status)
            ->actions([
                Action::make('open')->label('Voir la dépense')->url(self::url($expense)),
            ])
            ->sendToDatabase($requester);
    }
}
