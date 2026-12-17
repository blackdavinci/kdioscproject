<?php

declare(strict_types=1);

namespace App\Filament\App\Widgets;

use App\Enums\TaskStatus;
use App\Filament\App\Pages\MyTasks;
use App\Filament\App\Resources\Tasks\TaskResource;
use App\Models\Task;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

/**
 * « Mes prochaines tâches » sur l'accueil : les tâches ouvertes de l'utilisateur,
 * les plus urgentes d'abord, avec « En retard » quand la date est passée.
 */
class UpcomingTasks extends Widget
{
    protected string $view = 'filament.app.widgets.list-card';

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 1];

    protected static ?int $sort = 3;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Filament::auth()->user();
        $userId = $user instanceof User ? $user->id : null;

        $query = Task::query()
            ->with('project')
            ->where('assignee_user_id', $userId)
            ->where('status', '!=', TaskStatus::Termine->value);

        $rows = (clone $query)
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->limit(5)
            ->get()
            ->map(function (Task $t): array {
                $late = $t->due_date !== null && $t->due_date->isBefore(now()->startOfDay());

                return [
                    'icon' => 'heroicon-o-check-circle',
                    'title' => $t->title,
                    'subtitle' => $t->project->title ?? 'Tâche interne',
                    'url' => TaskResource::canView($t) ? TaskResource::getUrl('view', ['record' => $t]) : null,
                    'badge' => $late ? 'En retard' : 'À faire',
                    'badgeColor' => $late ? 'warning' : 'gray',
                    'meta' => $t->due_date !== null ? 'pour le '.$t->due_date->format('d/m/Y') : 'sans date',
                ];
            })->all();

        return [
            'heading' => 'Mes prochaines tâches',
            'count' => (clone $query)->count(),
            'moreUrl' => MyTasks::canAccess() ? MyTasks::getUrl() : null,
            'moreLabel' => 'Voir mes tâches',
            'rows' => $rows,
            'empty' => 'Aucune tâche à faire. Bravo !',
        ];
    }

    public static function canView(): bool
    {
        return Filament::auth()->user() instanceof User;
    }
}
