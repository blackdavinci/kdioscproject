<?php

namespace App\Filament\App\Resources\CalendarEvents\Pages;

use App\Filament\App\Resources\CalendarEvents\CalendarEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCalendarEvent extends CreateRecord
{
    protected static string $resource = CalendarEventResource::class;

    public function getTitle(): string
    {
        return 'Nouvel événement';
    }
}
