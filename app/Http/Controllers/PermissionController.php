<?php

namespace App\Http\Controllers;

use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $permissions = Permission::withCount('roles')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('name')
            ->get();

        $catalogLabels = [];
        foreach (PermissionCatalog::groups() as $group) {
            foreach ($group['items'] as $key => $label) {
                $catalogLabels[$key] = [
                    'group' => $group['label'],
                    'label' => $label,
                ];
            }
        }

        return view('pengaturan.permissions.index', [
            'permissions' => $permissions,
            'catalogLabels' => $catalogLabels,
            'q' => $q,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:permissions,name'],
        ]);

        Permission::create([
            'name' => trim($validated['name']),
            'guard_name' => 'web',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('permissions.index')->with('success', "Permission {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, Permission $permission)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('permissions', 'name')->ignore($permission->id)],
        ]);

        $permission->update(['name' => trim($validated['name'])]);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('permissions.index')->with('success', "Permission {$permission->name} berhasil diperbarui.");
    }

    public function syncCatalog()
    {
        PermissionCatalog::syncDefaults();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('permissions.index')->with('success', 'Master permission standar sistem berhasil disinkronkan.');
    }

    public function destroy(Permission $permission)
    {
        $name = $permission->name;
        $permission->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('permissions.index')->with('success', "Permission {$name} berhasil dihapus.");
    }
}
