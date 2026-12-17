<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Indicators\Pages;

use App\Filament\App\Resources\Indicators\IndicatorResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche en lecture seule : la modification passe par « Mettre à jour ».
 */
class ViewIndicator extends ViewRecord
{
    protected static string $resource = IndicatorResource::class;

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
                ->visible(fn (): bool => IndicatorResource::canEdit($this->getRecord())),
        ];
    }
}
