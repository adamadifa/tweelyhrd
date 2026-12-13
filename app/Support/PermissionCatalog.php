<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;

class PermissionCatalog
{
    /**
     * Daftar grup permission sistem HRD Tweely.
     * Digunakan oleh Seeder, RoleController, dan PermissionController.
     *
     * @return array<string, array{label: string, icon: string, items: array<string, string>}>
     */
    public static function groups(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'icon' => 'layout-grid',
                'items' => [
                    'dashboard.view' => 'Lihat Dashboard Admin',
                ],
            ],
            'master_data' => [
                'label' => 'Data Master',
                'icon' => 'database',
                'items' => [
                    'master.divisi' => 'Kelola Divisi',
                    'master.jabatan' => 'Kelola Jabatan',
                    'master.cabang' => 'Kelola Cabang & Lokasi',
                    'master.kategori_sop' => 'Kelola Kategori SOP',
                    'master.karyawan' => 'Kelola Data Karyawan',
                    'master.host_shift' => 'Kelola Shift & Tarif Host Live',
                    'master.jam_kerja' => 'Kelola Master Jam Kerja & Shift (Manajemen & CC)',
                    'master.platform' => 'Kelola Master Platform Live',
                    'master.kalender' => 'Kelola Kalender & Hari Larangan',
                ],
            ],
            'operasional' => [
                'label' => 'Operasional Harian',
                'icon' => 'activity',
                'items' => [
                    'operasional.presensi' => 'Kelola Presensi Kantor & Konten',
                    'operasional.jadwal_kerja' => 'Kelola Jadwal Kerja Karyawan (Mingguan & Tanggal)',
                    'operasional.host_live' => 'Kelola Jadwal, Sesi & Laporan Host Live',
                    'operasional.koreksi_presensi' => 'Koreksi / Edit Data Presensi (Staff, CC & Host)',
                    'operasional.izin' => 'Kelola & Approve Pengajuan Izin/Sakit/Cuti',
                    'operasional.pinjaman' => 'Kelola Pinjaman & Kasbon',
                    'operasional.poin' => 'Kelola Negative Point & Denda Warehouse',
                ],
            ],
            'payroll_kpi' => [
                'label' => 'Payroll & KPI',
                'icon' => 'banknote',
                'items' => [
                    'payroll.view' => 'Lihat Payroll & Slip Gaji',
                    'payroll.manage' => 'Kelola Master Gaji, Generate & Finalisasi Payroll',
                    'kpi.template' => 'Kelola Template KPI Jabatan',
                    'kpi.penilaian' => 'Kelola Penilaian KPI Bulanan',
                ],
            ],
            'laporan' => [
                'label' => 'Laporan',
                'icon' => 'file-bar-chart',
                'items' => [
                    'laporan.presensi_reguler' => 'Lihat & Cetak Laporan Presensi Staff & Content Creator',
                    'laporan.presensi_host' => 'Lihat & Cetak Laporan Presensi Host Live',
                ],
            ],
            'pengaturan' => [
                'label' => 'Pengaturan Sistem',
                'icon' => 'settings',
                'items' => [
                    'pengaturan.perusahaan' => 'Kelola Pengaturan Perusahaan',
                    'pengaturan.aturan' => 'Kelola Aturan Dinamis (SOP)',
                ],
            ],
            'akses_sistem' => [
                'label' => 'Users, Role & Permission',
                'icon' => 'shield-check',
                'items' => [
                    'users.view' => 'Lihat Daftar Users',
                    'users.manage' => 'Tambah, Edit & Hapus Users',
                    'roles.view' => 'Lihat Daftar Role',
                    'roles.manage' => 'Tambah, Edit, Hapus Role & Set Permission',
                    'permissions.manage' => 'Kelola Master Permission',
                ],
            ],
        ];
    }

    /**
     * Daftar seluruh nama permission flat.
     *
     * @return list<string>
     */
    public static function allNames(): array
    {
        $names = [];
        foreach (self::groups() as $group) {
            foreach (array_keys($group['items']) as $perm) {
                $names[] = $perm;
            }
        }
        return $names;
    }

    /**
     * Pastikan seluruh permission katalog tersedia di database.
     */
    public static function syncDefaults(): void
    {
        foreach (self::allNames() as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }
    }
}
