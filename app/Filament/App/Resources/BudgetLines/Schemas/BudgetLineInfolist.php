<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetLines\Schemas;

use App\Models\BudgetLine;
use App\Models\BudgetLineAllocation;
use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche d'une ligne budgétaire : budget, consommation et répartition par bailleur. Lecture seule : la modification passe par « Mettre à jour ».
 */
class BudgetLineInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('La ligne')->columnSpanFull()->columns(3)->schema([
                TextEntry::make('label')->label('Libellé de la ligne')->weight('semibold'),
                TextEntry::make('project.title')->label('Projet'),
                TextEntry::make('category.name')->label('Rubrique')->placeholder('—'),
            ]),
            Section::make('Consommation')->columnSpanFull()->columns(4)->schema([
                TextEntry::make('amount')->label('Budgété')->formatStateUsing(fn (int $state, BudgetLine $record): string => $record->money($state)),
                TextEntry::make('spent')->label('Réalisé')->state(fn (BudgetLine $record): string => $record->money($record->spent())),
                TextEntry::make('available')->label('Reste disponible')->weight('semibold')->state(fn (BudgetLine $record): string => $record->money($record->available()))->color(fn (BudgetLine $record): ?string => $record->isOverspent() ? 'danger' : ($record->isOverThreshold() ? 'warning' : null)),
                TextEntry::make('rate')->label('Taux de consommation')->badge()->state(fn (BudgetLine $record): string => $record->consumptionRate() === null ? '—' : round($record->consumptionRate() * 100).' %')->color(fn (BudgetLine $record): string => $record->isOverspent() ? 'danger' : ($record->isOverThreshold() ? 'warning' : 'success')),
                TextEntry::make('threshold_percent')->label('Seuil d’alerte')->suffix(' %'),
            ]),
            Section::make('Répartitions par bailleur')->columnSpanFull()->schema([
                RepeatableEntry::make('allocations')->hiddenLabel()->placeholder('Aucune répartition.')->columns(2)->schema([
                    TextEntry::make('donor.name')->label('Bailleur'),
                    TextEntry::make('amount')->label('Montant')->formatStateUsing(fn (int $state, BudgetLineAllocation $record): string => Money::format($state, $record->budgetLine?->currency() ?? 'GNF')),
                ]),
            ]),
        ]);
    }
}
