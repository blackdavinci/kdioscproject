<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Étape d'une dépense dans le circuit MVP 1 (CDC v2.5 §6.6).
 */
enum ExpenseStatus: string implements HasColor, HasLabel
{
    case Demandee = 'demandee';
    case Validee = 'validee';
    case Rejetee = 'rejetee';

    public function label(): string
    {
        return match ($this) {
            self::Demandee => 'À valider',
            self::Validee => 'Validée',
            self::Rejetee => 'Refusée',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Demandee => 'warning',
            self::Validee => 'success',
            self::Rejetee => 'danger',
        };
    }
}
