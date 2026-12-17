<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\CalendarEvents\Schemas;

use App\Models\Task;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'un événement du calendrier, avec ses tâches de préparation.
 */
class CalendarEventInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('L’événement')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('title')->label('Intitulé')->weight('semibold')->columnSpanFull(),
                    TextEntry::make('type')->label('Type')->badge(),
                    TextEntry::make('starts_on')->label('Date')->date('d/m/Y'),
                    TextEntry::make('ends_on')->label('Date de fin')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('location')->label('Lieu')->placeholder('—'),
                    TextEntry::make('description')->label('Description')->placeholder('—')->columnSpanFull(),
                ]),

            Section::make('Tâches de préparation')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('preparationTasks')
                        ->hiddenLabel()
                        ->placeholder('Aucune tâche de préparation. Utilisez « Préparer » depuis le calendrier.')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('title')->label('Tâche'),
                            TextEntry::make('due_date')->label('Échéance')->date('d/m/Y')->placeholder('—'),
                            TextEntry::make('status')->label('Statut')->badge(),
                            TextEntry::make('assignee')
                                ->label('Confiée à')
                                ->state(fn (Task $record): string => $record->assigneeName()),
                        ]),
                ]),
        ]);
    }
}
