<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\GeoUnits\Pages;

use App\Filament\Admin\Resources\GeoUnits\GeoUnitResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewGeoUnit extends ViewRecord
{
    protected static string $resource = GeoUnitResource::class;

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
                ->visible(fn (): bool => GeoUnitResource::canEdit($this->getRecord())),
        ];
    }
}
