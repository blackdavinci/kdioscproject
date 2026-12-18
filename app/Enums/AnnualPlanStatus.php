<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * État du plan de travail annuel : la direction le valide (CDC v2.5 §8.2).
 */
enum AnnualPlanStatus: string implements HasColor, HasLabel
{
    case Brouillon = 'brouillon';
    case Valide = 'valide';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'En préparation',
            self::Valide => 'Validé',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Brouillon => 'warning',
            self::Valide => 'success',
        };
    }
}
