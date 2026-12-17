<?php

declare(strict_types=1);

namespace App\Filament\App\Support;

use App\Models\User;
use Filament\Facades\Filament;

/**
 * Droits du module « Mon organisation » (CDC v2.5 §6.1) : tous les membres consultent
 * partenaires, calendrier et documents ; seul l'admin les crée, modifie ou supprime.
 */
final class OrganizationAccess
{
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->hasRole('bailleur');
    }

    public static function canManage(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('admin');
    }
}
