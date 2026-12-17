<?php

namespace App\Filament\App\Resources\InstitutionalDocuments\Pages;

use App\Filament\App\Resources\InstitutionalDocuments\InstitutionalDocumentResource;
use App\Filament\App\Support\OrganizationAccess;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInstitutionalDocuments extends ListRecords
{
    protected static string $resource = InstitutionalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Ajouter un document')->visible(fn (): bool => OrganizationAccess::canManage()),
        ];
    }
}
