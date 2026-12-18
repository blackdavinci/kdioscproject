<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Fonds reçus du bailleur pour un projet. Le rapport entre le montant en
 * devise du projet et le montant crédité en devise locale donne le « taux du
 * transfert reçu » (méthode par défaut, CDC v2.5 §6.6).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $project_id
 * @property string|null $donor_id
 * @property Carbon $received_on
 * @property int $amount
 * @property string $local_currency
 * @property int $local_amount
 * @property string|null $reference
 */
class FundTransfer extends TenantModel
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'amount' => 'integer',
            'local_amount' => 'integer',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<Donor, $this> */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    /** Unités de devise du projet pour 1 unité de devise locale. */
    public function rate(string $projectCurrency): ?float
    {
        $local = Money::toMajor($this->local_amount, $this->local_currency);

        return $local > 0 ? Money::toMajor($this->amount, $projectCurrency) / $local : null;
    }
}
