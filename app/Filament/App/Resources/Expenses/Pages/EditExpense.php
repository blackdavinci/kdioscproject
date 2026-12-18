<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Pages;

use App\Filament\App\Resources\Expenses\ExpenseResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditExpense extends EditRecord
{
    protected static string $resource = ExpenseResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ExpenseResource::freezeConversion($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Retour à la fiche'),
        ];
    }
}
