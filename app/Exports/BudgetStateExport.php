<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\BudgetLine;
use App\Models\Project;
use App\Support\Money;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Export Excel de l'état budgétaire d'un projet (RGB-08) : lignes, budget, engagé,
 * dépensé, disponible, taux. Aucun nominatif.
 */
class BudgetStateExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(private readonly string $projectId) {}

    /**
     * @return array<int, array<int, float|int|string>>
     */
    public function array(): array
    {
        $lines = BudgetLine::query()
            ->where('project_id', $this->projectId)
            ->with('category')
            ->orderBy('label')
            ->get();

        $cur = $this->currency();
        $m = fn (int $minor): float|int => Money::toMajor($minor, $cur);

        $rows = $lines->map(fn (BudgetLine $l): array => [
            (string) data_get($l, 'category.name', '—'),
            $l->label,
            $m($l->amount),
            $m($l->committed()),
            $m($l->spent()),
            $m($l->available()),
            $l->consumptionRate() !== null ? round($l->consumptionRate() * 100).' %' : '—',
        ])->all();

        // Ligne de total.
        $rows[] = [
            'TOTAL',
            '',
            $m((int) $lines->sum('amount')),
            $m((int) $lines->sum(fn (BudgetLine $l): int => $l->committed())),
            $m((int) $lines->sum(fn (BudgetLine $l): int => $l->spent())),
            $m((int) $lines->sum(fn (BudgetLine $l): int => $l->available())),
            '',
        ];

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        $cur = $this->currency();

        return ['Rubrique', 'Ligne', "Approuvé ({$cur})", "Engagé ({$cur})", "Réalisé ({$cur})", "Disponible ({$cur})", 'Consommation'];
    }

    private function currency(): string
    {
        return (string) (Project::query()->whereKey($this->projectId)->value('currency') ?? 'GNF');
    }

    public function title(): string
    {
        return 'État budgétaire';
    }

    public function projectTitle(): string
    {
        return Project::query()->whereKey($this->projectId)->value('title') ?? 'Projet';
    }
}
