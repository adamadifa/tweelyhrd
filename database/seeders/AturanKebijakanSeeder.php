<?php

namespace Database\Seeders;

use App\Models\AturanKebijakan;
use Illuminate\Database\Seeder;

class AturanKebijakanSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Grup Absensi
            [
                'key' => 'absen_4x_aktif',
                'grup' => 'absensi',
                'label' => 'Wajib Absen 4x Sehari (Staff Kantor)',
                'tipe' => 'boolean',
                'nilai' => '1',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Masuk pagi, keluar istirahat (12.00), kembali istirahat (13.00), dan pulang (17.00).',
            ],
            [
                'key' => 'poin_pulang_cepat_tanpa_izin',
                'grup' => 'absensi',
                'label' => 'Poin Pulang Cepat Tanpa Format Izin',
                'tipe' => 'integer',
                'nilai' => '1',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Sanksi poin jika pulang sebelum 17.00 tanpa mengisi format ketidakhadiran sebelum jam kerja berikutnya.',
            ],
            [
                'key' => 'hari_libur_mingguan',
                'grup' => 'absensi',
                'label' => 'Hari Libur Mingguan Default',
                'tipe' => 'select',
                'nilai' => '7',
                'opsi' => ['1' => 'Senin', '2' => 'Selasa', '3' => 'Rabu', '4' => 'Kamis', '5' => 'Jumat', '6' => 'Sabtu', '7' => 'Minggu'],
                'is_aktif' => true,
                'keterangan' => 'Hari libur rutin mingguan untuk perhitungan hari kerja riil bulanan.',
            ],

            // Grup Content Creator
            [
                'key' => 'cc_kena_poin_telat',
                'grup' => 'content_creator',
                'label' => 'Content Creator Kena Poin Telat',
                'tipe' => 'boolean',
                'nilai' => '0',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Default nonaktif (0): Content Creator tidak dikenakan poin akumulasi keterlambatan.',
            ],
            [
                'key' => 'cc_target_hari_minggu',
                'grup' => 'content_creator',
                'label' => 'Target Minimal Hari Kerja CC / Minggu',
                'tipe' => 'integer',
                'nilai' => '4',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Minimal hari hadir Senin–Minggu; kurang dari target kena potong upah, lebih dari target mendapat fee tambahan.',
            ],

            // Grup Host Live
            [
                'key' => 'host_kena_poin_telat',
                'grup' => 'host_live',
                'label' => 'Host Live Kena Poin Keterlambatan',
                'tipe' => 'boolean',
                'nilai' => '1',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Menghitung poin keterlambatan Host Live dari menit_telat sesi shift.',
            ],
            [
                'key' => 'host_prorata_non_sakit_aktif',
                'grup' => 'host_live',
                'label' => 'Prorata Per Menit Untuk Pulang Cepat Non-Sakit',
                'tipe' => 'boolean',
                'nilai' => '1',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Rumus upah (tarif_shift / 180) x durasi_menit_aktual berlaku untuk sakit maupun non-sakit.',
            ],
            [
                'key' => 'host_cohost_bagi_dua',
                'grup' => 'host_live',
                'label' => 'Bagi 2 Qty Penjualan Saat Co-Host',
                'tipe' => 'boolean',
                'nilai' => '0',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Default nonaktif (0): qty penjualan co-host tidak dibagi dua.',
            ],
            [
                'key' => 'host_target_tap_layar',
                'grup' => 'host_live',
                'label' => 'Target Tap Layar / Likes Per Shift',
                'tipe' => 'integer',
                'nilai' => '25000',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Target minimal tap layar per shift Host Live.',
            ],

            // Grup Izin & Cuti
            [
                'key' => 'izin_sakit_surat_bebas_potong',
                'grup' => 'izin_cuti',
                'label' => 'Maks. Sakit Surat Dokter Bebas Potong (Hari/Bln)',
                'tipe' => 'integer',
                'nilai' => '2',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Batas maksimal hari sakit dengan surat dokter per bulan tanpa potong gaji.',
            ],
            [
                'key' => 'izin_batas_pengajuan_hari',
                'grup' => 'izin_cuti',
                'label' => 'Batas Pengajuan Izin Reguler (H-N)',
                'tipe' => 'integer',
                'nilai' => '1',
                'opsi' => null,
                'is_aktif' => true,
                'keterangan' => 'Minimal pengajuan izin reguler (default H-1 sebelum tanggal izin).',
            ],

            // Grup Payroll & KPI
            [
                'key' => 'payroll_mode_pembagi',
                'grup' => 'payroll_kpi',
                'label' => 'Mode Pembagi Upah Harian',
                'tipe' => 'select',
                'nilai' => 'dinamis_tanpa_minggu',
                'opsi' => [
                    'dinamis_tanpa_minggu' => 'Dinamis (Total Hari Bulan - Hari Minggu)',
                    'tetap_26' => 'Tetap 26 Hari Kerja',
                ],
                'is_aktif' => true,
                'keterangan' => 'Pembagi potongan harian (misal Nov = 25, Des = 27 pada mode dinamis).',
            ],
            [
                'key' => 'payroll_basis_potongan',
                'grup' => 'payroll_kpi',
                'label' => 'Basis Perhitungan Potongan Harian',
                'tipe' => 'select',
                'nilai' => 'total_penghasilan',
                'opsi' => [
                    'total_penghasilan' => 'Total Penghasilan (Gaji Pokok + Tunjangan + Bonus)',
                    'gaji_pokok' => 'Gaji Pokok Saja',
                ],
                'is_aktif' => true,
                'keterangan' => 'Basis pembilang potongan ketidakhadiran harian.',
            ],
            [
                'key' => 'kpi_mode_target_maksimal',
                'grup' => 'payroll_kpi',
                'label' => 'Rumus Skor Metrik Negatif (Target Maksimal)',
                'tipe' => 'select',
                'nilai' => 'proporsional_selisih',
                'opsi' => [
                    'proporsional_selisih' => 'max(0, ((target - realisasi) / target) x 100)',
                    'biner_100_0' => '100 jika <= target, 0 jika > target',
                ],
                'is_aktif' => true,
                'keterangan' => 'Mode perhitungan skor KPI untuk keterlambatan, defect, dan jadwal kosong.',
            ],
        ];

        foreach ($items as $item) {
            AturanKebijakan::firstOrCreate(['key' => $item['key']], $item);
        }
    }
}
