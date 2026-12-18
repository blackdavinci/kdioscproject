<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Support;

use App\Enums\ActivityStatus;
use App\Filament\App\Resources\Activities\ActivityResource;
use App\Models\Activity;
use App\Models\AnnualObjective;
use App\Models\AnnualPlan;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Données de la vue de l'année : mois de l'exercice en colonnes, activités
 * regroupées par objectif (une activité peut figurer sous plusieurs objectifs),
 * puis celles qui ne sont rattachées à aucun objectif du plan.
 */
final class AnnualPlanBoard
{
    public const ORGANIZATION = 'organisation';

    /**
     * @return list<Carbon> premier jour de chaque mois affiché
     */
    public static function months(AnnualPlan $plan, ?int $quarter = null): array
    {
        $months = [];
        $cursor = $plan->starts_on->copy()->startOfMonth();

        for ($i = 0; $i < 12; $i++) {
            if ($quarter === null || intdiv($i, 3) + 1 === $quarter) {
                $months[] = $cursor->copy();
            }
            $cursor->addMonthNoOverflow();
        }

        return $months;
    }

    /**
     * @param  Builder<Activity>  $visible  activités que l'utilisateur peut voir
     * @return list<array{objective: ?AnnualObjective, rows: list<array<string, mixed>>}>
     */
    public static function groups(AnnualPlan $plan, Builder $visible, ?string $project = null, ?string $responsible = null, ?int $quarter = null): array
    {
        $months = self::months($plan, $quarter);
        $from = $months[0]->copy();
        $to = $months[count($months) - 1]->copy()->endOfMonth();

        $activities = $visible
            ->whereIn('activities.id', $plan->activitiesQuery()->select('activities.id'))
            ->where('planned_start', '<=', $to->toDateString())
            ->whereRaw('COALESCE(planned_end, planned_start) >= ?', [$from->toDateString()])
            ->when($project === self::ORGANIZATION, fn (Builder $q): Builder => $q->whereNull('project_id'))
            ->when(filled($project) && $project !== self::ORGANIZATION, fn (Builder $q): Builder => $q->where('project_id', $project))
            ->when(filled($responsible), fn (Builder $q): Builder => $q->where('responsible_user_id', $responsible))
            ->with(['project', 'responsibleUser', 'responsibleTeamMember', 'annualObjectives'])
            ->orderBy('planned_start')
            ->get();

        $groups = [];

        foreach ($plan->objectives()->with('responsible')->get() as $objective) {
            $groups[] = [
                'objective' => $objective,
                'rows' => self::rows($activities->filter(fn (Activity $a): bool => $a->annualObjectives->contains('id', $objective->id)), $months),
            ];
        }

        $groups[] = [
            'objective' => null,
            'rows' => self::rows($activities->filter(fn (Activity $a): bool => $a->annualObjectives->where('annual_plan_id', $plan->id)->isEmpty()), $months),
        ];

        return $groups;
    }

    /**
     * @param  Collection<int, Activity>  $activities
     * @param  list<Carbon>  $months
     * @return list<array<string, mixed>>
     */
    private static function rows(Collection $activities, array $months): array
    {
        return array_values($activities->map(function (Activity $a) use ($months): array {
            $start = $a->planned_start->copy()->startOfMonth();
            $end = ($a->planned_end ?? $a->planned_start)->copy()->startOfMonth();

            [$label, $tone] = match (true) {
                $a->status === ActivityStatus::Realisee => ['Faite', 'done'],
                $a->status === ActivityStatus::Annulee => ['Annulée', 'cancelled'],
                $a->isLate() => ['En retard', 'late'],
                default => ['Prévue', 'planned'],
            };

            return [
                'title' => $a->title,
                'url' => ActivityResource::canView($a) ? ActivityResource::getUrl('view', ['record' => $a]) : null,
                'context' => $a->project instanceof Project ? $a->project->title : 'Organisation',
                'responsible' => $a->responsibleName(),
                'dates' => $a->planned_start->format('d/m')
                    .($a->planned_end !== null && ! $a->planned_end->isSameDay($a->planned_start) ? ' → '.$a->planned_end->format('d/m') : ''),
                'label' => $label,
                'tone' => $tone,
                'cells' => array_map(fn (Carbon $m): bool => $m->betweenIncluded($start, $end), $months),
            ];
        })->all());
    }
}
