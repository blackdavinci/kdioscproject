<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\InstitutionalDocuments\Schemas;

use App\Models\InstitutionalDocument;
use App\Support\PrivateMedia;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche de consultation d'un document institutionnel : état, validité et fichier.
 */
class InstitutionalDocumentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le document')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('title')->label('Intitulé')->weight('semibold'),
                    TextEntry::make('type')->label('Type')->badge(),
                    TextEntry::make('reference')->label('Numéro ou référence')->placeholder('—')->copyable(),
                ]),

            Section::make('Validité')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('state')
                        ->label('État')
                        ->badge()
                        ->state(fn (InstitutionalDocument $record): string => $record->stateLabel())
                        ->color(fn (InstitutionalDocument $record): string => $record->stateColor()),
                    TextEntry::make('issued_on')->label('Délivré le')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('expires_on')->label('Expire le')->date('d/m/Y')->placeholder('Sans échéance'),
                    TextEntry::make('reminder_days_before')
                        ->label('Rappel')
                        ->formatStateUsing(fn (int $state): string => $state.' jours avant')
                        ->visible(fn (InstitutionalDocument $record): bool => $record->expires_on !== null),
                ]),

            Section::make('Fichier')
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('file')
                        ->hiddenLabel()
                        ->state(fn (InstitutionalDocument $record): ?string => $record->getFirstMedia('fichier')?->file_name)
                        ->placeholder('Aucun fichier joint.')
                        ->icon(Heroicon::OutlinedPaperClip)
                        ->color('primary')
                        ->url(fn (InstitutionalDocument $record): ?string => PrivateMedia::url($record->getFirstMedia('fichier')), shouldOpenInNewTab: true),
                    TextEntry::make('notes')->label('Notes')->placeholder('—'),
                ]),
        ]);
    }
}
