<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExpenseKind;
use App\Enums\ExpenseStatus;
use App\Enums\RateSource;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\LogsTenantActivity;
use App\Support\Money;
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
 * @property int $amount Contre-valeur en devise du projet (plus petite unité).
 * @property int $original_amount Montant d'origine (plus petite unité de sa devise).
 * @property string $original_currency
 * @property string $rate Unités de devise du projet pour 1 unité de la devise d'origine.
 * @property Carbon|null $rate_date
 * @property RateSource $rate_source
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
            'amount' => 'integer',
            'original_amount' => 'integer',
            'rate_date' => 'date',
            'rate_source' => RateSource::class,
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

    /** Devise du budget du projet (celle de la contre-valeur). */
    public function projectCurrency(): string
    {
        return $this->project instanceof Project ? $this->project->currency : $this->original_currency;
    }

    /** Montant en devise du projet. */
    public function money(int $minor): string
    {
        return Money::format($minor, $this->projectCurrency());
    }

    /** Montant en devise d'origine. */
    public function originalMoney(int $minor): string
    {
        return Money::format($minor, $this->original_currency);
    }

    public function isConverted(): bool
    {
        return $this->original_currency !== $this->projectCurrency();
    }

    /** Montant réglé par imputation sur une avance (RM-11), en devise du projet. */
    public function settledAmount(): int
    {
        return (int) $this->settlement()->sum('counter_amount');
    }

    /** Montant réglé par imputation sur une avance, en devise d'origine. */
    public function settledOriginal(): int
    {
        return (int) $this->settlement()->sum('amount');
    }

    /** Payé, en devise du projet : paiements constatés + imputation sur avance, chaque flux compté une fois. */
    public function paidAmount(): int
    {
        return (int) $this->payments()->sum('amount') + $this->settledAmount();
    }

    /** Payé, en devise d'origine. */
    public function paidOriginal(): int
    {
        return (int) $this->payments()->sum('original_amount') + $this->settledOriginal();
    }

    /** Reste à payer = réalisé − payé, en devise du projet (zéro tant que la dépense n'est pas validée). */
    public function remainingToPay(): int
    {
        return $this->isValidated() ? max(0, $this->amount - $this->paidAmount()) : 0;
    }

    /** Reste à payer en devise d'origine : c'est dans cette devise qu'on paie. */
    public function remainingToPayOriginal(): int
    {
        return $this->isValidated() ? max(0, $this->original_amount - $this->paidOriginal()) : 0;
    }

    /**
     * Contre-valeur, au taux figé de la dépense, d'un règlement en devise
     * d'origine. Le règlement qui solde la dépense prend exactement le reste
     * en devise du projet : aucun reliquat d'arrondi.
     */
    public function counterFor(int $originalMinor): int
    {
        $remaining = $this->amount - $this->paidAmount();

        if ($originalMinor >= $this->original_amount - $this->paidOriginal()) {
            return max(0, $remaining);
        }

        return min($remaining, Money::convert($originalMinor, $this->original_currency, $this->projectCurrency(), $this->rate));
    }
}
