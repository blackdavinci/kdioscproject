<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Support;

use App\Enums\AnnualPlanStatus;
use App\Filament\App\Resources\AnnualPlans\AnnualPlanResource;
use App\Filament\App\Support\OrganizationAccess;
use App\Models\AnnualPlan;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Validation du plan annuel par la direction (CDC v2.5 §8.2 : permission de
 * direction, portée par l'admin tant qu'il n'y a pas de permission dédiée).
 */
final class AnnualPlanStatusActions
{
    public static function validate(): Action
    {
        return Action::make('validatePlan')
            ->label('Valider le plan')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (AnnualPlan $record): bool => OrganizationAccess::canManage() && ! $record->isValidated())
            ->requiresConfirmation()
            ->modalHeading('Valider le plan de l’année ?')
            ->modalDescription('Les objectifs ne pourront plus être modifiés tant que le plan est validé. Les activités pourront toujours y être rattachées.')
            ->modalSubmitActionLabel('Valider')
            ->action(function (AnnualPlan $record, Action $action): void {
                if (! $record->objectives()->exists()) {
                    Notification::make()->danger()->title('Ajoutez au moins un objectif avant de valider le plan.')->send();
                    $action->halt();
                }

                $record->update([
                    'status' => AnnualPlanStatus::Valide,
                    'validated_at' => now(),
                    'validated_by' => Filament::auth()->id(),
                ]);

                Notification::make()->success()->title('Plan validé')->send();

                // Recharge la fiche : la liste des objectifs passe en lecture seule.
                $action->redirect(AnnualPlanResource::getUrl('view', ['record' => $record]));
            });
    }

    public static function reopen(): Action
    {
        return Action::make('reopenPlan')
            ->label('Repasser en préparation')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (AnnualPlan $record): bool => OrganizationAccess::canManage() && $record->isValidated())
            ->requiresConfirmation()
            ->modalHeading('Repasser le plan en préparation ?')
            ->modalDescription('Le plan pourra de nouveau être modifié ; il faudra le valider à nouveau.')
            ->action(function (AnnualPlan $record, Action $action): void {
                $record->update([
                    'status' => AnnualPlanStatus::Brouillon,
                    'validated_at' => null,
                    'validated_by' => null,
                ]);

                Notification::make()->success()->title('Plan repassé en préparation')->send();

                $action->redirect(AnnualPlanResource::getUrl('view', ['record' => $record]));
            });
    }
}
