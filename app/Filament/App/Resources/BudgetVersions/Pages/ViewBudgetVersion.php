<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetVersions\Pages;

use App\Actions\Budget\BudgetVersionWorkflow;
use App\Filament\App\Resources\BudgetVersions\BudgetVersionResource;
use App\Models\BudgetVersion;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class ViewBudgetVersion extends ViewRecord
{
    protected static string $resource = BudgetVersionResource::class;

    public function getTitle(): string
    {
        $record = $this->version();

        return $record->name().' · '.$record->project?->title;
    }

    private function version(): BudgetVersion
    {
        $record = $this->getRecord();
        assert($record instanceof BudgetVersion);

        return $record;
    }

    private function user(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->reloading(Action::make('submit')
                ->label('Soumettre pour approbation')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->visible(fn (): bool => ($u = $this->user()) instanceof User && BudgetVersionWorkflow::canEdit($u, $this->version()))
                ->requiresConfirmation()
                ->modalDescription('La version ne sera plus modifiable, sauf si elle est refusée.')
                ->action(fn () => $this->attempt(fn (User $u) => BudgetVersionWorkflow::submit($this->version(), $u), 'Version soumise pour approbation'))),

            $this->reloading(Action::make('approve')
                ->label('Approuver')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->visible(fn (): bool => ($u = $this->user()) instanceof User && BudgetVersionWorkflow::canDecide($u, $this->version()))
                ->requiresConfirmation()
                ->modalDescription('La version passe en vigueur : ses montants deviennent l’approuvé de chaque ligne. La version précédente reste consultable.')
                ->action(fn () => $this->attempt(fn (User $u) => BudgetVersionWorkflow::approve($this->version(), $u), 'Budget approuvé, en vigueur'))),

            $this->reloading(Action::make('reject')
                ->label('Refuser')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (): bool => ($u = $this->user()) instanceof User && BudgetVersionWorkflow::canDecide($u, $this->version()))
                ->schema([
                    Textarea::make('reason')->label('Motif du refus')->required()->rows(3),
                ])
                ->action(fn (array $data) => $this->attempt(fn (User $u) => BudgetVersionWorkflow::reject($this->version(), $u, (string) $data['reason']), 'Version renvoyée en préparation'))),

            EditAction::make()
                ->label('Modifier les montants')
                ->icon(Heroicon::OutlinedPencilSquare),

            DeleteAction::make()->label('Abandonner cette version'),
        ];
    }

    /** @param  callable(User): void  $step */
    private function attempt(callable $step, string $success): void
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        try {
            $step($user);
        } catch (ValidationException $e) {
            Notification::make()->danger()->title('Action impossible')->body(implode(' ', $e->validator->errors()->all()))->send();

            return;
        }

        Notification::make()->success()->title($success)->send();
    }

    /** Après l'action, la fiche est rechargée pour refléter le nouvel état. */
    private function reloading(Action $action): Action
    {
        return $action->after(fn () => $this->redirect(BudgetVersionResource::getUrl('view', ['record' => $this->getRecord()]), navigate: true));
    }
}
