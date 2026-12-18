<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\TeamMembers\Pages;

use App\Filament\App\Resources\TeamMembers\TeamMemberResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche en lecture seule : la modification passe par « Mettre à jour ».
 */
class ViewTeamMember extends ViewRecord
{
    protected static string $resource = TeamMemberResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('full_name');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => TeamMemberResource::canEdit($this->getRecord())),
        ];
    }
}
