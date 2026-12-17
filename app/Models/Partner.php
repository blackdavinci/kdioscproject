<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PartnerType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Partenaire de l'organisation (CDC v2.5 §6.1) : bailleur, partenaire technique ou
 * administration, avec ses contacts et ses conventions. Peut pointer vers un bailleur.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property PartnerType $type
 * @property string|null $donor_id
 * @property list<array<string, string|null>>|null $contacts
 */
class Partner extends TenantModel
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'contacts' => 'array',
        ];
    }

    /** @return BelongsTo<Donor, $this> */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    /** @return HasMany<PartnerAgreement, $this> */
    public function agreements(): HasMany
    {
        return $this->hasMany(PartnerAgreement::class);
    }
}
