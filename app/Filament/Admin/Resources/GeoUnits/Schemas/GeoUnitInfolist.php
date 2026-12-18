<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\GeoUnits\Schemas;

use App\Enums\GeoLevel;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'une unité administrative : lecture seule, la
 * modification passe par le bouton « Mettre à jour ».
 */
class GeoUnitInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identification')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label('Nom')->weight('semibold'),
                ]),

            Section::make('Hiérarchie')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('level')
                        ->label('Niveau')
                        ->badge()
                        ->formatStateUsing(fn (mixed $state): string => GeoLevel::tryFrom((int) $state)?->label() ?? (string) $state)
                        ->color(fn (mixed $state): string => GeoLevel::tryFrom((int) $state)?->getColor() ?? 'gray'),
                    TextEntry::make('parent.name')->label('Rattachée à')->placeholder('—'),
                ]),

            Section::make('Position et statut')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('center_lat')->label('Latitude du centre')->placeholder('—'),
                    TextEntry::make('center_lon')->label('Longitude du centre')->placeholder('—'),
                    IconEntry::make('active')->label('Active')->boolean(),
                ]),
        ]);
    }
}
