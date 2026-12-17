<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleManagementController extends Controller
{
    public function index(): View
    {
        $roles = Role::with('permissions')->withCount('users')->orderBy('name')->get();
        $roleDescriptions = config('yasratex_permissions.roles', []);
        $permDescriptions = config('yasratex_permissions.permissions', []);

        return view('roles.index', compact('roles', 'roleDescriptions', 'permDescriptions'));
    }

    public function create(): View
    {
        $permissions = Permission::orderBy('name')->get();
        $permDescriptions = config('yasratex_permissions.permissions', []);

        return view('roles.create', compact('permissions', 'permDescriptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.required' => 'Le nom du rôle est requis.',
            'name.unique' => 'Ce rôle existe déjà.',
        ]);

        $role = Role::create(['name' => trim($validated['name'])]);
        $role->syncPermissions($validated['permissions'] ?? []);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('roles.index')
            ->with('success', "Rôle « {$role->name} » créé avec ses permissions.");
    }

    public function edit(Role $role): View
    {
        $permissions = Permission::orderBy('name')->get();
        $rolePermissions = $role->permissions->pluck('name')->all();
        $roleDescriptions = config('yasratex_permissions.roles', []);
        $permDescriptions = config('yasratex_permissions.permissions', []);

        return view('roles.edit', compact('role', 'permissions', 'rolePermissions', 'roleDescriptions', 'permDescriptions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $perms = $validated['permissions'] ?? [];

        if ($role->name === 'Admin' && ! in_array('manage users', $perms, true)) {
            $perms[] = 'manage users';
        }

        $role->syncPermissions($perms);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('roles.index')
            ->with('success', "Permissions du rôle « {$role->name} » mises à jour.");
    }
}
