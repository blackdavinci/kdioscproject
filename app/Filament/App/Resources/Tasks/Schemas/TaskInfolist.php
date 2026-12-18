<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Tasks\Schemas;

use App\Models\Task;
use App\Support\PrivateMedia;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche de consultation d'une tâche.
 */
class TaskInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Détails')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('title')->label('Titre')->weight('semibold')->columnSpan(2),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('priority')->label('Priorité')->badge(),
                    TextEntry::make('description')->label('Description')->placeholder('—')->columnSpanFull(),
                ]),

            Section::make('Rattachement et échéance')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('project.title')->label('Projet')->placeholder('—'),
                    TextEntry::make('activity.title')->label('Activité')->placeholder('—'),
                    TextEntry::make('calendarEvent.title')->label('Événement du calendrier')->placeholder('—'),
                    TextEntry::make('assignee')
                        ->label('Assignée à')
                        ->state(fn (Task $record): string => $record->assigneeName()),
                    TextEntry::make('due_date')
                        ->label('Échéance')
                        ->date('d/m/Y')
                        ->placeholder('Sans échéance')
                        ->color(fn (Task $record): ?string => $record->isOverdue() ? 'danger' : null),
                    TextEntry::make('recurrence')->label('Récurrence')->badge()->color('gray'),
                    TextEntry::make('reminder_days_before')
                        ->label('Rappel')
                        ->formatStateUsing(fn (?int $state): string => $state !== null ? $state.' jour(s) avant' : '—')
                        ->placeholder('—'),
                    TextEntry::make('tags.name')->label('Étiquettes')->badge()->placeholder('—'),
                ]),

            Section::make('Pièces jointes')
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('attachments')
                        ->hiddenLabel()
                        ->state(fn (Task $record): array => $record->getMedia('pieces_jointes')
                            ->map(fn ($media): string => '<a href="'.e((string) PrivateMedia::url($media)).'" target="_blank" rel="noopener" class="text-primary-600 underline">'.e($media->file_name).'</a>')
                            ->all())
                        ->html()
                        ->listWithLineBreaks()
                        ->icon(Heroicon::OutlinedPaperClip)
                        ->placeholder('Aucune pièce jointe.'),
                ]),
        ]);
    }
}
