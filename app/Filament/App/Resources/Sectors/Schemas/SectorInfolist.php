<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Sectors\Schemas;

use App\Models\Sector;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche d'un secteur d'intervention. Lecture seule : la modification passe par « Mettre à jour ».
 */
class SectorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le secteur')->columnSpanFull()->columns(2)->schema([
                TextEntry::make('name')->label('Nom du secteur')->weight('semibold'),
                TextEntry::make('scope')->label('Portée')->badge()->state(fn (Sector $record): string => $record->isNational() ? 'Nationale' : 'Propre')->color(fn (Sector $record): string => $record->isNational() ? 'gray' : 'primary'),
            ]),
        ]);
    }
}
