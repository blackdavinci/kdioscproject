<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Méthode de conversion choisie pour un projet (CDC v2.5 §6.6).
 */
enum RateMethod: string implements HasLabel
{
    case Transfert = 'transfert';
    case Reference = 'reference';
    case Saisi = 'saisi';

    public function label(): string
    {
        return match ($this) {
            self::Transfert => 'Taux du dernier transfert reçu (recommandé)',
            self::Reference => 'Taux mensuel de référence',
            self::Saisi => 'Taux saisi à chaque opération',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
