<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExpenseKind;
use App\Enums\ExpenseStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\LogsTenantActivity;
use App\Support\PrivateMedia;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Dépense ou engagement rattaché à une ligne budgétaire et, en option, à une
 * activité (RGB-04/05). Justificatif interne (medialibrary).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $project_id
 * @property string $budget_line_id
 * @property string|null $activity_id
 * @property ExpenseKind $kind
 * @property string $label
 * @property int $amount_gnf
 * @property Carbon $spent_on
 * @property ExpenseStatus $status
 * @property string|null $recorded_by
 * @property string|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $rejection_reason
 * @property string|null $advance_id
 */
class Expense extends Model implements HasMedia
{
    use BelongsToOrganization;

    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    use HasUlids;
    use InteractsWithMedia;
    use LogsTenantActivity;
    use SoftDeletes;

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'kind' => 'realisee',
        'status' => 'demandee',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => ExpenseKind::class,
            'status' => ExpenseStatus::class,
            'decided_at' => 'datetime',
            'amount_gnf' => 'integer',
            'spent_on' => 'date',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('justificatif')
            ->useDisk(PrivateMedia::DISK)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'application/pdf']);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<BudgetLine, $this> */
    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(BudgetLine::class);
    }

    /** @return BelongsTo<Activity, $this> */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return HasMany<ExpensePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(ExpensePayment::class)->orderBy('paid_on');
    }

    /**
     * Avance que cette dépense justifie, le cas échéant.
     *
     * @return BelongsTo<Advance, $this>
     */
    public function advance(): BelongsTo
    {
        return $this->belongsTo(Advance::class);
    }

    /** @return HasOne<AdvanceSettlement, $this> */
    public function settlement(): HasOne
    {
        return $this->hasOne(AdvanceSettlement::class);
    }

    public function isPending(): bool
    {
        return $this->status === ExpenseStatus::Demandee;
    }

    public function isValidated(): bool
    {
        return $this->status === ExpenseStatus::Validee;
    }

    /** Montant réglé par imputation sur une avance (RM-11). */
    public function settledAmount(): int
    {
        return (int) $this->settlement()->sum('amount_gnf');
    }

    /** Payé : paiements constatés + imputation sur avance, chaque flux compté une fois. */
    public function paidAmount(): int
    {
        return (int) $this->payments()->sum('amount_gnf') + $this->settledAmount();
    }

    /** Reste à payer = réalisé − payé (zéro tant que la dépense n'est pas validée). */
    public function remainingToPay(): int
    {
        return $this->isValidated() ? max(0, $this->amount_gnf - $this->paidAmount()) : 0;
    }
}
