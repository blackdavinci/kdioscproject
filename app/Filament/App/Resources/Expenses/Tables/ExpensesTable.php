<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Tables;

use App\Enums\ExpenseStatus;
use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Models\Expense;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('spent_on')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('label')->label('Objet')->searchable()->wrap()
                    ->description(fn (Expense $record): ?string => $record->requester?->getFilamentName()),
                TextColumn::make('budgetLine.label')->label('Ligne')->badge(),
                TextColumn::make('activity.title')->label('Activité')->placeholder('—'),
                TextColumn::make('original_amount')->label('Montant')
                    ->formatStateUsing(fn (int $state, Expense $record): string => $record->originalMoney($state))
                    ->description(fn (Expense $record): ?string => $record->isConverted() ? $record->money($record->amount) : null)
                    ->sortable(),
                TextColumn::make('status')->label('État')->badge(),
                TextColumn::make('payment')
                    ->label('Paiement')
                    ->state(fn (Expense $record): ?string => match (true) {
                        ! $record->isValidated() => null,
                        $record->remainingToPay() === 0 => 'Payée',
                        $record->paidAmount() > 0 => 'Reste '.$record->originalMoney($record->remainingToPayOriginal()),
                        default => 'À payer',
                    })
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'Payée' ? 'success' : 'warning')
                    ->placeholder('—'),
            ])
            ->defaultSort('spent_on', 'desc')
            ->filters([
                SelectFilter::make('status')->label('État')->options(ExpenseStatus::class),
                SelectFilter::make('project')->label('Projet')->relationship('project', 'title'),
            ])
            ->recordActions([
                DeleteAction::make()->visible(fn (Expense $record): bool => ExpenseResource::canDelete($record)),
            ]);
    }
}
