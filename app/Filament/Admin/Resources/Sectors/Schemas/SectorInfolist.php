<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Sectors\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'un secteur national : lecture seule, la modification
 * passe par le bouton « Mettre à jour ».
 */
class SectorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le secteur')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('name')->label('Nom du secteur')->weight('semibold'),
                    TextEntry::make('created_at')->label('Ajouté le')->date('d/m/Y')->placeholder('—'),
                ]),
        ]);
    }
}
