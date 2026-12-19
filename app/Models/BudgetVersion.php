<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BudgetVersionStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Version du budget d'un projet (RM-12) : n° 1 = budget initial, puis
 * révisions. Approuvée, elle passe « en vigueur » et ses montants sont
 * reportés sur les lignes ; la précédente devient « remplacée » et reste
 * consultable.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $project_id
 * @property int $number
 * @property BudgetVersionStatus $status
 * @property string|null $reason
 * @property string|null $rejection_reason
 * @property string|null $created_by
 * @property string|null $submitted_by
 * @property Carbon|null $submitted_at
 * @property string|null $approved_by
 * @property Carbon|null $approved_at
 * @property-read Project|null $project
 */
class BudgetVersion extends TenantModel
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => BudgetVersionStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function name(): string
    {
        return $this->number === 1 ? 'Budget initial' : 'Révision '.($this->number - 1);
    }

    public function total(): int
    {
        return (int) $this->lines()->sum('amount');
    }

    public function previousTotal(): ?int
    {
        return $this->number === 1 ? null : (int) $this->lines()->sum('previous_amount');
    }

    public function currency(): string
    {
        return $this->project instanceof Project ? $this->project->currency : 'GNF';
    }

    public function money(int $minor): string
    {
        return Money::format($minor, $this->currency());
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return HasMany<BudgetVersionLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(BudgetVersionLine::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
