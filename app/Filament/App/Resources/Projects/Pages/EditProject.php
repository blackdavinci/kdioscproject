<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Projects\Pages;

use App\Filament\App\Resources\Projects\ProjectResource;
use App\Filament\App\Resources\Projects\Support\ProjectTransitionAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Retour à la fiche'),
            ProjectTransitionAction::make(),
        ];
    }
}
