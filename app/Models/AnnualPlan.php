<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AnnualPlanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Plan de travail de l'organisation pour un exercice (CDC v2.5 §6.2).
 *
 * @property string $id
 * @property string $organization_id
 * @property int $year
 * @property string $title
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property AnnualPlanStatus $status
 * @property Carbon|null $validated_at
 * @property string|null $validated_by
 * @property string|null $notes
 */
class AnnualPlan extends TenantModel
{
    protected $guarded = ['id'];

    protected $attributes = [
        'status' => 'brouillon',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => AnnualPlanStatus::class,
            'validated_at' => 'datetime',
        ];
    }

    /**
     * Dates de l'exercice qui commence l'année $year, selon le mois de début
     * d'année fiscale de l'organisation.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function periodFor(int $year, int $fiscalYearStart = 1): array
    {
        $start = Carbon::createFromDate($year, max(1, min(12, $fiscalYearStart)), 1)->startOfDay();

        return [$start, $start->copy()->addYear()->subDay()];
    }

    /** « Exercice 2026 », ou « Exercice 2026-2027 » quand il chevauche deux années. */
    public static function labelFor(int $year, int $fiscalYearStart = 1): string
    {
        return $fiscalYearStart === 1 ? "Exercice {$year}" : "Exercice {$year}-".($year + 1);
    }

    /** @return HasMany<AnnualObjective, $this> */
    public function objectives(): HasMany
    {
        return $this->hasMany(AnnualObjective::class)->orderBy('position');
    }

    /** @return BelongsTo<User, $this> */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function isValidated(): bool
    {
        return $this->status === AnnualPlanStatus::Valide;
    }

    /**
     * Plans dont l'exercice recoupe la période donnée.
     *
     * @param  Builder<AnnualPlan>  $query
     * @return Builder<AnnualPlan>
     */
    public function scopeOverlapping(Builder $query, Carbon|string $start, Carbon|string|null $end = null): Builder
    {
        $start = Carbon::parse($start)->toDateString();
        $end = Carbon::parse($end ?? $start)->toDateString();

        return $query->where('starts_on', '<=', $end)->where('ends_on', '>=', $start);
    }

    /**
     * Activités de l'exercice : celles de l'organisation et celles des projets
     * dont la période prévue (ou la date de réalisation) tombe dans l'exercice.
     *
     * @return Builder<Activity>
     */
    public function activitiesQuery(): Builder
    {
        $start = $this->starts_on->toDateString();
        $end = $this->ends_on->toDateString();

        return Activity::query()
            ->where(function (Builder $q) use ($start, $end): void {
                $q->where(fn (Builder $p): Builder => $p->where('planned_start', '<=', $end)
                    ->whereRaw('COALESCE(planned_end, planned_start) >= ?', [$start]))
                    ->orWhereBetween('realized_at', [$start, $end]);
            });
    }
}
