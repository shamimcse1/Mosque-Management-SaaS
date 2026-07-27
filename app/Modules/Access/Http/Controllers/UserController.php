<?php

namespace App\Modules\Access\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Manage the login users (staff/admins) of a mosque workspace and the role each
 * holds. Members are a separate model — this is only for people who sign in.
 */
class UserController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function index(): View
    {
        return view('access.users.index', [
            'users' => $this->tenantUsers()->with('roles')->latest()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('access.users.create', ['user' => new User(), 'roles' => $this->roleNames(), 'current' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role'     => ['required', Rule::in($this->roleNames())],
        ]);

        $user = User::create([
            'tenant_id' => $this->context->id(),
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
        ]);
        $user->syncRoles([$data['role']]);

        return redirect()->route('access.users.index')->with('status', "User “{$user->name}” added.");
    }

    public function edit(User $user): View
    {
        $this->authorizeTenant($user);

        return view('access.users.edit', [
            'user'    => $user,
            'roles'   => $this->roleNames(),
            'current' => $user->getRoleNames()->first(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTenant($user);

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role'  => ['required', Rule::in($this->roleNames())],
        ]);

        $user->update(['name' => $data['name'], 'email' => $data['email']]);
        $user->syncRoles([$data['role']]);

        return redirect()->route('access.users.index')->with('status', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTenant($user);
        abort_if($user->id === $request->user()->id, 403, 'You cannot remove yourself.');

        $user->delete();

        return redirect()->route('access.users.index')->with('status', 'User removed.');
    }

    protected function tenantUsers()
    {
        return User::where('tenant_id', $this->context->id())->where('is_platform_admin', false);
    }

    protected function roleNames(): array
    {
        return Role::where('team_id', $this->context->id())->orderBy('name')->pluck('name')->all();
    }

    protected function authorizeTenant(User $user): void
    {
        abort_unless((int) $user->tenant_id === (int) $this->context->id(), 404);
    }
}
