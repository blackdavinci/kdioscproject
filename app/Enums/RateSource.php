<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Provenance d'un taux de change figé sur une opération (RM-09).
 */
enum RateSource: string implements HasLabel
{
    case Identique = 'identique';
    case Transfert = 'transfert';
    case Reference = 'reference';
    case Saisi = 'saisi';

    public function label(): string
    {
        return match ($this) {
            self::Identique => 'Même devise que le projet',
            self::Transfert => 'Taux du transfert reçu',
            self::Reference => 'Taux mensuel de référence',
            self::Saisi => 'Taux saisi',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
