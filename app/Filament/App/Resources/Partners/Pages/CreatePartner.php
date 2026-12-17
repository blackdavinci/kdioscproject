<?php

namespace App\Filament\App\Resources\Partners\Pages;

use App\Filament\App\Resources\Partners\PartnerResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePartner extends CreateRecord
{
    protected static string $resource = PartnerResource::class;

    public function getTitle(): string
    {
        return 'Nouveau partenaire';
    }
}
