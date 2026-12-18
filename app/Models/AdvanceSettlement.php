<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Règlement d'une dépense par imputation sur une avance (RM-11) : aucun
 * nouveau décaissement, seulement une part de l'avance consommée.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $advance_id
 * @property string $expense_id
 * @property int $amount_gnf
 */
class AdvanceSettlement extends Model
{
    use BelongsToOrganization;
    use HasUlids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount_gnf' => 'integer'];
    }

    /** @return BelongsTo<Advance, $this> */
    public function advance(): BelongsTo
    {
        return $this->belongsTo(Advance::class);
    }

    /** @return BelongsTo<Expense, $this> */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }
}
