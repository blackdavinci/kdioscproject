<?php

namespace App\Filament\App\Resources\InstitutionalDocuments\Pages;

use App\Filament\App\Resources\InstitutionalDocuments\InstitutionalDocumentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInstitutionalDocument extends EditRecord
{
    protected static string $resource = InstitutionalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
