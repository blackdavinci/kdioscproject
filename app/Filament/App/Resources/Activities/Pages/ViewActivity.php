<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Activities\Pages;

use App\Filament\App\Resources\Activities\ActivityResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche en lecture seule : la modification passe par « Mettre à jour ».
 */
class ViewActivity extends ViewRecord
{
    protected static string $resource = ActivityResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('title');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => ActivityResource::canEdit($this->getRecord())),
        ];
    }
}
