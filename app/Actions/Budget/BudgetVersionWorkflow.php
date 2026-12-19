<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Enums\BudgetVersionStatus;
use App\Enums\DirectionPermission;
use App\Filament\App\Resources\BudgetVersions\BudgetVersionResource;
use App\Models\BudgetLine;
use App\Models\BudgetVersion;
use App\Models\BudgetVersionLine;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Support\Direction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Budget versionné (CDC v2.5 §6.6, RM-12).
 *
 * Préparer une version recopie les lignes en vigueur ; on y change les
 * montants et on y ajoute des lignes. Soumise, elle attend le titulaire du
 * pouvoir « approuver les budgets ». Approuvée, elle passe en vigueur : ses
 * montants sont reportés sur les lignes (l'« approuvé ») et la version
 * précédente devient « remplacée », toujours consultable.
 */
final class BudgetVersionWorkflow
{
    /** Le chef de projet du projet, le responsable financier ou l'admin préparent le budget. */
    public static function canPrepare(User $user, Project $project): bool
    {
        if ($user->hasAnyRole(['admin', 'responsable_financier'])) {
            return true;
        }

        return $user->hasRole('chef_projet')
            && $project->members()->where('user_id', $user->id)->exists();
    }

    public static function openVersion(Project $project): ?BudgetVersion
    {
        return $project->budgetVersions()
            ->whereIn('status', [BudgetVersionStatus::Brouillon->value, BudgetVersionStatus::Soumise->value])
            ->first();
    }

    /**
     * Ouvre une nouvelle version en recopiant les lignes du projet.
     */
    public static function prepare(Project $project, User $user, ?string $reason = null): BudgetVersion
    {
        if (! self::canPrepare($user, $project)) {
            throw ValidationException::withMessages(['project_id' => 'Seuls le chef de projet du projet, le responsable financier ou l’admin préparent le budget.']);
        }

        if (self::openVersion($project) instanceof BudgetVersion) {
            throw ValidationException::withMessages(['project_id' => 'Une version du budget de ce projet est déjà en préparation ou à approuver.']);
        }

        return DB::transaction(function () use ($project, $user, $reason): BudgetVersion {
            $inForce = $project->budgetInForce();
            $number = (int) $project->budgetVersions()->withTrashed()->max('number') + 1;

            $version = BudgetVersion::create([
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'number' => $number,
                'status' => BudgetVersionStatus::Brouillon,
                'reason' => $reason,
                'created_by' => $user->id,
            ]);

            foreach (BudgetLine::query()->where('project_id', $project->id)->orderBy('label')->get() as $line) {
                BudgetVersionLine::create([
                    'organization_id' => $project->organization_id,
                    'budget_version_id' => $version->id,
                    'budget_line_id' => $line->id,
                    'budget_category_id' => $line->budget_category_id,
                    'donor_id' => $line->donor_id,
                    'label' => $line->label,
                    'amount' => $line->amount,
                    'previous_amount' => $inForce instanceof BudgetVersion ? $line->amount : null,
                ]);
            }

            return $version;
        });
    }

    public static function canEdit(User $user, BudgetVersion $version): bool
    {
        return $version->status === BudgetVersionStatus::Brouillon
            && $version->project instanceof Project
            && self::canPrepare($user, $version->project);
    }

    /**
     * Une ligne ne peut descendre sous ce qui y est déjà réalisé.
     *
     * @return array<string, string> erreurs par libellé de ligne
     */
    public static function belowRealised(BudgetVersion $version): array
    {
        $errors = [];

        foreach ($version->lines()->with('budgetLine')->get() as $line) {
            $spent = $line->budgetLine?->spent() ?? 0;

            if ($line->amount < $spent) {
                $errors[$line->label] = '« '.$line->label.' » : '.$version->money($line->amount).' est inférieur au réalisé ('.$version->money($spent).').';
            }
        }

        return $errors;
    }

    public static function submit(BudgetVersion $version, User $user): void
    {
        if (! self::canEdit($user, $version)) {
            throw ValidationException::withMessages(['version' => 'Cette version ne peut pas être soumise.']);
        }

        if (! $version->lines()->exists()) {
            throw ValidationException::withMessages(['version' => 'La version n’a aucune ligne.']);
        }

        if (($errors = self::belowRealised($version)) !== []) {
            throw ValidationException::withMessages(['version' => implode(' ', $errors)]);
        }

        $version->update([
            'status' => BudgetVersionStatus::Soumise,
            'submitted_by' => $user->id,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ]);

        foreach (Direction::holders($version->organization_id, DirectionPermission::ApprouverBudgets) as $approver) {
            if ($approver->id !== $user->id && $approver->isActive()) {
                self::notify($approver, $version, 'Budget à approuver', $version->name().' · '.$version->project?->title, 'warning');
            }
        }
    }

    public static function whyCannotDecide(User $user, BudgetVersion $version): ?string
    {
        if ($version->status !== BudgetVersionStatus::Soumise) {
            return 'Cette version n’attend pas d’approbation.';
        }

        return Direction::can($user, DirectionPermission::ApprouverBudgets)
            ? null
            : 'Seul le titulaire du pouvoir « approuver les budgets » peut décider.';
    }

    public static function canDecide(User $user, BudgetVersion $version): bool
    {
        return self::whyCannotDecide($user, $version) === null;
    }

    /**
     * Met la version en vigueur et reporte ses montants sur les lignes.
     */
    public static function approve(BudgetVersion $version, User $user): void
    {
        if (($why = self::whyCannotDecide($user, $version)) !== null) {
            throw ValidationException::withMessages(['version' => $why]);
        }

        if (($errors = self::belowRealised($version)) !== []) {
            throw ValidationException::withMessages(['version' => implode(' ', $errors)]);
        }

        DB::transaction(function () use ($version, $user): void {
            BudgetVersion::query()
                ->where('project_id', $version->project_id)
                ->where('status', BudgetVersionStatus::EnVigueur->value)
                ->update(['status' => BudgetVersionStatus::Remplacee->value]);

            foreach ($version->lines()->get() as $line) {
                $budgetLine = $line->budget_line_id !== null ? BudgetLine::query()->find($line->budget_line_id) : null;

                if ($budgetLine instanceof BudgetLine) {
                    $budgetLine->update([
                        'amount' => $line->amount,
                        'label' => $line->label,
                        'budget_category_id' => $line->budget_category_id,
                        'donor_id' => $line->donor_id,
                    ]);

                    continue;
                }

                $created = BudgetLine::create([
                    'organization_id' => $version->organization_id,
                    'project_id' => $version->project_id,
                    'budget_category_id' => $line->budget_category_id,
                    'donor_id' => $line->donor_id,
                    'label' => $line->label,
                    'amount' => $line->amount,
                ]);
                $line->update(['budget_line_id' => $created->id]);
            }

            $version->update([
                'status' => BudgetVersionStatus::EnVigueur,
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);
        });

        $submitter = $version->submitted_by !== null ? User::query()->find($version->submitted_by) : null;
        if ($submitter instanceof User && $submitter->id !== $user->id) {
            self::notify($submitter, $version, 'Budget approuvé', $version->name().' · '.$version->project?->title.' est en vigueur.', 'success');
        }
    }

    /** Refus avec motif : la version repasse en préparation. */
    public static function reject(BudgetVersion $version, User $user, string $reason): void
    {
        if (($why = self::whyCannotDecide($user, $version)) !== null) {
            throw ValidationException::withMessages(['version' => $why]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Le motif du refus est obligatoire.']);
        }

        $version->update([
            'status' => BudgetVersionStatus::Brouillon,
            'rejection_reason' => $reason,
        ]);

        $submitter = $version->submitted_by !== null ? User::query()->find($version->submitted_by) : null;
        if ($submitter instanceof User) {
            self::notify($submitter, $version, 'Budget renvoyé en préparation', $reason, 'danger');
        }
    }

    private static function notify(User $user, BudgetVersion $version, string $title, string $body, string $status): void
    {
        Notification::make()
            ->title($title)
            ->body($body)
            ->status($status)
            ->actions([
                Action::make('open')->label('Voir la version')->url(BudgetVersionResource::getUrl('view', ['record' => $version], panel: 'app', tenant: Organization::find($version->organization_id))),
            ])
            ->sendToDatabase($user);
    }
}
