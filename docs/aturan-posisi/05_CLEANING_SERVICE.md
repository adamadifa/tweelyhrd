# Aturan Posisi: Cleaning Service

Mengacu pada [PRD.md](../PRD.md) dan daftar `master_pelanggaran`.

---

## 1. Jam Kerja & Absensi

- Mengikuti aturan dasar **Staff Kantor**:
  - `6 hari kerja/minggu` (libur Minggu), jam kerja `08:00 – 17:00 WIB` (absen 4x jika `absen_4x_aktif = 1`).
  - Akumulasi telat bulanan (`aturan_keterlambatan`) dan aturan pulang cepat tanpa izin (`1 poin`) berlaku sama dengan Staff Kantor.
  - Aturan izin, sakit (surat dokter maks `2 hari/bulan`), dan hari larangan/event/bentrok berlaku sama.

---

## 2. Pelanggaran Khusus Cleaning Service (`master_pelanggaran`)

| Kode | Nama Pelanggaran | Default Poin | Nilai Rupiah |
| :--- | :--- | :---: | :---: |
| `CS-AREA-KOTOR` | Area Kerja / Kantor Tidak Bersih | `1` | `Rp 5.000` |
| `CS-TOILET-KOTOR` | Toilet / Pantry Kotor atau Tidak Terawat | `2` | `Rp 10.000` |
| `CS-SAMPAH-PENUH` | Sampah Tidak Dibuang Tepat Waktu | `1` | `Rp 5.000` |
| `CS-ALAT-HILANG` | Alat Kebersihan Tidak Dirapikan / Rusak Lalai | `1` | `Rp 5.000` |

---

## 3. Penggajian

- **Skema Gaji**: Bulanan (`Gaji Pokok + Tunjangan − Potongan Absen − Potongan Negative Point`).
- **Pembagi Harian**: Jumlah hari kerja riil bulan berjalan (`total hari − jumlah hari Minggu`).
