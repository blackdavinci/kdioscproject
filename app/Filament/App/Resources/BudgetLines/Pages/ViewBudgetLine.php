<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetLines\Pages;

use App\Filament\App\Resources\BudgetLines\BudgetLineResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche en lecture seule : la modification passe par « Mettre à jour ».
 */
class ViewBudgetLine extends ViewRecord
{
    protected static string $resource = BudgetLineResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('label');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => BudgetLineResource::canEdit($this->getRecord())),
        ];
    }
}
