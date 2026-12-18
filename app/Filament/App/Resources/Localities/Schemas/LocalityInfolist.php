<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Localities\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche d'une localité et de son rattachement administratif. Lecture seule : la modification passe par « Mettre à jour ».
 */
class LocalityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('La localité')->columnSpanFull()->columns(4)->schema([
                TextEntry::make('name')->label('Nom de la localité')->weight('semibold'),
                TextEntry::make('geoUnit.name')->label('Sous-préfecture / commune')->placeholder('—'),
                TextEntry::make('geoUnit.parent.name')->label('Préfecture')->placeholder('—'),
                TextEntry::make('geoUnit.parent.parent.name')->label('Région')->placeholder('—'),
            ]),
        ]);
    }
}
