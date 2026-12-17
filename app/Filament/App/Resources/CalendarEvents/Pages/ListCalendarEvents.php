<?php

namespace App\Filament\App\Resources\CalendarEvents\Pages;

use App\Filament\App\Resources\CalendarEvents\CalendarEventResource;
use App\Filament\App\Support\OrganizationAccess;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCalendarEvents extends ListRecords
{
    protected static string $resource = CalendarEventResource::class;

    public function getTitle(): string
    {
        return 'Calendrier';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Ajouter un événement')->visible(fn (): bool => OrganizationAccess::canManage()),
        ];
    }
}
