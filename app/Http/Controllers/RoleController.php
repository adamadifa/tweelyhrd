<?php

namespace App\Http\Controllers;

use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $roles = Role::with('permissions')
            ->withCount(['users', 'permissions'])
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderByRaw("CASE WHEN name = 'Super Admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $totalPermissions = Permission::count();

        return view('pengaturan.roles.index', [
            'roles' => $roles,
            'q' => $q,
            'totalPermissions' => $totalPermissions,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:roles,name'],
        ]);

        Role::create([
            'name' => trim($validated['name']),
            'guard_name' => 'web',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', "Role {$validated['name']} berhasil dibuat.");
    }

    public function update(Request $request, Role $role)
    {
        if ($role->name === 'Super Admin') {
            return back()->with('error', 'Role Super Admin adalah role inti sistem dan tidak dapat diubah namanya.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role->id)],
        ]);

        $role->update(['name' => trim($validated['name'])]);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', "Role {$role->name} berhasil diperbarui.");
    }

    public function editPermissions(Role $role)
    {
        $groups = PermissionCatalog::groups();
        $catalogNames = PermissionCatalog::allNames();

        $dbPermissions = Permission::orderBy('name')->get()->keyBy('name');
        $customPermissions = $dbPermissions->except($catalogNames);

        if ($customPermissions->isNotEmpty()) {
            $groups['custom'] = [
                'label' => 'Permission Tambahan (Custom)',
                'icon' => 'key-round',
                'items' => $customPermissions->mapWithKeys(fn ($p) => [$p->name => $p->name])->all(),
            ];
        }

        $assigned = $role->permissions->pluck('name')->all();

        return view('pengaturan.roles.permissions', [
            'role' => $role,
            'groups' => $groups,
            'assigned' => $assigned,
            'dbPermissions' => $dbPermissions,
        ]);
    }

    public function syncPermissions(Request $request, Role $role)
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],
        ]);

        $perms = $validated['permissions'] ?? [];
        $role->syncPermissions($perms);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('roles.permissions', $role)
            ->with('success', "Permission untuk role {$role->name} berhasil disimpan (" . count($perms) . " izin aktif).");
    }

    public function destroy(Role $role)
    {
        if ($role->name === 'Super Admin') {
            return back()->with('error', 'Role Super Admin tidak dapat dihapus.');
        }

        if ($role->users()->count() > 0) {
            return back()->with('error', "Role {$role->name} masih digunakan oleh {$role->users()->count()} user.");
        }

        $name = $role->name;
        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', "Role {$name} berhasil dihapus.");
    }
}
