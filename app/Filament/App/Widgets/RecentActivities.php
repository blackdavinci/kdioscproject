<?php

declare(strict_types=1);

namespace App\Filament\App\Widgets;

use App\Enums\ActivityStatus;
use App\Filament\App\Resources\Activities\ActivityResource;
use App\Models\Activity;
use App\Support\DashboardScope;
use Filament\Widgets\Widget;

/**
 * Dernières activités de l'accueil (RGD-03), en carte « liste » : statut en clair
 * (Faite, Prévue, En retard) et la date sous le statut. Scopé aux projets visibles.
 */
class RecentActivities extends Widget
{
    protected string $view = 'filament.app.widgets.list-card';

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected static ?int $sort = 2;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $query = Activity::query()
            ->with(['project', 'locality'])
            ->whereIn('project_id', DashboardScope::visibleProjectIds())
            ->where('status', '!=', ActivityStatus::Annulee->value);

        $rows = (clone $query)->latest('planned_start')->limit(5)->get()
            ->map(function (Activity $a): array {
                [$badge, $color, $meta] = self::plainStatus($a);

                return [
                    'icon' => 'heroicon-o-calendar-days',
                    'title' => $a->title,
                    'subtitle' => collect([$a->project?->title, $a->locality?->name])->filter()->implode(' · '),
                    'url' => ActivityResource::canEdit($a) ? ActivityResource::getUrl('edit', ['record' => $a]) : null,
                    'badge' => $badge,
                    'badgeColor' => $color,
                    'meta' => $meta,
                ];
            })->all();

        return [
            'heading' => 'Dernières activités',
            'count' => (clone $query)->count(),
            'moreUrl' => ActivityResource::canAccess() ? ActivityResource::getUrl() : null,
            'moreLabel' => 'Voir tout',
            'rows' => $rows,
            'empty' => 'Aucune activité pour l’instant.',
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private static function plainStatus(Activity $activity): array
    {
        if ($activity->status === ActivityStatus::Realisee) {
            return ['Faite', 'success', 'le '.($activity->realized_at ?? $activity->planned_start)->format('d/m/Y')];
        }

        if ($activity->planned_start->isBefore(now()->startOfDay())) {
            return ['En retard', 'warning', 'prévue le '.$activity->planned_start->format('d/m/Y')];
        }

        return ['Prévue', 'info', 'le '.$activity->planned_start->format('d/m/Y')];
    }
}
