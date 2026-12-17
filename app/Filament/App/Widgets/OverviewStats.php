<?php

declare(strict_types=1);

namespace App\Filament\App\Widgets;

use App\Enums\ActivityStatus;
use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\BudgetLine;
use App\Models\Task;
use App\Support\DashboardScope;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Trois chiffres de l'accueil (RGD-02), dits en clair et expliqués sous le chiffre :
 * activités faites ce mois, part du budget utilisée, tâches en retard. Scopé au rôle.
 */
class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $projectIds = DashboardScope::visibleProjectIds();

        $thisMonth = Activity::query()
            ->whereIn('project_id', $projectIds)
            ->where('status', '!=', ActivityStatus::Annulee->value)
            ->whereBetween('planned_start', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]);
        $planned = (clone $thisMonth)->count();
        $done = (clone $thisMonth)->where('status', ActivityStatus::Realisee->value)->count();

        $lines = BudgetLine::query()->whereIn('project_id', $projectIds)->get();
        $budget = (int) $lines->sum('amount_gnf');
        $spent = (int) $lines->sum(fn (BudgetLine $l): int => $l->spent());
        $alerts = $lines->filter(fn (BudgetLine $l): bool => $l->isOverThreshold())->count();

        $overdue = Task::query()
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->where('status', '!=', TaskStatus::Termine->value)
            ->where(function ($q) use ($projectIds): void {
                $q->whereIn('project_id', $projectIds)->orWhereNull('project_id');
            })
            ->count();

        return [
            Stat::make('Activités faites ce mois', $done.' sur '.$planned)
                ->description($planned > 0 ? 'activités prévues ce mois et déjà notées comme faites' : 'aucune activité prévue ce mois')
                ->icon('heroicon-o-calendar-days')
                ->color('primary'),
            Stat::make('Budget déjà utilisé', $budget > 0 ? round($spent / $budget * 100).' %' : '—')
                ->description($alerts > 0
                    ? $alerts.' ligne(s) de budget presque épuisée(s)'
                    : number_format($spent, 0, ',', ' ').' GNF dépensés sur '.number_format($budget, 0, ',', ' ').' GNF')
                ->icon('heroicon-o-banknotes')
                ->color($alerts > 0 ? 'warning' : 'success'),
            Stat::make('Tâches en retard', (string) $overdue)
                ->description($overdue > 0 ? 'tâches dont la date est passée' : 'aucune, bravo')
                ->icon('heroicon-o-clock')
                ->color($overdue > 0 ? 'warning' : 'gray'),
        ];
    }
}
