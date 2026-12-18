<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdvanceStatus;
use App\Enums\ExpensePaymentMethod;
use App\Enums\ExpenseStatus;
use App\Enums\RateSource;
use App\Support\Money;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Avance versée à un agent, justifiée ensuite par des dépenses (CDC v2.5 §6.6).
 *
 * Reste à justifier = versé − justifié − remboursé. Une avance versée n'est
 * pas une dépense (RM-11).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $project_id
 * @property string $beneficiary_id
 * @property string $purpose
 * @property int $amount_requested Montants de l'avance dans sa devise (plus petite unité).
 * @property string $currency Devise de l'avance (souvent la devise locale).
 * @property string|null $rate Unités de devise du projet pour 1 unité de la devise de l'avance, figé au versement.
 * @property Carbon|null $rate_date
 * @property RateSource|null $rate_source
 * @property int $disbursed_counter Versé, en devise du projet.
 * @property int $refunded_counter Remboursé, en devise du projet.
 * @property AdvanceStatus $status
 * @property string|null $requested_by
 * @property string|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $rejection_reason
 * @property int $disbursed
 * @property Carbon|null $disbursed_on
 * @property ExpensePaymentMethod|null $disbursement_method
 * @property string|null $disbursement_reference
 * @property string|null $disbursed_by
 * @property Carbon|null $justify_by
 * @property int $refunded
 * @property Carbon|null $refunded_on
 * @property string|null $refund_reference
 * @property Carbon|null $closed_at
 * @property string|null $closed_by
 * @property Carbon|null $overdue_notified_at
 * @property Carbon|null $created_at
 */
class Advance extends TenantModel
{
    protected $guarded = ['id'];

    protected $attributes = [
        'status' => 'demandee',
        'disbursed' => 0,
        'refunded' => 0,
        'disbursed_counter' => 0,
        'refunded_counter' => 0,
        'currency' => 'GNF',
    ];

    protected function casts(): array
    {
        return [
            'status' => AdvanceStatus::class,
            'amount_requested' => 'integer',
            'disbursed' => 'integer',
            'refunded' => 'integer',
            'disbursed_counter' => 'integer',
            'refunded_counter' => 'integer',
            'rate_date' => 'date',
            'rate_source' => RateSource::class,
            'disbursement_method' => ExpensePaymentMethod::class,
            'decided_at' => 'datetime',
            'disbursed_on' => 'date',
            'justify_by' => 'date',
            'refunded_on' => 'date',
            'closed_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'beneficiary_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return BelongsTo<User, $this> */
    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    /**
     * Dépenses présentées en justification (toutes étapes).
     *
     * @return HasMany<Expense, $this>
     */
    public function justifications(): HasMany
    {
        return $this->hasMany(Expense::class)->orderBy('spent_on');
    }

    /** @return HasMany<AdvanceSettlement, $this> */
    public function settlements(): HasMany
    {
        return $this->hasMany(AdvanceSettlement::class);
    }

    /** Justifié : montant imputé sur l'avance par les justifications acceptées. */
    public function justifiedAmount(): int
    {
        return (int) $this->settlements()->sum('amount');
    }

    /** Reste à justifier = versé − justifié − remboursé. */
    public function remainingToJustify(): int
    {
        if ($this->disbursed === 0) {
            return 0;
        }

        return max(0, $this->disbursed - $this->justifiedAmount() - $this->refunded);
    }

    public function pendingJustificationsAmount(): int
    {
        return (int) $this->justifications()->where('status', ExpenseStatus::Demandee->value)->sum('original_amount');
    }

    /** Montant dans la devise de l'avance. */
    public function money(int $minor): string
    {
        return Money::format($minor, $this->currency);
    }

    public function isConverted(): bool
    {
        return $this->currency !== $this->projectCurrency();
    }

    public function projectCurrency(): string
    {
        return $this->project instanceof Project ? $this->project->currency : $this->currency;
    }

    /** Contre-valeur en devise du projet, au taux figé du versement. */
    public function counter(int $minor): int
    {
        return Money::convert($minor, $this->currency, $this->projectCurrency(), $this->rate ?? 1);
    }

    /** Reste à justifier, en devise du projet. */
    public function remainingCounter(): int
    {
        return $this->counter($this->remainingToJustify());
    }

    public function isDisbursed(): bool
    {
        return $this->status === AdvanceStatus::Versee;
    }

    public function isOverdue(?Carbon $today = null): bool
    {
        return $this->isDisbursed()
            && $this->justify_by !== null
            && $this->justify_by->lt(($today ?? now())->startOfDay())
            && $this->remainingToJustify() > 0;
    }
}
