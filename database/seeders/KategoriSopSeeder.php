<?php

namespace Database\Seeders;

use App\Models\KategoriSop;
use Illuminate\Database\Seeder;

class KategoriSopSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'kode' => 'staff_kantor',
                'nama_kategori' => 'Staff Kantor',
                'jam_masuk' => '08:00:00',
                'jam_pulang' => '17:00:00',
                'ringkasan_aturan' => '08.00–17.00 WIB · 6 hari kerja/minggu',
                'warna_badge' => 'rose',
                'ikon' => 'building-2',
                'keterangan' => 'Kategori kerja reguler kantor & gudang. Wajib absen masuk, istirahat, pulang; akumulasi telat bulanan kena poin.',
                'is_aktif' => true,
            ],
            [
                'kode' => 'content_creator',
                'nama_kategori' => 'Content Creator',
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '17:00:00',
                'ringkasan_aturan' => '09.00–17.00 WIB · Minimal 4 hari/minggu',
                'warna_badge' => 'violet',
                'ikon' => 'video',
                'keterangan' => 'Target minimal 4 hari/minggu (Senin–Minggu), 1/2 hari 09.00–13.00 tanpa potong gaji, bebas poin keterlambatan.',
                'is_aktif' => true,
            ],
            [
                'kode' => 'host_live',
                'nama_kategori' => 'Host Live',
                'jam_masuk' => null,
                'jam_pulang' => null,
                'ringkasan_aturan' => '6 Shift/hari · 3 jam/shift (TikTok & Shopee)',
                'warna_badge' => 'sky',
                'ikon' => 'radio',
                'keterangan' => 'Upah berbasis shift (termasuk tarif khusus override), target tap layar 25.000/shift, prorata per menit jika pulang cepat.',
                'is_aktif' => true,
            ],
        ];

        foreach ($items as $item) {
            KategoriSop::firstOrCreate(['kode' => $item['kode']], $item);
        }
    }
}
