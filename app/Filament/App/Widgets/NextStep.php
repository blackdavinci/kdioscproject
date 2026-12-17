<?php

declare(strict_types=1);

namespace App\Filament\App\Widgets;

use App\Enums\ActivityStatus;
use App\Enums\TaskStatus;
use App\Filament\App\Pages\BudgetTracking;
use App\Filament\App\Pages\MyTasks;
use App\Filament\App\Resources\Activities\ActivityResource;
use App\Models\Activity;
use App\Models\BudgetLine;
use App\Models\Task;
use App\Models\User;
use App\Support\DashboardScope;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

/**
 * « Prochaine étape conseillée » de l'accueil : une seule chose à faire, dite en
 * clair, avec le bouton qui y mène. On choisit la plus urgente dans l'ordre :
 * activité passée non notée, tâche personnelle en retard, ligne budgétaire au-dessus
 * de son seuil. Sinon, on rassure : tout est à jour.
 */
class NextStep extends Widget
{
    protected string $view = 'filament.app.widgets.next-step';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 0;

    /**
     * @return array{tone: string, title: string, message: string, actionLabel: ?string, actionUrl: ?string}
     */
    public function suggestion(): array
    {
        $projectIds = DashboardScope::visibleProjectIds();
        $user = Filament::auth()->user();

        $late = Activity::query()
            ->whereIn('project_id', $projectIds)
            ->where('status', ActivityStatus::Planifiee->value)
            ->whereDate('planned_start', '<', now()->toDateString())
            ->oldest('planned_start')
            ->first();

        if ($late !== null) {
            return [
                'tone' => 'warning',
                'title' => 'Prochaine étape conseillée',
                'message' => 'L’activité « '.$late->title.' » était prévue le '.$late->planned_start->format('d/m/Y').', mais n’a pas encore été notée comme faite.',
                'actionLabel' => 'La noter maintenant',
                'actionUrl' => ActivityResource::canEdit($late) ? ActivityResource::getUrl('edit', ['record' => $late]) : null,
            ];
        }

        if ($user instanceof User) {
            $task = Task::query()
                ->where('assignee_user_id', $user->id)
                ->where('status', '!=', TaskStatus::Termine->value)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now()->toDateString())
                ->oldest('due_date')
                ->first();

            if ($task !== null) {
                return [
                    'tone' => 'warning',
                    'title' => 'Prochaine étape conseillée',
                    'message' => 'Votre tâche « '.$task->title.' » devait être finie le '.$task->due_date?->format('d/m/Y').'.',
                    'actionLabel' => 'Voir mes tâches',
                    'actionUrl' => MyTasks::canAccess() ? MyTasks::getUrl() : null,
                ];
            }
        }

        if (BudgetTracking::canAccess()) {
            $line = BudgetLine::query()
                ->whereIn('project_id', $projectIds)
                ->get()
                ->first(fn (BudgetLine $l): bool => $l->isOverThreshold());

            if ($line !== null) {
                return [
                    'tone' => 'warning',
                    'title' => 'Prochaine étape conseillée',
                    'message' => 'La ligne de budget « '.$line->label.' » a déjà utilisé '.round((float) $line->consumptionRate()).' % de son montant.',
                    'actionLabel' => 'Voir le budget',
                    'actionUrl' => BudgetTracking::getUrl(),
                ];
            }
        }

        return [
            'tone' => 'success',
            'title' => 'Tout est à jour',
            'message' => 'Aucune activité ni tâche en retard. Rien d’urgent aujourd’hui.',
            'actionLabel' => null,
            'actionUrl' => null,
        ];
    }
}
