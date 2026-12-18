<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InstitutionalDocumentType;
use App\Support\PrivateMedia;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Document institutionnel (CDC v2.5 §6.1) : statuts, agrément, attestations, avec date
 * d'expiration et rappel avant échéance (`reminder_days_before`).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $title
 * @property InstitutionalDocumentType $type
 * @property Carbon|null $issued_on
 * @property Carbon|null $expires_on
 * @property int $reminder_days_before
 * @property Carbon|null $reminder_sent_at
 */
class InstitutionalDocument extends TenantModel implements HasMedia
{
    use InteractsWithMedia;

    public const STATE_VALID = 'valide';

    public const STATE_EXPIRING = 'bientot';

    public const STATE_EXPIRED = 'expire';

    public const STATE_PERMANENT = 'permanent';

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'reminder_days_before' => 30,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InstitutionalDocumentType::class,
            'issued_on' => 'date',
            'expires_on' => 'date',
            'reminder_days_before' => 'integer',
            'reminder_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Une nouvelle date d'expiration (document renouvelé) réarme le rappel.
        static::saving(function (InstitutionalDocument $document): void {
            if ($document->isDirty(['expires_on', 'reminder_days_before'])) {
                $document->reminder_sent_at = null;
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('fichier')
            ->useDisk(PrivateMedia::DISK)
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png']);
    }

    public function state(?Carbon $today = null): string
    {
        if ($this->expires_on === null) {
            return self::STATE_PERMANENT;
        }

        $today = ($today ?? now())->startOfDay();

        if ($this->expires_on->lt($today)) {
            return self::STATE_EXPIRED;
        }

        if ($this->expires_on->copy()->subDays($this->reminder_days_before)->lte($today)) {
            return self::STATE_EXPIRING;
        }

        return self::STATE_VALID;
    }

    public function stateLabel(?Carbon $today = null): string
    {
        return match ($this->state($today)) {
            self::STATE_EXPIRED => 'Expiré',
            self::STATE_EXPIRING => 'Expire bientôt',
            self::STATE_VALID => 'Valide',
            default => 'Sans échéance',
        };
    }

    public function stateColor(?Carbon $today = null): string
    {
        return match ($this->state($today)) {
            self::STATE_EXPIRED => 'danger',
            self::STATE_EXPIRING => 'warning',
            self::STATE_VALID => 'success',
            default => 'gray',
        };
    }
}
