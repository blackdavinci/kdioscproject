<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Pages;

use App\Actions\Expenses\ExpenseWorkflow;
use App\Enums\ExpenseKind;
use App\Enums\ExpenseStatus;
use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Models\Expense;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateExpense extends CreateRecord
{
    protected static ?string $title = 'Nouvelle dépense';

    protected static string $resource = ExpenseResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] = Filament::auth()->id();
        $data['status'] = ExpenseStatus::Demandee;
        $data['kind'] = ExpenseKind::Realisee;

        return ExpenseResource::freezeConversion($data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Dépense envoyée en validation';
    }

    protected function afterCreate(): void
    {
        /** @var Expense $expense */
        $expense = $this->getRecord();
        ExpenseWorkflow::notifyValidators($expense);
    }
}
