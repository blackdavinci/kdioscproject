<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\RateMethod;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\LogsTenantActivity;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Projet (RGP-01) — entité centrale, isolée par organisation. Porte le cadre
 * logique, l'équipe, les bailleurs/montants, la zone et les partages bailleur.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $title
 * @property string|null $description
 * @property string|null $target_groups
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property ProjectStatus $status
 * @property string|null $created_by
 * @property string $currency Devise du budget : celle du financement principal.
 * @property RateMethod $rate_method
 */
class Project extends Model
{
    use BelongsToOrganization;

    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    use HasUlids;
    use LogsTenantActivity;
    use SoftDeletes;

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => ProjectStatus::Brouillon->value,
        'currency' => 'GNF',
        'rate_method' => 'transfert',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => ProjectStatus::class,
            'rate_method' => RateMethod::class,
        ];
    }

    public function isReadOnly(): bool
    {
        return $this->status->isReadOnly();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsToMany<Sector, $this> */
    public function sectors(): BelongsToMany
    {
        return $this->belongsToMany(Sector::class, 'project_sector');
    }

    /** @return HasMany<ProjectZone, $this> */
    public function zones(): HasMany
    {
        return $this->hasMany(ProjectZone::class);
    }

    /** @return HasMany<BudgetVersion, $this> */
    public function budgetVersions(): HasMany
    {
        return $this->hasMany(BudgetVersion::class);
    }

    /** Version du budget en vigueur (approuvée la plus récente), ou null. */
    public function budgetInForce(): ?BudgetVersion
    {
        return $this->budgetVersions()->where('status', 'en_vigueur')->first();
    }

    /**
     * Dès qu'une version existe, les montants des lignes ne changent plus que
     * par une version approuvée (RM-12).
     */
    public function budgetIsVersioned(): bool
    {
        return $this->budgetVersions()->exists();
    }

    /** @return HasMany<ProjectDonor, $this> */
    public function donors(): HasMany
    {
        return $this->hasMany(ProjectDonor::class);
    }

    /** @return HasMany<LogframeNode, $this> */
    public function logframeNodes(): HasMany
    {
        return $this->hasMany(LogframeNode::class);
    }

    /** @return HasMany<ProjectMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /** @return HasMany<ProjectShare, $this> */
    public function shares(): HasMany
    {
        return $this->hasMany(ProjectShare::class);
    }

    /** @return HasMany<ProjectStatusChange, $this> */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ProjectStatusChange::class);
    }

    /** @return HasMany<FundTransfer, $this> */
    public function fundTransfers(): HasMany
    {
        return $this->hasMany(FundTransfer::class)->orderByDesc('received_on');
    }

    /** La devise ne change plus dès qu'un montant y est exprimé. */
    public function hasFinancialRecords(): bool
    {
        return BudgetLine::query()->where('project_id', $this->id)->exists()
            || Expense::query()->where('project_id', $this->id)->exists()
            || Advance::query()->where('project_id', $this->id)->exists()
            || FundTransfer::query()->where('project_id', $this->id)->exists();
    }
}
