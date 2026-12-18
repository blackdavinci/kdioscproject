<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Billing\Plans\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'un plan d'abonnement : lecture seule, la modification
 * passe par le bouton « Mettre à jour ».
 */
class PlanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le plan')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label('Nom du plan')->weight('semibold'),
                    TextEntry::make('amount_gnf')
                        ->label('Prix')
                        ->numeric(thousandsSeparator: ' ')
                        ->suffix(' GNF'),
                    TextEntry::make('period')
                        ->label('Périodicité')
                        ->badge()
                        ->formatStateUsing(fn (mixed $state): string => $state === 'month' ? 'Mensuel' : 'Annuel'),
                    TextEntry::make('trial_days')
                        ->label('Durée d’essai')
                        ->formatStateUsing(fn (mixed $state): string => ((int) $state).' jour'.((int) $state > 1 ? 's' : '')),
                    IconEntry::make('is_active')->label('Plan actif')->boolean(),
                ]),
        ]);
    }
}
