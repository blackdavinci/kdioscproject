<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetLines\Tables;

use App\Models\BudgetLine;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BudgetLinesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category.name')->label('Rubrique')->badge()->placeholder('—'),
                TextColumn::make('donor.name')->label('Financement')->placeholder('Fonds propres')->toggleable(),
                TextColumn::make('label')->label('Ligne')->searchable()->wrap(),
                TextColumn::make('project.title')->label('Projet')->badge(),
                TextColumn::make('amount')->label('Budget')->formatStateUsing(fn (int $state, BudgetLine $record): string => $record->money($state))->sortable(),
                TextColumn::make('spent')->label('Réalisé')->state(fn (BudgetLine $r): string => $r->money($r->spent())),
                TextColumn::make('available')->label('Disponible')
                    ->state(fn (BudgetLine $r): string => $r->money($r->available()))
                    ->color(fn (BudgetLine $r): string => $r->isOverspent() ? 'danger' : 'success'),
                TextColumn::make('rate')->label('Conso')
                    ->state(fn (BudgetLine $r): string => $r->consumptionRate() !== null ? round($r->consumptionRate() * 100).' %' : '—')
                    ->badge()
                    ->color(fn (BudgetLine $r): string => $r->isOverspent() ? 'danger' : ($r->isOverThreshold() ? 'warning' : 'success')),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('project')->label('Projet')->relationship('project', 'title'),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
