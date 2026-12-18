<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Étape d'une avance à un agent (CDC v2.5 §6.6).
 */
enum AdvanceStatus: string implements HasColor, HasLabel
{
    case Demandee = 'demandee';
    case Validee = 'validee';
    case Versee = 'versee';
    case Cloturee = 'cloturee';
    case Rejetee = 'rejetee';

    public function label(): string
    {
        return match ($this) {
            self::Demandee => 'À valider',
            self::Validee => 'Validée, à verser',
            self::Versee => 'Versée, à justifier',
            self::Cloturee => 'Clôturée',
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
            self::Validee => 'info',
            self::Versee => 'primary',
            self::Cloturee => 'success',
            self::Rejetee => 'danger',
        };
    }
}
