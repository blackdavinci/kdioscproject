<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Pages;

use App\Enums\ExpenseStatus;
use App\Filament\App\Resources\Expenses\ExpenseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListExpenses extends ListRecords
{
    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Demander une dépense')];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes'),
            'pending' => Tab::make('À valider')
                ->badge(fn (): int => ExpenseResource::getEloquentQuery()->where('status', ExpenseStatus::Demandee->value)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', ExpenseStatus::Demandee->value)),
            'unpaid' => Tab::make('À payer')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('status', ExpenseStatus::Validee->value)
                    ->whereRaw('amount_gnf > (SELECT COALESCE(SUM(p.amount_gnf), 0) FROM expense_payments p WHERE p.expense_id = expenses.id AND p.deleted_at IS NULL)'
                        .' + (SELECT COALESCE(SUM(s.amount_gnf), 0) FROM advance_settlements s WHERE s.expense_id = expenses.id)')),
            'rejected' => Tab::make('Refusées')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', ExpenseStatus::Rejetee->value)),
        ];
    }
}
