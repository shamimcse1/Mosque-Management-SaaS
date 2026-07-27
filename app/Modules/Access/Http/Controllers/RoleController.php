<?php

namespace App\Modules\Access\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Lets a Mosque Admin manage their workspace's roles and the permissions each
 * grants. Roles are tenant-scoped via spatie teams (team_id = tenant id), so
 * every mosque edits its own independent set.
 */
class RoleController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function index(): View
    {
        return view('access.roles.index', [
            'roles' => $this->roles()->withCount('permissions', 'users')->get(),
        ]);
    }

    public function create(): View
    {
        return view('access.roles.create', [
            'role'        => new Role(),
            'permissions' => config('rbac.permissions'),
            'granted'     => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web', 'team_id' => $this->context->id()]);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('access.roles.index')->with('status', "Role “{$role->name}” created.");
    }

    public function edit(Role $role): View
    {
        $this->authorizeTenant($role);

        return view('access.roles.edit', [
            'role'        => $role,
            'permissions' => config('rbac.permissions'),
            'granted'     => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeTenant($role);
        $data = $this->validated($request, $role);

        $role->update(['name' => $data['name']]);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('access.roles.index')->with('status', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorizeTenant($role);
        $role->delete();

        return redirect()->route('access.roles.index')->with('status', 'Role deleted.');
    }

    protected function roles()
    {
        return Role::query()->where('team_id', $this->context->id());
    }

    protected function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('roles', 'name')->where('team_id', $this->context->id())->ignore($role?->id),
            ],
            'permissions'   => ['array'],
            'permissions.*' => [Rule::in(config('rbac.permissions'))],
        ]);
    }

    protected function authorizeTenant(Role $role): void
    {
        abort_unless((int) $role->team_id === (int) $this->context->id(), 404);
    }
}
