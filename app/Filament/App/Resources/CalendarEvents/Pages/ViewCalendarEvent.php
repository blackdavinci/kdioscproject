<?php

namespace App\Filament\App\Resources\CalendarEvents\Pages;

use App\Filament\App\Resources\CalendarEvents\CalendarEventResource;
use App\Filament\App\Support\OrganizationAccess;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewCalendarEvent extends ViewRecord
{
    protected static string $resource = CalendarEventResource::class;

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
                ->visible(fn (): bool => OrganizationAccess::canManage()),
        ];
    }
}
