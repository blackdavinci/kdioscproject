<?php

namespace App\Filament\App\Resources\InstitutionalDocuments\Pages;

use App\Filament\App\Resources\InstitutionalDocuments\InstitutionalDocumentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInstitutionalDocument extends CreateRecord
{
    protected static string $resource = InstitutionalDocumentResource::class;

    public function getTitle(): string
    {
        return 'Nouveau document';
    }
}
