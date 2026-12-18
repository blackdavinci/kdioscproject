<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\ResultFrameworks\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche d'un cadre de résultats et de ses indicateurs. Lecture seule : la modification passe par « Mettre à jour ».
 */
class ResultFrameworkInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le cadre')->columnSpanFull()->columns(3)->schema([
                TextEntry::make('name')->label('Nom du cadre')->weight('semibold'),
                TextEntry::make('project.title')->label('Projet')->placeholder('—'),
                TextEntry::make('donor.name')->label('Bailleur')->placeholder('—'),
            ]),
            Section::make('Indicateurs')->columnSpanFull()->schema([
                TextEntry::make('indicators.label')->hiddenLabel()->listWithLineBreaks()->bulleted()->placeholder('Aucun indicateur.'),
            ]),
        ]);
    }
}
