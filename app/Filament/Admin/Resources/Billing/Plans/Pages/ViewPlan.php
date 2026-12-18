<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Billing\Plans\Pages;

use App\Filament\Admin\Resources\Billing\Plans\PlanResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewPlan extends ViewRecord
{
    protected static string $resource = PlanResource::class;

    public function getTitle(): string
    {
        return (string) $this->getRecord()->getAttribute('name');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => PlanResource::canEdit($this->getRecord())),
        ];
    }
}
