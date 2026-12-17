<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CalendarEventType;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Événement du calendrier institutionnel (CDC v2.5 §6.1) : AG, conseil, échéance.
 * Peut générer des tâches de préparation, rattachées à l'organisation (RM-04).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $title
 * @property CalendarEventType $type
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 */
class CalendarEvent extends TenantModel
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CalendarEventType::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function isPast(?Carbon $today = null): bool
    {
        $today = ($today ?? now())->startOfDay();

        return ($this->ends_on ?? $this->starts_on)->lt($today);
    }

    /** @return HasMany<Task, $this> */
    public function preparationTasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
