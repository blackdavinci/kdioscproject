<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Pages;

use App\Filament\App\Resources\AnnualPlans\AnnualPlanResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAnnualPlan extends EditRecord
{
    protected static string $resource = AnnualPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Retour à la fiche'),
            DeleteAction::make(),
        ];
    }
}
