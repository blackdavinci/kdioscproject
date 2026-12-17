<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\CalendarEvents\Schemas;

use App\Enums\CalendarEventType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CalendarEventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->label('Intitulé')
                        ->placeholder('Ex. Assemblée générale ordinaire 2027')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Select::make('type')
                        ->label('Type d’événement')
                        ->options(CalendarEventType::options())
                        ->required(),
                    TextInput::make('location')
                        ->label('Lieu')
                        ->maxLength(255),
                    DatePicker::make('starts_on')
                        ->label('Date')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->required(),
                    DatePicker::make('ends_on')
                        ->label('Date de fin')
                        ->helperText('Seulement si l’événement dure plusieurs jours.')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->afterOrEqual(fn (Get $get): ?string => filled($get('starts_on')) ? 'starts_on' : null),
                    Textarea::make('description')
                        ->label('Description')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
