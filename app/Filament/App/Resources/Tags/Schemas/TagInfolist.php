<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Tags\Schemas;

use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche d'une étiquette. Lecture seule : la modification passe par « Mettre à jour ».
 */
class TagInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('L’étiquette')->columnSpanFull()->columns(2)->schema([
                TextEntry::make('name')->label('Nom de l’étiquette')->weight('semibold'),
                ColorEntry::make('color')->label('Couleur')->placeholder('—'),
            ]),
        ]);
    }
}
