<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetVersions\Pages;

use App\Filament\App\Resources\BudgetVersions\BudgetVersionResource;
use App\Models\BudgetVersion;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBudgetVersion extends EditRecord
{
    protected static string $resource = BudgetVersionResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record instanceof BudgetVersion ? $record->name().' · '.$record->project?->title : 'Version du budget';
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Retour à la fiche'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return BudgetVersionResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
