<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Montant d'une ligne dans une version du budget. Sans budget_line_id, c'est
 * une ligne nouvelle, créée quand la version est approuvée.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $budget_version_id
 * @property string|null $budget_line_id
 * @property string|null $budget_category_id
 * @property string|null $donor_id
 * @property string $label
 * @property int $amount
 * @property int|null $previous_amount
 * @property-read BudgetVersion|null $version
 * @property-read BudgetLine|null $budgetLine
 */
class BudgetVersionLine extends Model
{
    use BelongsToOrganization;
    use HasUlids;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'previous_amount' => 'integer',
        ];
    }

    /** Écart avec le montant en vigueur à la préparation ; null pour une ligne nouvelle. */
    public function gap(): ?int
    {
        return $this->previous_amount === null ? null : $this->amount - $this->previous_amount;
    }

    /** @return BelongsTo<BudgetVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(BudgetVersion::class, 'budget_version_id');
    }

    /** @return BelongsTo<BudgetLine, $this> */
    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(BudgetLine::class);
    }

    /** @return BelongsTo<BudgetCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class, 'budget_category_id');
    }

    /** @return BelongsTo<Donor, $this> */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }
}
