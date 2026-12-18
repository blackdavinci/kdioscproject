<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnnualPlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Plan')
                    ->weight('semibold')
                    ->description(fn ($record): string => $record->starts_on->format('d/m/Y').' → '.$record->ends_on->format('d/m/Y')),
                TextColumn::make('status')
                    ->label('État')
                    ->badge(),
                TextColumn::make('objectives_count')
                    ->label('Objectifs')
                    ->counts('objectives'),
            ])
            ->defaultSort('year', 'desc')
            ->emptyStateHeading('Aucun plan annuel')
            ->emptyStateDescription('Créez le plan de l’exercice pour y noter les objectifs de l’organisation.');
    }
}
