<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\KpiTemplate;
use App\Models\KpiTemplateItem;
use Illuminate\Database\Seeder;

class KpiTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $presets = [
            'HST-LIV' => [
                ['nama' => 'Kehadiran Shift Host (%)', 'bobot' => 20, 'target' => 100, 'satuan' => '%', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'host_hadir'],
                ['nama' => 'Penjualan Live (Min 25 pcs/jam)', 'bobot' => 35, 'target' => 1500, 'satuan' => 'pcs', 'jenis' => 'minimal', 'batas' => 'unlimited', 'sumber' => 'host_live_qty'],
                ['nama' => 'Konten Terlibat', 'bobot' => 15, 'target' => 12, 'satuan' => 'konten', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'host_live_konten'],
                ['nama' => 'Tap Layar Live (25.000/shift)', 'bobot' => 15, 'target' => 25000, 'satuan' => 'tap', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'host_live_tap'],
                ['nama' => 'Giveaway & Sikap Live (Leader)', 'bobot' => 15, 'target' => 100, 'satuan' => 'skor', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'manual'],
            ],
            'CNT-CRT' => [
                ['nama' => 'Kehadiran Minimal 16 Hari/Bln', 'bobot' => 20, 'target' => 16, 'satuan' => 'hari', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'absensi_hadir'],
                ['nama' => 'Akumulasi Telat (Max 125 Mnt)', 'bobot' => 15, 'target' => 125, 'satuan' => 'menit', 'jenis' => 'maksimal', 'batas' => 'cap_100', 'sumber' => 'absensi_telat'],
                ['nama' => 'Produksi Konten Video Bulanan', 'bobot' => 40, 'target' => 30, 'satuan' => 'konten', 'jenis' => 'minimal', 'batas' => 'unlimited', 'sumber' => 'host_live_konten'],
                ['nama' => 'Kualitas Visual & Hook Konten', 'bobot' => 25, 'target' => 100, 'satuan' => 'skor', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'manual'],
            ],
        ];

        $defaultItems = fn (string $namaJabatan) => [
            ['nama' => 'Kehadiran Kerja Bulanan', 'bobot' => 20, 'target' => 24, 'satuan' => 'hari', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'absensi_hadir'],
            ['nama' => 'Akumulasi Keterlambatan (Max 125 Mnt)', 'bobot' => 15, 'target' => 125, 'satuan' => 'menit', 'jenis' => 'maksimal', 'batas' => 'cap_100', 'sumber' => 'absensi_telat'],
            ['nama' => "Pencapaian Target Utama ({$namaJabatan})", 'bobot' => 45, 'target' => 100, 'satuan' => '%', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'manual'],
            ['nama' => 'Kedisiplinan, Kerapihan & Ketelitian SOP', 'bobot' => 20, 'target' => 100, 'satuan' => 'skor', 'jenis' => 'minimal', 'batas' => 'cap_100', 'sumber' => 'manual'],
        ];

        foreach (Jabatan::orderBy('id')->get() as $jab) {
            $tpl = KpiTemplate::firstOrCreate(
                ['jabatan_id' => $jab->id],
                ['nama_template' => 'KPI ' . $jab->nama_jabatan, 'is_aktif' => true]
            );

            if ($tpl->items()->count() > 0) {
                continue;
            }

            $rows = $presets[$jab->kode_jabatan] ?? $defaultItems($jab->nama_jabatan);
            foreach ($rows as $r) {
                KpiTemplateItem::create([
                    'kpi_template_id' => $tpl->id,
                    'nama_indikator' => $r['nama'],
                    'bobot' => $r['bobot'],
                    'target' => $r['target'],
                    'satuan' => $r['satuan'],
                    'jenis_target' => $r['jenis'],
                    'batas_skor' => $r['batas'],
                    'sumber_data' => $r['sumber'],
                    'is_aktif' => true,
                ]);
            }
        }
    }
}
