<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Pages;

use App\Actions\Advances\AdvanceWorkflow;
use App\Enums\AdvanceStatus;
use App\Filament\App\Resources\Advances\AdvanceResource;
use App\Models\Advance;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateAdvance extends CreateRecord
{
    protected static string $resource = AdvanceResource::class;

    protected static ?string $title = 'Demander une avance';

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Filament::auth()->user();
        $data['requested_by'] = $user?->getAuthIdentifier();
        $data['status'] = AdvanceStatus::Demandee;

        // Un agent ne demande une avance que pour lui-même.
        if ($user instanceof User && ! AdvanceWorkflow::isFinance($user)) {
            $data['beneficiary_id'] = $user->id;
        }

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Avance envoyée en validation';
    }

    protected function afterCreate(): void
    {
        /** @var Advance $advance */
        $advance = $this->getRecord();
        AdvanceWorkflow::notifyValidators($advance);
    }
}
