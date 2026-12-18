<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ExpenseKind;
use App\Enums\ExpenseStatus;
use App\Models\BudgetLine;
use App\Models\Expense;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $line = BudgetLine::factory()->create();

        return [
            'organization_id' => $line->organization_id,
            'project_id' => $line->project_id,
            'budget_line_id' => $line->id,
            'kind' => ExpenseKind::Realisee,
            'status' => ExpenseStatus::Validee,
            'label' => fake()->sentence(3),
            'amount' => fake()->numberBetween(100_000, 50_000_000),
            'spent_on' => fake()->dateTimeBetween('-3 months', 'now'),
        ];
    }

    /**
     * Par défaut, dépense dans la devise du projet : le montant d'origine
     * reprend la contre-valeur, au taux 1.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Expense $expense): void {
            if ((int) $expense->getAttribute('original_amount') === 0) {
                $expense->setAttribute('original_amount', $expense->amount);
            }

            if ($expense->getAttribute('original_currency') === null) {
                $expense->setAttribute('original_currency', Project::query()->whereKey($expense->project_id)->value('currency') ?? 'GNF');
            }
        });
    }

    /** Dépense saisie, en attente de validation. */
    public function pending(): static
    {
        return $this->state(['status' => ExpenseStatus::Demandee]);
    }

    public function commitment(): static
    {
        return $this->state(['kind' => ExpenseKind::Engagement]);
    }
}
