<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Tables;

use App\Actions\Advances\AdvanceWorkflow;
use App\Enums\AdvanceStatus;
use App\Filament\App\Resources\Advances\AdvanceResource;
use App\Models\Advance;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdvancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Demandée le')->date('d/m/Y')->sortable(),
                TextColumn::make('purpose')->label('Objet')->searchable()->wrap()
                    ->description(fn (Advance $record): ?string => $record->beneficiary?->getFilamentName()),
                TextColumn::make('project.title')->label('Projet')->wrap(),
                TextColumn::make('amount_requested_gnf')->label('Demandé (GNF)')->numeric(thousandsSeparator: ' ')->sortable(),
                TextColumn::make('status')->label('État')->badge(),
                TextColumn::make('remaining')
                    ->label('Reste à justifier')
                    ->state(fn (Advance $record): ?string => $record->isDisbursed() ? AdvanceWorkflow::gnf($record->remainingToJustify()) : null)
                    ->badge()
                    ->color(fn (Advance $record): string => $record->isOverdue() ? 'danger' : 'warning')
                    ->description(fn (Advance $record): ?string => $record->isOverdue() ? 'En retard' : null)
                    ->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('État')->options(AdvanceStatus::class),
                SelectFilter::make('project')->label('Projet')->relationship('project', 'title'),
            ])
            ->recordActions([
                DeleteAction::make()->visible(fn (Advance $record): bool => AdvanceResource::canDelete($record)),
            ]);
    }
}
