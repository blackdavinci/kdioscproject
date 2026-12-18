<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Sectors\Pages;

use App\Filament\App\Resources\Sectors\SectorResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche en lecture seule : la modification passe par « Mettre à jour ».
 */
class ViewSector extends ViewRecord
{
    protected static string $resource = SectorResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('name');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->getRecord()->getAttribute('organization_id') !== null && SectorResource::canEdit($this->getRecord())),
        ];
    }
}
