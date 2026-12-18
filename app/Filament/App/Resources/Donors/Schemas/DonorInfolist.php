<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Donors\Schemas;

use App\Models\Donor;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche d'un bailleur. Lecture seule : la modification passe par « Mettre à jour ».
 */
class DonorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le bailleur')->columnSpanFull()->columns(4)->schema([
                TextEntry::make('name')->label('Nom du bailleur')->weight('semibold')->columnSpan(2),
                TextEntry::make('sigle')->label('Sigle')->placeholder('—'),
                TextEntry::make('type')->label('Type')->badge(),
                TextEntry::make('scope')->label('Portée')->badge()->state(fn (Donor $record): string => $record->isNational() ? 'Nationale' : 'Propre')->color(fn (Donor $record): string => $record->isNational() ? 'gray' : 'primary'),
            ]),
        ]);
    }
}
