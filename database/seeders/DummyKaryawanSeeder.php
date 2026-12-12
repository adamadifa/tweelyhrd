<?php

namespace Database\Seeders;

use App\Models\Divisi;
use App\Models\GajiKaryawan;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyKaryawanSeeder extends Seeder
{
    public function run(): void
    {
        $divisi = Divisi::first();
        if (!$divisi) {
            return;
        }

        $samples = [
            [
                'email' => 'staff@tweely.id',
                'nama' => 'Siti Aisyah (Staff)',
                'nik' => 'TWL-STF-01',
                'jabatan_kode' => 'FINANCE',
                'kategori' => 'staff_kantor',
                'role' => 'Karyawan',
                'gaji_pokok' => 2800000,
                'tunjangan' => 400000,
            ],
            [
                'email' => 'cc@tweely.id',
                'nama' => 'Raka Pratama (CC)',
                'nik' => 'TWL-CC-01',
                'jabatan_kode' => 'CNT-CRT',
                'kategori' => 'content_creator',
                'role' => 'Karyawan',
                'gaji_pokok' => 2600000,
                'tunjangan' => 300000,
            ],
            [
                'email' => 'host@tweely.id',
                'nama' => 'Nadia Putri (Host Live)',
                'nik' => 'TWL-HST-01',
                'jabatan_kode' => 'HST-LIV',
                'kategori' => 'host_live',
                'role' => 'Host Live',
                'gaji_pokok' => 0,
                'tunjangan' => 0,
            ],
            [
                'email' => 'warehouse@tweely.id',
                'nama' => 'Budi Santoso (Warehouse)',
                'nik' => 'TWL-WHS-01',
                'jabatan_kode' => 'ADM-GDG',
                'kategori' => 'staff_kantor',
                'role' => 'Karyawan',
                'gaji_pokok' => 2500000,
                'tunjangan' => 250000,
            ],
        ];

        foreach ($samples as $s) {
            $user = User::firstOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['nama'],
                    'password' => Hash::make('password123'),
                ]
            );
            $user->syncRoles([$s['role']]);

            $jabatan = Jabatan::where('kode_jabatan', $s['jabatan_kode'])->first();

            $kar = Karyawan::firstOrCreate(
                ['nik' => $s['nik']],
                [
                    'user_id' => $user->id,
                    'divisi_id' => $divisi->id,
                    'jabatan_id' => $jabatan?->id,
                    'nama_lengkap' => $s['nama'],
                    'kategori_kerja' => $s['kategori'],
                    'tanggal_masuk' => '2026-01-01',
                    'is_aktif' => true,
                ]
            );
            if (!$kar->user_id) {
                $kar->update(['user_id' => $user->id]);
            }

            if ($s['gaji_pokok'] > 0) {
                GajiKaryawan::firstOrCreate(
                    ['karyawan_id' => $kar->id],
                    [
                        'gaji_pokok' => $s['gaji_pokok'],
                        'tunjangan_jabatan' => $s['tunjangan'],
                        'tunjangan_lain' => 0,
                        'pembagi_harian' => 26,
                        'is_aktif' => true,
                    ]
                );
            }
        }
    }
}
