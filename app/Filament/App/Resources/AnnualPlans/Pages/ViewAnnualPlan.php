<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Pages;

use App\Filament\App\Resources\AnnualPlans\AnnualPlanResource;
use App\Filament\App\Resources\AnnualPlans\Support\AnnualPlanStatusActions;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche du plan : lecture seule ; objectifs gérés dessous tant que le plan
 * est en préparation.
 */
class ViewAnnualPlan extends ViewRecord
{
    protected static string $resource = AnnualPlanResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('year')
                ->label('Vue de l’année')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('gray')
                ->url(fn (): string => AnnualPlanResource::getUrl('year', ['record' => $this->getRecord()])),
            AnnualPlanStatusActions::validate(),
            AnnualPlanStatusActions::reopen(),
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => AnnualPlanResource::canEdit($this->getRecord())),
        ];
    }
}
