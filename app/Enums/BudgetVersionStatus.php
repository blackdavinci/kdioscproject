<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BudgetVersionStatus: string implements HasColor, HasLabel
{
    case Brouillon = 'brouillon';
    case Soumise = 'soumise';
    case EnVigueur = 'en_vigueur';
    case Remplacee = 'remplacee';

    public function getLabel(): string
    {
        return match ($this) {
            self::Brouillon => 'En préparation',
            self::Soumise => 'À approuver',
            self::EnVigueur => 'En vigueur',
            self::Remplacee => 'Remplacée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Brouillon => 'gray',
            self::Soumise => 'warning',
            self::EnVigueur => 'success',
            self::Remplacee => 'info',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Brouillon, self::Soumise], true);
    }
}
