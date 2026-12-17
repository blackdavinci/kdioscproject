<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Convention signée avec un partenaire (CDC v2.5 §6.1) et ses dates clés.
 *
 * @property string $id
 * @property string $partner_id
 * @property string $title
 * @property Carbon|null $signed_on
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 */
class PartnerAgreement extends TenantModel
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'signed_on' => 'date',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function isActive(?Carbon $today = null): bool
    {
        $today = ($today ?? now())->startOfDay();

        return ($this->starts_on === null || $this->starts_on->lte($today))
            && ($this->ends_on === null || $this->ends_on->gte($today));
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}
