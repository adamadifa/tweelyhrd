<?php

namespace Database\Seeders;

use App\Models\Divisi;
use App\Models\HariLaranganIzin;
use App\Models\HostShift;
use App\Models\Jabatan;
use App\Models\JamKerja;
use App\Models\PengaturanPerusahaan;
use Illuminate\Database\Seeder;

class SopMasterSeeder extends Seeder
{
    public function run(): void
    {
        PengaturanPerusahaan::firstOrCreate(
            ['id' => 1],
            [
                'nama_aplikasi' => 'Tweely HRD',
                'nama_perusahaan' => 'CV Tweely Jaya Group',
                'alamat' => 'Jl. Salamnunggal No. 3a, Parakannyasag, Kec. Indihiang, Kota Tasikmalaya, Jawa Barat 46151',
                'theme_color_1' => '#C2185B',
                'theme_color_2' => '#880E4F',
                'nilai_per_poin' => 5000,
                'batas_telat_kpi_menit' => 125,
                'nama_owner' => 'Rifka Fitriani Tanzil, S.E',
                'nama_ceo' => 'Dian Iskandar, S.Pi',
                'nama_hrd' => 'Salma Fakhiroh, S.Pd',
            ]
        );

        $divisiMap = [];
        $divisiList = [
            ['kode' => 'SUP', 'nama' => 'Support'],
            ['kode' => 'DMS', 'nama' => 'Digital Sales & Marketing'],
            ['kode' => 'PRD', 'nama' => 'Production'],
            ['kode' => 'WHS', 'nama' => 'Warehouse', 'wh' => true],
            ['kode' => 'STR', 'nama' => 'Offline Store'],
            ['kode' => 'GEN', 'nama' => 'General & Cleaning'],
        ];
        foreach ($divisiList as $d) {
            $div = Divisi::firstOrCreate(
                ['kode_divisi' => $d['kode']],
                ['nama_divisi' => $d['nama'], 'is_warehouse' => $d['wh'] ?? false]
            );
            $divisiMap[$d['kode']] = $div->id;
        }

        // 20 Jabatan sesuai dokumen SOP TWEELYFORBAG
        $jabatanList = [
            ['kode' => 'AFF-SHP', 'nama' => 'Affiliate Spesialis Shopee', 'div' => 'DMS', 'kat' => 'staff_kantor'],
            ['kode' => 'KOL-AFF', 'nama' => 'KOL & Affiliate Spesialis', 'div' => 'DMS', 'kat' => 'staff_kantor'],
            ['kode' => 'ADM-GDG', 'nama' => 'Admin Gudang', 'div' => 'WHS', 'kat' => 'staff_kantor'],
            ['kode' => 'SPV-WHS', 'nama' => 'SPV Warehouse', 'div' => 'WHS', 'kat' => 'staff_kantor'],
            ['kode' => 'HOP-PRD', 'nama' => 'Head of Operational & Admin Produksi', 'div' => 'PRD', 'kat' => 'staff_kantor'],
            ['kode' => 'CLN-SVC', 'nama' => 'Cleaning Service', 'div' => 'GEN', 'kat' => 'staff_kantor'],
            ['kode' => 'FINANCE', 'nama' => 'Finance', 'div' => 'SUP', 'kat' => 'staff_kantor'],
            ['kode' => 'DES-GRF', 'nama' => 'Desain Grafis', 'div' => 'DMS', 'kat' => 'staff_kantor'],
            ['kode' => 'CNT-CRT', 'nama' => 'Content Creator', 'div' => 'DMS', 'kat' => 'content_creator'],
            ['kode' => 'SOC-MED', 'nama' => 'Social Media Spesialis', 'div' => 'DMS', 'kat' => 'staff_kantor'],
            ['kode' => 'AST-SPV', 'nama' => 'Asistent Supervisor', 'div' => 'WHS', 'kat' => 'staff_kantor'],
            ['kode' => 'CHECKER', 'nama' => 'Checker', 'div' => 'WHS', 'kat' => 'staff_kantor'],
            ['kode' => 'QC-STF',  'nama' => 'QC', 'div' => 'WHS', 'kat' => 'staff_kantor'],
            ['kode' => 'HLP-BHN', 'nama' => 'Helper Bahan', 'div' => 'PRD', 'kat' => 'staff_kantor'],
            ['kode' => 'HLP-PCK', 'nama' => 'Helper Packing', 'div' => 'WHS', 'kat' => 'staff_kantor'],
            ['kode' => 'CS-MP',   'nama' => 'Customer Service Marketplace', 'div' => 'DMS', 'kat' => 'staff_kantor'],
            ['kode' => 'CS-REG',  'nama' => 'Customer Service Reguler, TikTok, & Kepala Offline Store', 'div' => 'STR', 'kat' => 'staff_kantor'],
            ['kode' => 'SHP-KPR', 'nama' => 'Shopkeeper', 'div' => 'STR', 'kat' => 'staff_kantor'],
            ['kode' => 'HST-LIV', 'nama' => 'Host Live', 'div' => 'DMS', 'kat' => 'host_live'],
            ['kode' => 'HRD-STF', 'nama' => 'HRD', 'div' => 'SUP', 'kat' => 'staff_kantor'],
        ];
        foreach ($jabatanList as $j) {
            Jabatan::firstOrCreate(
                ['kode_jabatan' => $j['kode']],
                [
                    'nama_jabatan' => $j['nama'],
                    'kategori_default' => $j['kat'],
                ]
            );
        }

        // 6 Shift Host Live sesuai SOP
        $shifts = [
            ['ke' => 1, 'nama' => 'Shift 1 (Pagi)', 'mulai' => '05:00:00', 'selesai' => '08:00:00', 'upah' => 50000, 'lintas' => false, 'petugas' => 'A'],
            ['ke' => 2, 'nama' => 'Shift 2 (Pagi-Siang)', 'mulai' => '09:30:00', 'selesai' => '12:30:00', 'upah' => 40000, 'lintas' => false, 'petugas' => 'B'],
            ['ke' => 3, 'nama' => 'Shift 3 (Siang)', 'mulai' => '12:30:00', 'selesai' => '15:30:00', 'upah' => 40000, 'lintas' => false, 'petugas' => 'C'],
            ['ke' => 4, 'nama' => 'Shift 4 (Sore)', 'mulai' => '15:30:00', 'selesai' => '18:30:00', 'upah' => 40000, 'lintas' => false, 'petugas' => 'B'],
            ['ke' => 5, 'nama' => 'Shift 5 (Malam)', 'mulai' => '18:30:00', 'selesai' => '21:30:00', 'upah' => 40000, 'lintas' => false, 'petugas' => 'C'],
            ['ke' => 6, 'nama' => 'Shift 6 (Midnight)', 'mulai' => '21:30:00', 'selesai' => '00:30:00', 'upah' => 60000, 'lintas' => true, 'petugas' => 'D'],
        ];
        foreach ($shifts as $s) {
            HostShift::firstOrCreate(
                ['shift_ke' => $s['ke']],
                [
                    'nama_shift' => $s['nama'],
                    'jam_mulai' => $s['mulai'],
                    'jam_selesai' => $s['selesai'],
                    'durasi_jam' => 3,
                    'upah_default' => $s['upah'],
                    'lintas_hari' => $s['lintas'],
                    'kode_petugas_default' => $s['petugas'],
                ]
            );
        }

        // Hari Larangan Izin sesuai SOP
        $larangan = [
            ['nama' => 'Event Tanggal Kembar', 'tipe' => 'tanggal_kembar', 'hari' => null, 'berlaku' => 'Semua Staff Kantor', 'kecuali' => 'Content Creator, Shopkeeper, Host Live'],
            ['nama' => 'Hari Senin', 'tipe' => 'hari_mingguan', 'hari' => 1, 'berlaku' => 'Semua Staff Kantor', 'kecuali' => 'Divisi Produksi, Content Creator, Shopkeeper, Host Live'],
            ['nama' => 'Hari Kamis', 'tipe' => 'hari_mingguan', 'hari' => 4, 'berlaku' => 'Cleaning Service', 'kecuali' => null],
            ['nama' => 'Hari Sabtu', 'tipe' => 'hari_mingguan', 'hari' => 6, 'berlaku' => 'Divisi Produksi', 'kecuali' => null],
            ['nama' => 'Hari Minggu', 'tipe' => 'hari_mingguan', 'hari' => 7, 'berlaku' => 'Shopkeeper', 'kecuali' => null],
        ];
        foreach ($larangan as $l) {
            HariLaranganIzin::firstOrCreate(
                ['nama_aturan' => $l['nama']],
                [
                    'tipe_aturan' => $l['tipe'],
                    'hari_ke' => $l['hari'],
                    'berlaku_untuk' => $l['berlaku'],
                    'dikecualikan' => $l['kecuali'],
                ]
            );
        }

        // Master Jam Kerja (Shift) Default untuk Manajemen / Staff & CC
        $jamKerjaPresets = [
            ['kode' => 'JK-PAGI', 'nama' => 'Shift Pagi (08:00–17:00)', 'in' => '08:00:00', 'ist_out' => '12:00:00', 'ist_in' => '13:00:00', 'out' => '17:00:00', 'lintas' => false],
            ['kode' => 'JK-SIANG', 'nama' => 'Shift Siang (13:00–21:00)', 'in' => '13:00:00', 'ist_out' => '17:00:00', 'ist_in' => '18:00:00', 'out' => '21:00:00', 'lintas' => false],
            ['kode' => 'JK-MALAM', 'nama' => 'Shift Malam (22:00–06:00)', 'in' => '22:00:00', 'ist_out' => '02:00:00', 'ist_in' => '03:00:00', 'out' => '06:00:00', 'lintas' => true],
        ];
        foreach ($jamKerjaPresets as $jk) {
            JamKerja::firstOrCreate(
                ['kode' => $jk['kode']],
                [
                    'nama' => $jk['nama'],
                    'jam_masuk' => $jk['in'],
                    'jam_istirahat_keluar' => $jk['ist_out'],
                    'jam_istirahat_masuk' => $jk['ist_in'],
                    'jam_pulang' => $jk['out'],
                    'lintas_hari' => $jk['lintas'],
                    'is_aktif' => true,
                ]
            );
        }
    }
}
