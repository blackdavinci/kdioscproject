<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Organizations\Pages;

use App\Filament\Admin\Resources\Organizations\Actions\OrganizationStatusActions;
use App\Filament\Admin\Resources\Organizations\OrganizationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewOrganization extends ViewRecord
{
    protected static string $resource = OrganizationResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('name');
    }

    protected function getHeaderActions(): array
    {
        return [
            ...OrganizationStatusActions::make(),
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => OrganizationResource::canEdit($this->getRecord())),
        ];
    }
}
