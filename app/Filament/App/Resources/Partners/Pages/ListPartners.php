<?php

namespace App\Filament\App\Resources\Partners\Pages;

use App\Filament\App\Resources\Partners\PartnerResource;
use App\Filament\App\Support\OrganizationAccess;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartners extends ListRecords
{
    protected static string $resource = PartnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Ajouter un partenaire')->visible(fn (): bool => OrganizationAccess::canManage()),
        ];
    }
}
