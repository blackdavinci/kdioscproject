<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetLines\Pages;

use App\Filament\App\Resources\BudgetLines\BudgetLineResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBudgetLine extends EditRecord
{
    protected static string $resource = BudgetLineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Retour à la fiche'),
        ];
    }
}
