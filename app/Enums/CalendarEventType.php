<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Type d'événement du calendrier institutionnel (CDC v2.5 §6.1).
 */
enum CalendarEventType: string implements HasColor, HasLabel
{
    case AssembleeGenerale = 'assemblee_generale';
    case Conseil = 'conseil';
    case Echeance = 'echeance';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::AssembleeGenerale => 'Assemblée générale',
            self::Conseil => 'Conseil d’administration',
            self::Echeance => 'Échéance',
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
            self::AssembleeGenerale => 'primary',
            self::Conseil => 'info',
            self::Echeance => 'warning',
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
