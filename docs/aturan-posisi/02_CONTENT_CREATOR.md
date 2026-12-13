# Aturan Posisi: Content Creator (`content_creator` / `cc`)

Mengacu pada [PRD.md](../PRD.md), [TESTING_ABSENSI_CC.md](../TESTING_ABSENSI_CC.md), dan pengaturan dinamis di `/pengaturan/aturan`.

---

## 1. Jam Kerja & Pola Absensi

- **Jam Kerja Standar**: `09:00 – 17:00 WIB` *(diatur dinamis melalui `cc_jam_masuk` & `cc_jam_pulang`)*.
- **Setengah Hari**: `09:00 – 13:00 WIB` tanpa potong gaji.
- **Pola Absen Mobile (`/m/presensi`)**: **2x sehari** (Check-in Masuk & Check-out Pulang, tanpa absen istirahat 4x).
- **Pulang Cepat**: Tidak terkena sanksi `is_pulang_cepat_tanpa_izin` (khusus Staff Reguler).

---

## 2. Target Kehadiran Mingguan (`Senin – Minggu`)

- **Target Minimal (`cc_target_hari_minggu`)**: Default **4 hari hadir/minggu**.
  - Hadir `< target` → kekurangan hari **memotong gaji** (`kurang × tarif_harian`, kode `POT-CC`).
  - Hadir `> target` → kelebihan hari **menambah fee** (`lebih × tarif_harian`).
- **Kebijakan Minggu Terpotong Awal/Akhir Bulan (`cc_minggu_parsial_mode`)**:
  - `prorata` *(default)*: target minggu awal/akhir bulan diprorata sesuai sisa hari di bulan tersebut (`round(target × hari_dlm_bulan / 7)`).
  - `abaikan_parsial`: hanya hitung minggu penuh 7 hari (`Senin–Minggu`).
  - `gabung_lintas_bulan`: tarik data absensi lintas batas bulan untuk minggu awal/akhir.
- **Kompensasi Antar Minggu (`cc_kompensasi_antar_minggu`)**:
  - Nonaktif (`0`, default): kurang & lebih dihitung terpisah per minggu.
  - Aktif (`1`): kelebihan hari di satu minggu menutupi kekurangan di minggu lain dalam bulan yang sama.

---

## 3. Keterlambatan & Hari Libur

- **Poin Keterlambatan**: Default **tidak kena poin telat** (`cc_kena_poin_telat = 0`). Menit telat tetap dicatat di `presensi` (jika toggle diaktifkan ke `1`, otomatis ikut tier `aturan_keterlambatan`).
- **Libur Nasional**: Tidak mendapat upah tambahan saat libur nasional.

---

## 4. Aturan Izin, Sakit & Penggajian

- **Izin/Sakit**: Mengikuti aturan umum (`H-1`, surat dokter maks `2 hari/bulan`, hari larangan/event/bentrok kena poin).
- **Skema Gaji**: Bulanan (`Gaji Pokok + Tunjangan + Fee Lebih Hari CC − Potongan Kurang Hari CC − Potongan Lain`).
- **Pembagi Harian**: Jumlah hari kerja riil bulan berjalan (`total hari − jumlah hari Minggu`).
