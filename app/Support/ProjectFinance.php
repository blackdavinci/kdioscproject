<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AdvanceStatus;
use App\Enums\ExpenseKind;
use App\Enums\ExpenseStatus;
use App\Models\Advance;
use App\Models\AdvanceSettlement;
use App\Models\Expense;
use App\Models\ExpensePayment;

/**
 * Montants financiers d'un projet selon les définitions uniques du CDC v2.5
 * §6.6. Chaque flux est compté une seule fois (RM-11) : une dépense réglée
 * par une avance n'ajoute aucun décaissement, l'avance l'a déjà été.
 */
final class ProjectFinance
{
    /**
     * @return array{realise: int, paye: int, reste_a_payer: int, avances_a_justifier: int, tresorerie_decaissee: int}
     */
    public static function for(string $projectId): array
    {
        $validated = fn () => Expense::query()
            ->where('project_id', $projectId)
            ->where('kind', ExpenseKind::Realisee->value)
            ->where('status', ExpenseStatus::Validee->value);

        $realise = (int) $validated()->sum('amount_gnf');
        $direct = (int) ExpensePayment::query()->whereIn('expense_id', $validated()->select('id'))->sum('amount_gnf');
        $settled = (int) AdvanceSettlement::query()->whereIn('expense_id', $validated()->select('id'))->sum('amount_gnf');

        $advances = Advance::query()
            ->where('project_id', $projectId)
            ->whereIn('status', [AdvanceStatus::Versee->value, AdvanceStatus::Cloturee->value])
            ->get();

        $disbursed = (int) $advances->sum('disbursed_gnf');
        $refunded = (int) $advances->sum('refunded_gnf');
        $toJustify = (int) $advances->sum(fn (Advance $a): int => $a->remainingToJustify());

        return [
            'realise' => $realise,
            'paye' => $direct + $settled,
            'reste_a_payer' => max(0, $realise - $direct - $settled),
            'avances_a_justifier' => $toJustify,
            'tresorerie_decaissee' => $direct + $disbursed - $refunded,
        ];
    }
}
