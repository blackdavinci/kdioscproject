<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Pages;

use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Filament\App\Resources\Expenses\Support\ExpenseActions;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche en lecture seule : la modification passe par « Mettre à jour ».
 */
class ViewExpense extends ViewRecord
{
    protected static string $resource = ExpenseResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('label');
    }

    protected function getHeaderActions(): array
    {
        return [
            ExpenseActions::validate(),
            ExpenseActions::reject(),
            ExpenseActions::recordPayment(),
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => ExpenseResource::canEdit($this->getRecord())),
        ];
    }
}
