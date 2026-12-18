<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Pages;

use App\Filament\App\Resources\Advances\AdvanceResource;
use App\Filament\App\Resources\Advances\Support\AdvanceActions;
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

    protected function getHeaderActions(): array
    {
        return [
            ...AdvanceActions::all(),
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => AdvanceResource::canEdit($this->getRecord())),
        ];
    }
}
