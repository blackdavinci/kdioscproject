<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Pouvoirs de direction (CDC v2.5 §8.1). Il n'y a pas de rôle « directeur » :
 * l'admin les détient toujours, et peut les accorder à une autre personne
 * (le directeur exécutif d'une ONG structurée, par exemple).
 */
enum DirectionPermission: string implements HasDescription, HasLabel
{
    case ApprouverBudgets = 'approuver_budgets';
    case ValiderAuDelaSeuil = 'valider_au_dela_seuil';

    public function getLabel(): string
    {
        return match ($this) {
            self::ApprouverBudgets => 'Approuver les budgets',
            self::ValiderAuDelaSeuil => 'Valider les dépenses au-delà du seuil',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::ApprouverBudgets => 'Approuve le budget initial d’un projet et ses révisions.',
            self::ValiderAuDelaSeuil => 'Valide les dépenses et les avances dont le montant dépasse le seuil de l’organisation.',
        };
    }
}
