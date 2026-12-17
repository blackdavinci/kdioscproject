<?php

namespace App\Filament\App\Resources\InstitutionalDocuments\Pages;

use App\Filament\App\Resources\InstitutionalDocuments\InstitutionalDocumentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInstitutionalDocument extends ViewRecord
{
    protected static string $resource = InstitutionalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
