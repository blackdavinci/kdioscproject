<?php

declare(strict_types=1);

use App\Enums\DirectionPermission;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pouvoirs de direction, accordés personne par personne dans chaque
 * organisation (model_has_permissions porte organization_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DirectionPermission::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', array_column(DirectionPermission::cases(), 'value'))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
