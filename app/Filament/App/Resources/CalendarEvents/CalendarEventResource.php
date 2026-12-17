<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\CalendarEvents;

use App\Filament\App\Resources\CalendarEvents\Pages\CreateCalendarEvent;
use App\Filament\App\Resources\CalendarEvents\Pages\EditCalendarEvent;
use App\Filament\App\Resources\CalendarEvents\Pages\ListCalendarEvents;
use App\Filament\App\Resources\CalendarEvents\Pages\ViewCalendarEvent;
use App\Filament\App\Resources\CalendarEvents\Schemas\CalendarEventForm;
use App\Filament\App\Resources\CalendarEvents\Schemas\CalendarEventInfolist;
use App\Filament\App\Resources\CalendarEvents\Tables\CalendarEventsTable;
use App\Filament\App\Support\OrganizationAccess;
use App\Models\CalendarEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Calendrier institutionnel (CDC v2.5 §6.1) : AG, conseil, échéances ; chaque événement peut générer des tâches de préparation.
 */
class CalendarEventResource extends Resource
{
    protected static ?string $model = CalendarEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $modelLabel = 'événement';

    protected static ?string $pluralModelLabel = 'événements';

    protected static ?string $navigationLabel = 'Calendrier';

    protected static string|UnitEnum|null $navigationGroup = 'Mon organisation';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return OrganizationAccess::canView();
    }

    public static function canCreate(): bool
    {
        return OrganizationAccess::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return OrganizationAccess::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return OrganizationAccess::canManage();
    }

    public static function form(Schema $schema): Schema
    {
        return CalendarEventForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CalendarEventInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CalendarEventsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCalendarEvents::route('/'),
            'create' => CreateCalendarEvent::route('/create'),
            'view' => ViewCalendarEvent::route('/{record}'),
            'edit' => EditCalendarEvent::route('/{record}/edit'),
        ];
    }
}
