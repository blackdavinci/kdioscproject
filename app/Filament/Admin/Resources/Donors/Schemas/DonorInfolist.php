<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Donors\Schemas;

use App\Enums\DonorType;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'un bailleur national : lecture seule, la modification
 * passe par le bouton « Mettre à jour ».
 */
class DonorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le bailleur')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label('Nom du bailleur')->weight('semibold'),
                    TextEntry::make('sigle')->label('Sigle')->placeholder('—'),
                    TextEntry::make('type')
                        ->label('Type')
                        ->badge()
                        ->formatStateUsing(fn (mixed $state): string => $state instanceof DonorType ? $state->label() : (string) $state)
                        ->placeholder('—'),
                ]),
        ]);
    }
}
