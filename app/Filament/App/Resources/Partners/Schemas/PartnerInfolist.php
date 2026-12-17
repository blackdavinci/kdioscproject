<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Partners\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'un partenaire : lecture seule, la modification passe par
 * le bouton « Mettre à jour ».
 */
class PartnerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le partenaire')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label('Nom')->weight('semibold'),
                    TextEntry::make('sigle')->label('Sigle')->placeholder('—'),
                    TextEntry::make('type')->label('Type')->badge(),
                    TextEntry::make('donor.name')->label('Bailleur du référentiel')->placeholder('—'),
                ]),

            Section::make('Coordonnées')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('email')->label('E-mail')->placeholder('—')->copyable(),
                    TextEntry::make('phone')->label('Téléphone')->placeholder('—')->copyable(),
                    TextEntry::make('website')->label('Site internet')->placeholder('—')
                        ->url(fn (?string $state): ?string => $state, shouldOpenInNewTab: true),
                    RepeatableEntry::make('contacts')
                        ->label('Personnes à contacter')
                        ->placeholder('Aucune personne enregistrée.')
                        ->columnSpanFull()
                        ->columns(4)
                        ->schema([
                            TextEntry::make('name')->label('Nom'),
                            TextEntry::make('role')->label('Fonction')->placeholder('—'),
                            TextEntry::make('email')->label('E-mail')->placeholder('—'),
                            TextEntry::make('phone')->label('Téléphone')->placeholder('—'),
                        ]),
                ]),

            Section::make('Notes')
                ->columnSpanFull()
                ->visible(fn ($record): bool => filled($record?->notes))
                ->schema([
                    TextEntry::make('notes')->hiddenLabel(),
                ]),
        ]);
    }
}
