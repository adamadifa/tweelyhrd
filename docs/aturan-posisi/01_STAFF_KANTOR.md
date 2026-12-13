# Aturan Posisi: Staff Kantor / Manajemen (`staff_kantor` / `mj`)

Mengacu pada [PRD.md](../PRD.md) dan pengaturan dinamis di `/pengaturan/aturan`.

---

## 1. Jam Kerja & Pola Absensi

- **Hari Kerja**: `6 hari kerja/minggu` (hari libur rutin: Minggu, dapat diubah di `aturan_kebijakan`).
- **Jam Kerja Penuh**: `08:00 – 17:00 WIB` (`8 jam kerja + 1 jam istirahat`).
- **Setengah Hari**: `08:00 – 12:00 WIB` atau `13:00 – 17:00 WIB`.
- **Absen 4x Sehari** *(toggle `absen_4x_aktif`)*:
  1. Check-in Masuk (`08:00`)
  2. Keluar Istirahat (`12:00`)
  3. Kembali Istirahat (`13:00`)
  4. Check-out Pulang (`17:00`)

---

## 2. Keterlambatan & Pulang Cepat

- **Akumulasi Telat Bulanan** (`aturan_keterlambatan`, berlaku nilai `1 Poin = Rp 5.000`):
  - `1 – 2 menit`: **0 poin** (toleransi)
  - `3 – 5 menit`: **1 poin**
  - `6 – 10 menit`: **2 poin**
  - `11+ menit`: **3 poin** + **1 poin** per kelipatan `5 menit` berikutnya
- **Pulang Cepat Tanpa Izin**:
  - Check-out sebelum `17:00` tanpa pengajuan izin yang disetujui sebelum jam kerja dimulai → sanksi **1 poin** (`PULANG-CEPAT`).

---

## 3. Daftar Pelanggaran Khusus (`master_pelanggaran`)

| Kode | Nama Pelanggaran | Default Poin | Nilai Rupiah |
| :--- | :--- | :---: | :---: |
| `TIDAK-RAPI` | Tidak Merapikan Tempat Kerja | `1` | `Rp 5.000` |
| `PULANG-CEPAT` | Pulang Cepat Tanpa Format Ketidakhadiran | `1` | `Rp 5.000` |
| `IZIN-NO-DOC-1D` | Izin/Sakit Event/Larangan/Bentrok (1 Hari) | `2` | `Rp 10.000` |
| `IZIN-NO-DOC-HALF` | Izin/Sakit Event/Larangan/Bentrok (½ Hari) | `1` | `Rp 5.000` |
| `LALAI-LAIN` | Kelalaian & Kesalahan Operasional Lainnya | `1` | `Rp 5.000` |

---

## 4. Aturan Izin, Sakit & Cuti

- **Batas Pengajuan**: Maksimal **H-1** (urgent: sebelum jam kerja dimulai), disetujui HRD.
- **Cuti Tahunan Pribadi**: Nonaktif (`CUTI-TAHUN` dinonaktifkan).
- **Cuti Menikah**: `7 hari` dengan gaji penuh.
- **Sakit + Surat Dokter**: Bebas potong gaji maksimal **2 hari/bulan** (`izin_sakit_surat_bebas_potong`).
- **Izin/Sakit Tanpa Surat**:
  - Hari biasa → **potong gaji harian saja** (tanpa poin).
  - Hari event tanggal kembar (`1/1–12/12`), hari larangan, atau bentrok teman sedivisi → **potong gaji harian + 2 poin (1 hari) atau 1 poin (½ hari)**.

---

## 5. Penggajian & KPI

- **Skema Gaji**: Bulanan (`Gaji Pokok + Tunjangan + Bonus − Potongan`).
- **Pembagi Harian**: Jumlah hari kerja riil bulan berjalan (`total hari − jumlah hari Minggu`, mis. Nov = `25`, Des = `27`).
- **Basis Potongan Harian**: `(Gaji Pokok + Tunjangan + Bonus) ÷ hari_kerja_riil`.
- **KPI Kehadiran**: `jumlah_hadir ÷ hari_kerja_bulan × 100`.
