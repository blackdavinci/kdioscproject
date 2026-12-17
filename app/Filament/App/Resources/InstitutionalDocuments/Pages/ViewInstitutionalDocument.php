<?php

namespace App\Filament\App\Resources\InstitutionalDocuments\Pages;

use App\Filament\App\Resources\InstitutionalDocuments\InstitutionalDocumentResource;
use App\Filament\App\Support\OrganizationAccess;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewInstitutionalDocument extends ViewRecord
{
    protected static string $resource = InstitutionalDocumentResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('title');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => OrganizationAccess::canManage()),
        ];
    }
}
