<?php

namespace Database\Seeders;

use App\Models\AturanKeterlambatan;
use App\Models\AturanKompensasi;
use App\Models\KategoriPelanggaran;
use App\Models\MasterCuti;
use App\Models\MasterPelanggaran;
use Illuminate\Database\Seeder;

class SopRulesSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Aturan Keterlambatan Akumulasi Bulanan SOP
        $telat = [
            ['nama' => 'Telat 3–5 Menit', 'min' => 3, 'max' => 5, 'poin' => 1, 'kel' => null, 'pkel' => null],
            ['nama' => 'Telat >5–10 Menit', 'min' => 6, 'max' => 10, 'poin' => 2, 'kel' => null, 'pkel' => null],
            ['nama' => 'Telat >10 Menit (+5 Menit = +1 Poin)', 'min' => 11, 'max' => null, 'poin' => 3, 'kel' => 5, 'pkel' => 1],
        ];
        foreach ($telat as $t) {
            AturanKeterlambatan::firstOrCreate(
                ['nama_aturan' => $t['nama']],
                [
                    'menit_min' => $t['min'],
                    'menit_max' => $t['max'],
                    'poin' => $t['poin'],
                    'kelipatan_menit' => $t['kel'],
                    'poin_per_kelipatan' => $t['pkel'],
                    'berlaku_untuk' => 'semua',
                    'is_aktif' => true,
                ]
            );
        }

        // 2. Kategori & Master Pelanggaran SOP (17 Jenis Resmi HRD)
        $katPelanggaran = [
            ['kode' => 'staff_kantor', 'nama_kategori' => 'Staff Kantor & Umum', 'warna_badge' => 'rose'],
            ['kode' => 'warehouse', 'nama_kategori' => 'Warehouse', 'warna_badge' => 'amber'],
            ['kode' => 'cleaning_service', 'nama_kategori' => 'Cleaning Service', 'warna_badge' => 'emerald'],
            ['kode' => 'host_live', 'nama_kategori' => 'Host Live', 'warna_badge' => 'sky'],
        ];
        foreach ($katPelanggaran as $kp) {
            KategoriPelanggaran::firstOrCreate(['kode' => $kp['kode']], $kp + ['is_aktif' => true]);
        }

        $pelanggaran = [
            // Staff Kantor & Umum (5)
            ['kode' => 'TIDAK-RAPI', 'kat' => 'staff_kantor', 'nama' => 'Tidak Merapikan Tempat Kerja', 'poin' => 1, 'auto' => false, 'ket' => '1–2 poin sesuai tingkat kesalahan'],
            ['kode' => 'PULANG-CEPAT', 'kat' => 'staff_kantor', 'nama' => 'Pulang Cepat Tanpa Format Ketidakhadiran', 'poin' => 1, 'auto' => true, 'ket' => 'Pulang sebelum 17.00 tanpa isi format izin'],
            ['kode' => 'IZIN-NO-DOC-1D', 'kat' => 'staff_kantor', 'nama' => 'Izin/Sakit Event/Larangan/Bentrok (1 Hari)', 'poin' => 2, 'auto' => true, 'ket' => 'Absen 1 hari kerja di hari larangan/event/bentrok'],
            ['kode' => 'IZIN-NO-DOC-HALF', 'kat' => 'staff_kantor', 'nama' => 'Izin/Sakit Event/Larangan/Bentrok (½ Hari)', 'poin' => 1, 'auto' => true, 'ket' => 'Absen ½ hari kerja di hari larangan/event/bentrok'],
            ['kode' => 'LALAI-LAIN', 'kat' => 'staff_kantor', 'nama' => 'Kelalaian & Kesalahan Operasional Lainnya', 'poin' => 1, 'auto' => false, 'ket' => 'Temuan umum di lapangan'],

            // Warehouse (4)
            ['kode' => 'WH-SALAH-PACK', 'kat' => 'warehouse', 'nama' => 'Salah Packing / Item Pesanan Tidak Sesuai', 'poin' => 2, 'auto' => false, 'ket' => 'Komplain buyer akibat kesalahan packing'],
            ['kode' => 'WH-STOK-SELISIH', 'kat' => 'warehouse', 'nama' => 'Selisih Stok Opname / Barang Hilang', 'poin' => 2, 'auto' => false, 'ket' => 'Selisih stok fisik dengan sistem'],
            ['kode' => 'WH-TELAT-KIRIM', 'kat' => 'warehouse', 'nama' => 'Keterlambatan Serah Terima Resi / Ekspedisi', 'poin' => 1, 'auto' => false, 'ket' => 'Melewati batas waktu pickup marketplace'],
            ['kode' => 'WH-AREA-KOTOR', 'kat' => 'warehouse', 'nama' => 'Area Gudang / Meja Packing Tidak Rapi', 'poin' => 1, 'auto' => false, 'ket' => 'Barang berserakan atau tidak sesuai rak'],

            // Cleaning Service (4)
            ['kode' => 'CS-AREA-KOTOR', 'kat' => 'cleaning_service', 'nama' => 'Area Kerja / Kantor Tidak Bersih', 'poin' => 1, 'auto' => false, 'ket' => 'Lantai, meja, atau ruang kerja terlewat dibersihkan'],
            ['kode' => 'CS-TOILET-KOTOR', 'kat' => 'cleaning_service', 'nama' => 'Toilet / Pantry Kotor atau Tidak Terawat', 'poin' => 2, 'auto' => false, 'ket' => 'Kebersihan toilet/pantry tidak memenuhi standar'],
            ['kode' => 'CS-SAMPAH-PENUH', 'kat' => 'cleaning_service', 'nama' => 'Sampah Tidak Dibuang Tepat Waktu', 'poin' => 1, 'auto' => false, 'ket' => 'Tempat sampah penuh/bau di jam kerja'],
            ['kode' => 'CS-ALAT-HILANG', 'kat' => 'cleaning_service', 'nama' => 'Alat Kebersihan Tidak Dirapikan / Rusak Lalai', 'poin' => 1, 'auto' => false, 'ket' => 'Perlengkapan tidak dikembalikan ke tempatnya'],

            // Host Live (3)
            ['kode' => 'JADWAL-KOSONG', 'kat' => 'host_live', 'nama' => 'Jadwal Host Live Kosong (Tidak Backup)', 'poin' => 4, 'auto' => true, 'ket' => '4 poin untuk host lain di luar pengecualian'],
            ['kode' => 'MP-VIOLATION', 'kat' => 'host_live', 'nama' => 'Pelanggaran Host Live di Marketplace', 'poin' => 2, 'auto' => false, 'ket' => 'Pelanggaran kebijakan live TikTok / Shopee'],
            ['kode' => 'HST-STUDIO-KOTOR', 'kat' => 'host_live', 'nama' => 'Studio Live Tidak Dirapikan Setelah Sesi', 'poin' => 1, 'auto' => false, 'ket' => 'Properti, lighting, atau produk sampel berantakan'],
        ];
        foreach ($pelanggaran as $p) {
            MasterPelanggaran::updateOrCreate(
                ['kode' => $p['kode']],
                [
                    'kategori_pelanggaran' => $p['kat'],
                    'nama_pelanggaran' => $p['nama'],
                    'poin_default' => $p['poin'],
                    'is_otomatis' => $p['auto'],
                    'keterangan' => $p['ket'],
                    'is_aktif' => true,
                ]
            );
        }

        // 3. Master Kategori Cuti & Izin SOP
        $cuti = [
            ['kode' => 'CUTI-NIKAH', 'nama' => 'Cuti Menikah', 'kat' => 'cuti', 'kuota' => 7, 'potong' => false, 'bentrok' => true, 'dok' => false, 'aktif' => true],
            ['kode' => 'CUTI-LAHIR', 'nama' => 'Cuti Melahirkan', 'kat' => 'cuti', 'kuota' => 60, 'potong' => false, 'bentrok' => true, 'dok' => false, 'aktif' => true],
            ['kode' => 'CUTI-TAHUN', 'nama' => 'Cuti Tahunan / Hari Raya', 'kat' => 'cuti', 'kuota' => 7, 'potong' => false, 'bentrok' => true, 'dok' => false, 'aktif' => false],
            ['kode' => 'IZIN-SAKIT', 'nama' => 'Izin Sakit', 'kat' => 'sakit', 'kuota' => 30, 'potong' => false, 'bentrok' => false, 'dok' => true, 'aktif' => true],
            ['kode' => 'IZIN-PRIBADI', 'nama' => 'Izin Keperluan', 'kat' => 'izin', 'kuota' => 12, 'potong' => true, 'bentrok' => true, 'dok' => false, 'aktif' => true],
            ['kode' => 'IZIN-PULANG-CEPAT', 'nama' => 'Izin Pulang Cepat', 'kat' => 'pulang_cepat', 'kuota' => 12, 'potong' => false, 'bentrok' => false, 'dok' => false, 'aktif' => true],
        ];
        foreach ($cuti as $c) {
            MasterCuti::firstOrCreate(
                ['kode_cuti' => $c['kode']],
                [
                    'nama_cuti' => $c['nama'],
                    'kategori' => $c['kat'],
                    'kuota_hari' => $c['kuota'],
                    'potong_gaji' => $c['potong'],
                    'cek_bentrok_sedivisi' => $c['bentrok'],
                    'wajib_surat_dokter' => $c['dok'],
                    'is_aktif' => $c['aktif'],
                ]
            );
        }

        // 4. Master Aturan Kompensasi, Bonus & Potongan Dinamis
        $komp = [
            ['kode' => 'DENDA-WHS', 'nama' => 'Potongan Kesalahan Tim Warehouse', 'jenis' => 'potongan', 'nom' => 30000, 'satuan' => 'per temuan > toleransi ÷ tim', 'tol' => 1, 'ket' => '1 komplain ditoleransi; ≥2 = (temuan-1)×30rb ÷ jumlah tim'],
            ['kode' => 'BONUS-JUAL-HOST', 'nama' => 'Insentif Penjualan Host Live', 'jenis' => 'bonus', 'nom' => 100, 'satuan' => 'per pcs terjual', 'tol' => 0, 'ket' => 'Rp 100 × Qty terjual (Shopee + TikTok)'],
            ['kode' => 'BONUS-KONTEN-HOST', 'nama' => 'Bonus Konten Host Live', 'jenis' => 'bonus', 'nom' => 5000, 'satuan' => 'per konten', 'tol' => 0, 'ket' => 'Rp 5.000 per keterlibatan konten'],
            ['kode' => 'TIP-GA', 'nama' => 'Tip Giveaway (GA)', 'jenis' => 'bonus', 'nom' => 25000, 'satuan' => 'per event giveaway', 'tol' => 0, 'ket' => 'Rp 25.000 per host per event GA'],
            ['kode' => 'FYP-50K', 'nama' => 'Bonus Konten FYP > 50K Views', 'jenis' => 'bonus', 'nom' => 25000, 'satuan' => 'per konten', 'tol' => 0, 'min_views' => 50000, 'ket' => 'Tier views ≥ 50.000'],
            ['kode' => 'FYP-100K', 'nama' => 'Bonus Konten FYP > 100K Views', 'jenis' => 'bonus', 'nom' => 100000, 'satuan' => 'per konten', 'tol' => 0, 'min_views' => 100000, 'ket' => 'Tier views ≥ 100.000'],
            ['kode' => 'FYP-1JT', 'nama' => 'Bonus Konten FYP 1 Juta Views', 'jenis' => 'bonus', 'nom' => 1000000, 'satuan' => 'per konten', 'tol' => 0, 'min_views' => 1000000, 'ket' => 'Tier views ≥ 1.000.000'],
        ];
        foreach ($komp as $k) {
            AturanKompensasi::firstOrCreate(
                ['kode' => $k['kode']],
                [
                    'nama_aturan' => $k['nama'],
                    'jenis' => $k['jenis'],
                    'nominal' => $k['nom'],
                    'satuan' => $k['satuan'],
                    'toleransi' => $k['tol'],
                    'min_views' => $k['min_views'] ?? 0,
                    'keterangan' => $k['ket'],
                    'is_aktif' => true,
                ]
            );
        }
    }
}
