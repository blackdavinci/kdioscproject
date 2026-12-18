<?php

declare(strict_types=1);

namespace App\Filament\App\Widgets;

use App\Enums\ActivityStatus;
use App\Enums\TaskStatus;
use App\Models\BudgetLine;
use App\Models\Organization;
use App\Models\Task;
use App\Support\Conversion;
use App\Support\DashboardScope;
use App\Support\Money;
use Filament\Facades\Filament;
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

        $thisMonth = DashboardScope::activities()
            ->where('status', '!=', ActivityStatus::Annulee->value)
            ->whereBetween('planned_start', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]);
        $planned = (clone $thisMonth)->count();
        $done = (clone $thisMonth)->where('status', ActivityStatus::Realisee->value)->count();

        $lines = BudgetLine::query()->whereIn('project_id', $projectIds)->with('project')->get();
        $alerts = $lines->filter(fn (BudgetLine $l): bool => $l->isOverThreshold())->count();

        // Chaque projet a sa devise : on ramène tout dans celle de l'organisation
        // au taux de référence ; un projet sans taux est laissé de côté et signalé.
        $organization = Filament::getTenant();
        $orgCurrency = $organization instanceof Organization ? ($organization->currency ?: 'GNF') : 'GNF';
        $budget = 0;
        $spent = 0;
        $skipped = 0;

        foreach ($lines->groupBy('project_id') as $projectLines) {
            $currency = $projectLines->first()?->currency() ?? $orgCurrency;
            $projectBudget = (int) $projectLines->sum('amount');
            $projectSpent = (int) $projectLines->sum(fn (BudgetLine $l): int => $l->spent());

            $b = $organization instanceof Organization ? Conversion::toOrganization($projectBudget, $currency, $organization) : $projectBudget;
            $sp = $organization instanceof Organization ? Conversion::toOrganization($projectSpent, $currency, $organization) : $projectSpent;

            if ($b === null || $sp === null) {
                $skipped++;

                continue;
            }

            $budget += $b;
            $spent += $sp;
        }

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
                ->description(($alerts > 0
                    ? $alerts.' ligne(s) de budget presque épuisée(s)'
                    : Money::format($spent, $orgCurrency).' utilisés sur '.Money::format($budget, $orgCurrency))
                    .($skipped > 0 ? ' · '.$skipped.' projet(s) en devise sans taux de référence, non compté(s)' : ''))
                ->icon('heroicon-o-banknotes')
                ->color($alerts > 0 ? 'warning' : 'success'),
            Stat::make('Tâches en retard', (string) $overdue)
                ->description($overdue > 0 ? 'tâches dont la date est passée' : 'aucune, bravo')
                ->icon('heroicon-o-clock')
                ->color($overdue > 0 ? 'warning' : 'gray'),
        ];
    }
}
