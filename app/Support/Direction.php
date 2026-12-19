<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\DirectionPermission;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\PermissionRegistrar;

/**
 * Qui détient un pouvoir de direction dans son organisation : l'admin,
 * toujours, et les personnes à qui il l'a accordé.
 */
final class Direction
{
    public static function can(User $user, DirectionPermission $permission): bool
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($user->organization_id);

        return $user->hasRole('admin') || $user->hasDirectPermission($permission->value);
    }

    /**
     * Personnes actives de l'organisation qui détiennent ce pouvoir.
     *
     * @return Collection<int, User>
     */
    public static function holders(string $organizationId, DirectionPermission $permission): Collection
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($organizationId);

        return User::query()
            ->where('organization_id', $organizationId)
            ->get()
            ->filter(fn (User $u): bool => self::can($u, $permission))
            ->values();
    }

    /**
     * Pouvoirs accordés en propre à cette personne (hors rôle admin).
     *
     * @return list<string>
     */
    public static function granted(User $user): array
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($user->organization_id);

        return array_values(array_filter(
            array_map(fn (DirectionPermission $p): ?string => $user->hasDirectPermission($p->value) ? $p->value : null, DirectionPermission::cases()),
        ));
    }

    /** @param  list<string>  $permissions */
    public static function sync(User $user, array $permissions): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($user->organization_id);
        $user->syncPermissions(array_values(array_intersect($permissions, array_column(DirectionPermission::cases(), 'value'))));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
