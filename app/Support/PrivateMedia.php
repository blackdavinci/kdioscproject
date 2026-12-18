<?php

declare(strict_types=1);

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Pièces jointes rangées hors du dossier public : on ne les ouvre que par un lien signé
 * qui expire, jamais par une adresse fixe qu'on pourrait partager ou deviner.
 */
final class PrivateMedia
{
    /** Disque privé (storage/app/private), servi uniquement par lien signé. */
    public const DISK = 'local';

    public const LINK_MINUTES = 30;

    public static function url(?Media $media): ?string
    {
        return $media?->getTemporaryUrl(now()->addMinutes(self::LINK_MINUTES));
    }
}
