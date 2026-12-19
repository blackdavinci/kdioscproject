<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetVersions\Pages;

use App\Actions\Budget\BudgetVersionWorkflow;
use App\Filament\App\Resources\BudgetVersions\BudgetVersionResource;
use App\Models\Project;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBudgetVersion extends CreateRecord
{
    protected static string $resource = BudgetVersionResource::class;

    protected static ?string $title = 'Préparer une version du budget';

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = Filament::auth()->user();
        abort_unless($user instanceof User, 403);

        return BudgetVersionWorkflow::prepare(
            Project::query()->whereKey($data['project_id'])->firstOrFail(),
            $user,
            $data['reason'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return BudgetVersionResource::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Version ouverte : ajustez les montants puis soumettez-la';
    }
}
