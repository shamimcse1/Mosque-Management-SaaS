<?php

namespace App\Modules\Access\Services;

use App\Modules\Tenancy\Models\Tenant;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the default role templates (config/rbac.php) into a tenant.
 *
 * Called on tenant creation. Permissions are global (team-agnostic); roles are
 * created per-tenant via spatie's team scoping so each mosque owns an editable
 * copy it can later extend or rename.
 */
class RoleProvisioner
{
    public function provision(Tenant $tenant): void
    {
        $registrar = app(PermissionRegistrar::class);
        $originalTeamId = $registrar->getPermissionsTeamId();

        // Ensure the global permission catalogue exists (created once, shared).
        foreach (config('rbac.permissions', []) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Create roles within this tenant's team scope.
        $registrar->setPermissionsTeamId($tenant->getKey());

        foreach (config('rbac.roles', []) as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');

            $grants = in_array('*', $permissions, true)
                ? config('rbac.permissions', [])
                : $permissions;

            $role->syncPermissions($grants);
        }

        $registrar->setPermissionsTeamId($originalTeamId);
    }
}
