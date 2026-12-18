<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Pages;

use App\Filament\App\Resources\Advances\AdvanceResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAdvance extends EditRecord
{
    protected static string $resource = AdvanceResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()->label('Retour à la fiche')];
    }
}
