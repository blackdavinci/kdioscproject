<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Type de partenaire de l'organisation (CDC v2.5 §6.1).
 */
enum PartnerType: string implements HasColor, HasLabel
{
    case Bailleur = 'bailleur';
    case Technique = 'technique';
    case Administration = 'administration';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::Bailleur => 'Bailleur',
            self::Technique => 'Partenaire technique',
            self::Administration => 'Administration',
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
            self::Bailleur => 'success',
            self::Technique => 'info',
            self::Administration => 'warning',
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
