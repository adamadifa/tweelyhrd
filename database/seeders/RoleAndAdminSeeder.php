<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        PermissionCatalog::syncDefaults();
        $allPermissions = PermissionCatalog::allNames();

        $roles = [
            'Super Admin',
            'Owner',
            'CEO',
            'HRD',
            'Leader',
            'Karyawan',
            'Host Live',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // Super Admin: bypass seluruh permission via Gate::before, tetap disync agar konsisten di matriks UI
        Role::findByName('Super Admin', 'web')->syncPermissions($allPermissions);
        Role::findByName('Owner', 'web')->syncPermissions($allPermissions);
        Role::findByName('CEO', 'web')->syncPermissions($allPermissions);

        Role::findByName('HRD', 'web')->syncPermissions(array_values(array_diff($allPermissions, [
            'roles.manage',
            'permissions.manage',
        ])));

        Role::findByName('Leader', 'web')->syncPermissions([
            'dashboard.view',
            'operasional.presensi',
            'operasional.jadwal_kerja',
            'operasional.host_live',
            'operasional.izin',
            'operasional.poin',
            'kpi.penilaian',
            'laporan.presensi_reguler',
            'laporan.presensi_host',
        ]);

        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@tweely.id'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password123'),
            ]
        );
        $superAdmin->syncRoles(['Super Admin']);

        $admin = User::firstOrCreate(
            ['email' => 'hrd@tweely.id'],
            [
                'name' => 'Salma Fakhiroh (HRD)',
                'password' => Hash::make('password123'),
            ]
        );
        $admin->syncRoles(['HRD']);

        $owner = User::firstOrCreate(
            ['email' => 'owner@tweely.id'],
            [
                'name' => 'Rifka Fitriani Tanzil (Owner)',
                'password' => Hash::make('password123'),
            ]
        );
        $owner->syncRoles(['Owner']);
    }
}
