# Aturan Posisi: Host Live (`host_live` / `hl`)

Mengacu pada [PRD.md](../PRD.md) dan modul `/operasional/host-live/*` serta `/master/host-shifts`.

---

## 1. Shift, Tarif & Multi-Studio

- **6 Shift Standar/Hari** (`3 jam = 180 menit/shift`), mendukung studio **Shopee Live** & **TikTok Live** secara bersamaan:
  | Shift | Jam Kerja | Tarif Default | Keterangan |
  | :--- | :--- | :---: | :--- |
  | Shift 1 (Pagi) | `05:00 – 08:00` | `Rp 50.000` | - |
  | Shift 2 (Pagi-Siang) | `09:30 – 12:30` | `Rp 40.000` | - |
  | Shift 3 (Siang) | `12:30 – 15:30` | `Rp 40.000` | - |
  | Shift 4 (Sore) | `15:30 – 18:30` | `Rp 40.000` | - |
  | Shift 5 (Malam) | `18:30 – 21:30` | `Rp 40.000` | - |
  | Shift 6 (Midnight) | `21:30 – 00:30` | `Rp 60.000` | Lintas tengah malam (`lintas_hari`) |
- **Override Tarif Khusus**: Dapat diatur per karyawan & per shift di `/master/host-shifts` (mis. untuk host senior seperti Adelia & Istiza).

---

## 2. Alur Presensi Mobile & Prorata Upah

- **Check-in**: Pilih platform → pilih jadwal/shift → selfie + GPS. Jendela check-in aktif mulai **1 jam sebelum shift** hingga **2 jam setelah jam selesai shift**.
- **Check-out + Laporan Live**: Wajib isi `Qty Terjual`, `Tap Layar` (target **25.000 likes/shift**), dan upload **Screenshot Bukti Live**.
- **Pulang Cepat (Sakit & Non-Sakit)**:
  - Status `penuh` → **100% tarif shift**.
  - Status `pulang_cepat_sakit` atau `pulang_cepat_lain` → upah dihitung **prorata per menit**:
    `upah = round(tarif_shift × min(1, durasi_menit_aktual ÷ 180))` *(toggle `host_prorata_non_sakit_aktif`)*.
- **Co-Host**: Default `Qty Efektif` **tidak dibagi 2** *(toggle `host_cohost_bagi_dua = 0`)*.

---

## 3. Keterlambatan, Backup & Jadwal Kosong

- **Poin Keterlambatan (`host_kena_poin_telat = 1`)**: Menit telat per sesi (`host_live_sessions.menit_telat`) diakumulasi 1 bulan dan dikonversi ke Negative Point sesuai tier `aturan_keterlambatan` (`1 Poin = Rp 5.000`).
- **Aturan Backup & Jadwal Kosong (SOP 4 Poin)**:
  - **Dibackup Host Live Lain**: Upah sesi masuk ke host pengganti, tidak memicu `4 poin`.
  - **Jadwal Kosong (`status = kosong`)**: Jika lewat `jam_selesai + 2 jam` tanpa check-in & tanpa backup, sistem auto-deteksi jadi `kosong` (atau diset manual) → **semua Host Live aktif kena 4 poin**.
  - **Dibackup Staff Kantor / Freelancer**: **Host Live lain** (selain pemilik slot) kena **4 poin**.

---

## 4. Pelanggaran Khusus Host Live (`master_pelanggaran`)

| Kode | Nama Pelanggaran | Default Poin | Nilai Rupiah |
| :--- | :--- | :---: | :---: |
| `JADWAL-KOSONG` | Jadwal Host Live Kosong (Tidak Backup) | `4` | `Rp 20.000` |
| `MP-VIOLATION` | Pelanggaran Host Live di Marketplace | `2` | `Rp 10.000` |
| `HST-STUDIO-KOTOR` | Studio Live Tidak Dirapikan Setelah Sesi | `1` | `Rp 5.000` |

---

## 5. Penggajian, Laporan & KPI

- **Skema Gaji**: Per Shift (`SUM(upah_terhitung)` dari `host_live_sessions − Negative Point − Pinjaman`).
- **Libur Nasional**: Tidak ada upah tambahan.
- **KPI Kehadiran Host**: `shift_masuk ÷ (shift_masuk + shift_kosong) × 100`.
- **Host Single-Platform**: Bobot penjualan dapat disesuaikan jadi `70%` di template/penilaian KPI.
- **Laporan Presensi Host**: Tersedia di `/laporan/presensi-host` beserta export cetak PDF.
