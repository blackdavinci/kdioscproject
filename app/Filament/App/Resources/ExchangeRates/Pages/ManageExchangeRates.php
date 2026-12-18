<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\ExchangeRates\Pages;

use App\Filament\App\Resources\ExchangeRates\ExchangeRateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageExchangeRates extends ManageRecords
{
    protected static string $resource = ExchangeRateResource::class;

    protected static ?string $title = 'Taux de change de référence';

    public function getSubheading(): ?string
    {
        return 'Un taux par mois et par devise. Il sert quand le projet convertit au taux mensuel de référence, et pour additionner les projets sur l’accueil. Un taux déjà utilisé reste figé sur les opérations.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Ajouter un taux')];
    }
}
