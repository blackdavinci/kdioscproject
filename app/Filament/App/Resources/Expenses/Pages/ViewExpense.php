<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Pages;

use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Filament\App\Resources\Expenses\Support\ExpenseActions;
use Filament\Actions\Action;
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

    /**
     * Après une action, la fiche est rechargée : sinon les listes (paiements,
     * justifications) restent telles qu'avant l'action. Le message de
     * confirmation suit le rechargement.
     */
    private function refreshingRecord(Action $action): Action
    {
        return $action->after(fn () => $this->redirect(static::getResource()::getUrl('view', ['record' => $this->getRecord()]), navigate: true));
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->refreshingRecord(ExpenseActions::validate()),
            $this->refreshingRecord(ExpenseActions::reject()),
            $this->refreshingRecord(ExpenseActions::recordPayment()),
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => ExpenseResource::canEdit($this->getRecord())),
        ];
    }
}
