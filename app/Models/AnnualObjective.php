<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActivityStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Objectif de l'année : reçoit la contribution d'activités, projets compris (RM-03).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $annual_plan_id
 * @property string $code
 * @property string $title
 * @property string|null $description
 * @property string|null $responsible_user_id
 * @property int $position
 * @property-read AnnualPlan $plan
 */
class AnnualObjective extends TenantModel
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AnnualObjective $objective): void {
            if ($objective->position === 0 || $objective->getAttribute('position') === null) {
                $objective->position = (int) static::query()
                    ->where('annual_plan_id', $objective->annual_plan_id)
                    ->withTrashed()
                    ->max('position') + 1;
            }

            if (blank($objective->getAttribute('code'))) {
                $objective->code = 'O'.$objective->position;
            }
        });
    }

    /** @return BelongsTo<AnnualPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(AnnualPlan::class, 'annual_plan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    /** @return BelongsToMany<Activity, $this> */
    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'activity_annual_objective')
            ->withPivot('organization_id');
    }

    public function fullTitle(): string
    {
        return $this->code.' · '.$this->title;
    }

    /**
     * Objectifs auxquels une activité de cette période peut contribuer : ceux des
     * plans dont l'exercice couvre ses dates (RM-03).
     *
     * @param  Builder<AnnualObjective>  $query
     * @return Builder<AnnualObjective>
     */
    public function scopeForPeriod(Builder $query, Carbon|string|null $start, Carbon|string|null $end = null): Builder
    {
        if (blank($start)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('plan', function (Builder $p) use ($start, $end): void {
            /** @var Builder<AnnualPlan> $p */
            $p->overlapping($start, $end);
        });
    }

    /**
     * Avancement : activités faites / activités non annulées.
     *
     * @return array{done: int, total: int, late: int}
     */
    public function progress(): array
    {
        $activities = $this->activities()->get(['activities.id', 'status', 'planned_start', 'planned_end']);
        $active = $activities->reject(fn (Activity $a): bool => $a->status === ActivityStatus::Annulee);

        return [
            'done' => $active->filter(fn (Activity $a): bool => $a->status === ActivityStatus::Realisee)->count(),
            'total' => $active->count(),
            'late' => $active->filter(fn (Activity $a): bool => $a->isLate())->count(),
        ];
    }
}
