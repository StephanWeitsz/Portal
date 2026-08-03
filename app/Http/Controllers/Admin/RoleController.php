<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount('users')->with('permissions')->orderBy('name')->get(),
        ]);
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.form', [
            'role' => $role->load('permissions'),
            'permissions' => Permission::orderBy('name')->get()->groupBy(fn ($permission) => str($permission->name)->before('.')->toString()),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->name === 'super-admin', 403, 'The super-admin role is managed by configuration.');
        $data = $request->validate(['permissions' => ['array'], 'permissions.*' => ['exists:permissions,name']]);
        $previousPermissions = $role->permissions()->pluck('name')->sort()->values()->all();
        $assignedPermissions = collect($data['permissions'] ?? [])->sort()->values()->all();

        $role->syncPermissions($assignedPermissions);

        activity('roles')
            ->causedBy(auth()->user())
            ->performedOn($role)
            ->withProperties([
                'before' => $previousPermissions,
                'after' => $assignedPermissions,
            ])
            ->log('role permissions updated');

        return redirect()->route('admin.roles.index')->with('status', 'Role permissions updated.');
    }
}
