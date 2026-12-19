<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetVersions\Pages;

use App\Filament\App\Resources\BudgetVersions\BudgetVersionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBudgetVersions extends ListRecords
{
    protected static string $resource = BudgetVersionResource::class;

    protected static ?string $title = 'Versions du budget';

    public function getSubheading(): ?string
    {
        return 'Le budget initial et chaque révision sont gardés. L’« approuvé » d’une ligne est son montant dans la version en vigueur.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Préparer une version'),
        ];
    }
}
