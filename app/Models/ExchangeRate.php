<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Taux mensuel de référence de l'organisation : 1 base = rate quote.
 *
 * @property string $id
 * @property string $organization_id
 * @property Carbon $month
 * @property string $base_currency
 * @property string $quote_currency
 * @property string $rate
 * @property string|null $source
 */
class ExchangeRate extends Model
{
    use BelongsToOrganization;
    use HasUlids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['month' => 'date'];
    }
}
