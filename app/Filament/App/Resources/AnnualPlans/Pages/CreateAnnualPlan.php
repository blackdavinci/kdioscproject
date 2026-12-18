<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Pages;

use App\Filament\App\Resources\AnnualPlans\AnnualPlanResource;
use App\Models\AnnualPlan;
use Filament\Resources\Pages\CreateRecord;

class CreateAnnualPlan extends CreateRecord
{
    protected static string $resource = AnnualPlanResource::class;

    protected static ?string $title = 'Préparer le plan de l’année';

    /**
     * Les dates de l'exercice sont figées à la création, d'après le mois de
     * début d'année fiscale de l'organisation.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        [$start, $end] = AnnualPlan::periodFor((int) $data['year'], AnnualPlanResource::fiscalYearStart());

        $data['starts_on'] = $start->toDateString();
        $data['ends_on'] = $end->toDateString();

        return $data;
    }
}
