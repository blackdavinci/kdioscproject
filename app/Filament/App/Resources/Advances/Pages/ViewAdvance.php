<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Pages;

use App\Filament\App\Resources\Advances\AdvanceResource;
use App\Filament\App\Resources\Advances\Support\AdvanceActions;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewAdvance extends ViewRecord
{
    protected static string $resource = AdvanceResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('purpose');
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
            ...array_map($this->refreshingRecord(...), AdvanceActions::all()),
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => AdvanceResource::canEdit($this->getRecord())),
        ];
    }
}
