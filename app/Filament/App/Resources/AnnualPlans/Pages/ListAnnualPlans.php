<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Pages;

use App\Filament\App\Resources\AnnualPlans\AnnualPlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAnnualPlans extends ListRecords
{
    protected static string $resource = AnnualPlanResource::class;

    protected ?string $heading = 'Plan de l’année';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Préparer un plan annuel'),
        ];
    }
}
