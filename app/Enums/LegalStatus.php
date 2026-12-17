<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Statut juridique d'une OSC (fiche institutionnelle, CDC v2.5 §6.1).
 */
enum LegalStatus: string implements HasColor, HasLabel
{
    case Association = 'association';
    case OngNationale = 'ong_nationale';
    case OngInternationale = 'ong_internationale';
    case Fondation = 'fondation';
    case Groupement = 'groupement';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::Association => 'Association',
            self::OngNationale => 'ONG nationale',
            self::OngInternationale => 'ONG internationale',
            self::Fondation => 'Fondation',
            self::Groupement => 'Groupement ou coopérative',
            self::Autre => 'Autre',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Association => 'gray',
            self::OngNationale => 'gray',
            self::OngInternationale => 'gray',
            self::Fondation => 'gray',
            self::Groupement => 'gray',
            self::Autre => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            static fn (array $carry, self $case): array => $carry + [$case->value => $case->label()],
            [],
        );
    }
}
