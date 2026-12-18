<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Beneficiaries\Pages;

use App\Filament\App\Resources\Beneficiaries\BeneficiaryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche en lecture seule : la modification passe par « Mettre à jour ».
 */
class ViewBeneficiary extends ViewRecord
{
    protected static string $resource = BeneficiaryResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('code');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => BeneficiaryResource::canEdit($this->getRecord())),
        ];
    }
}
