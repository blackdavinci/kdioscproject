<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Organizations\Schemas;

use App\Models\Organization;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'une organisation (super-admin) : lecture seule, la
 * modification passe par le bouton « Mettre à jour ».
 */
class OrganizationInfolist
{
    private const MONTHS = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identité')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label('Nom de l’organisation')->weight('semibold'),
                    TextEntry::make('sigle')->label('Sigle')->placeholder('—'),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('contacts.email')->label('E-mail de contact')->placeholder('—')->copyable(),
                    TextEntry::make('contacts.phone')->label('Téléphone de contact')->placeholder('—')->copyable(),
                    TextEntry::make('created_at')->label('Créée le')->date('d/m/Y'),
                    SpatieMediaLibraryImageEntry::make('logo')
                        ->label('Logo')
                        ->collection('logo')
                        ->placeholder('Aucun logo.')
                        ->columnSpanFull(),
                ]),

            Section::make('Paramètres')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('currency')->label('Devise d’affichage'),
                    TextEntry::make('fiscal_year_start')
                        ->label('Début d’année fiscale')
                        ->formatStateUsing(fn (mixed $state): string => self::MONTHS[(int) $state] ?? (string) $state),
                ]),

            Section::make('Suspension')
                ->columnSpanFull()
                ->visible(fn (?Organization $record): bool => $record !== null && ! $record->isActive())
                ->schema([
                    TextEntry::make('suspension_reason')->label('Motif')->placeholder('—'),
                ]),
        ]);
    }
}
