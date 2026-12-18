<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\ResultFrameworks\Pages;

use App\Filament\App\Resources\ResultFrameworks\ResultFrameworkResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditResultFramework extends EditRecord
{
    protected static string $resource = ResultFrameworkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Retour à la fiche'),
        ];
    }
}
