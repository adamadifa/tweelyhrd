# Product Requirements Document (PRD)
## Sistem Informasi HRD, Absensi, KPI & Penggajian — CV Tweely Jaya Group (TWEELYFORBAG)

| Metadata | Keterangan |
|---|---|
| **Nama Project** | `tweelyhrd` |
| **Lokasi Folder** | `/Users/mac/Adam Adifa/Gawe/tweelyhrd` |
| **Tech Stack** | Laravel (PHP 8.4), MySQL, Blade + Vuexy Theme (copas dari `presensigpsv2`), Spatie Permission, DomPDF, Maatwebsite Excel |
| **Sumber Acuan Utama** | SOP `TWEELYFORBAG_bahan_web_HRD` |
| **Dokumen Klarifikasi** | `PERTANYAAN_KLARIFIKASI_SOP_TWEELY.docx` (44 pertanyaan, 10 ★ Prioritas) |
| **Status** | Draft Pondasi v1.0 (bagian bertanda `[PENDING]` menunggu jawaban klien) |

---

## 1. Latar Belakang & Tujuan

CV Tweely Jaya Group memiliki pola kerja yang tidak standar (campuran Staff Kantor, Content Creator fleksibel, dan Host Live multi-sesi lintas tengah malam), sistem denda berbasis *Negative Point*, potongan kolektif Warehouse, serta KPI spesifik untuk 20 jabatan.

**Tujuan aplikasi:**
1. Menggantikan rekap manual Excel yang rawan salah hitung dan tidak konsisten.
2. Menangani absensi 3 kategori karyawan (Staff Kantor, Content Creator, Host Live 6 shift/hari).
3. Menghitung gaji pokok, potongan ketidakhadiran, *Negative Point*, kasbon/pinjaman, dan KPI secara transparan.
4. Menyediakan slip gaji yang jelas menunjukkan asal-usul penghasilan, bonus, potongan, dan catatan evaluasi.

---

## 2. Arsitektur UI & Layout (Copas Layout V2 dari `presensigpsv2`)

Tampilan web admin mengadopsi **Layout V2** dari `presensigpsv2/resources/views/v2/` (Tailwind CSS, Alpine.js, Plus Jakarta Sans, Lucide & Tabler Icons, Toast Engine, Quick Menu Search `⌘/Ctrl K`):

| Bagian | Sumber di `presensigpsv2` | Penyesuaian untuk `tweelyhrd` |
|---|---|---|
| **Base Layout V2** | `resources/views/v2/layouts/app.blade.php` | Tema default pink Tweely (`#C2185B` / `#880E4F`), Alpine.js, Toast Engine, Select2 V2, Flatpickr |
| **Sidebar V2** | `resources/views/v2/layouts/sidebar.blade.php` | Gradient sidebar + tree-line submenu, dibersihkan jadi 8 modul inti Tweely |
| **Navbar V2** | `resources/views/v2/layouts/navbar.blade.php` | Sticky `h-[70px]`, Quick Search `⌘/Ctrl K`, collapse sidebar, fullscreen, profile dropdown |
| **Login V2** | `resources/views/v2/auth/login.blade.php` | Split hero + white card, disesuaikan branding CV Tweely Jaya Group |
| **Mobile Web** | `resources/views/layouts/mobile/` | Untuk absensi mobile, jadwal shift host, laporan live, dan lihat slip gaji |

---

## 3. Ruang Lingkup Modul (8 Modul Inti)

### Modul 1 — Master Data & Pengaturan
- **Karyawan**: Data profil, jabatan, divisi, kategori kerja (`staff_kantor`, `content_creator`, `host_live`), gaji pokok (untuk inti/CC), tunjangan jabatan, status aktif.
- **Divisi & Jabatan**: Mendukung 20+ jabatan sesuai daftar KPI di SOP.
- **Master Shift Host Live**: 6 shift standar (3 jam/shift) + fitur **Override Tarif Shift per Karyawan** (mendukung tarif khusus seperti Adelia & Istiza).
- **Kalender Perusahaan**:
  - Hari libur nasional / cuti bersama dengan flag berlaku untuk kategori karyawan mana (`semua`, `kecuali_host`, `kantor_saja`), lengkap dengan toggle status `is_aktif`.
  - Tanggal event khusus (tanggal kembar 1/1–12/12, dll).
  - Mapping **Hari Larangan Izin** per hari/event dan divisi (dapat ditambah, ubah, hapus, aktif/nonaktifkan).
- **Mesin Aturan Dinamis (`/pengaturan/aturan`)**:
  - Semua aturan SOP dapat ditambah, diubah, dihapus, dan diaktifkan/dinonaktifkan (`is_aktif`) secara dinamis:
    - `aturan_keterlambatan` (tier akumulasi menit telat bulanan → poin).
    - `master_pelanggaran` (daftar jenis kelalaian & besaran poin/denda).
    - `master_cuti` (jenis izin/sakit/cuti, kuota hari, syarat surat dokter, dan flag `cek_bentrok_sedivisi`).
    - `aturan_kompensasi` (parameter bonus/tunjangan/potongan per kategori kerja).

### Modul 2 — Absensi Staff Kantor & Content Creator (Dinamis)
- **Staff Kantor**:
  - 6 hari kerja/minggu (libur Minggu, dapat diubah di `aturan_kebijakan`), durasi 8 jam kerja + 1 jam istirahat (`08.00–17.00 WIB`).
  - **Absen 4x Sehari** *(toggle `absen_4x_aktif`)*: masuk pagi, keluar istirahat (`12.00`), kembali istirahat (`13.00`), pulang (`17.00`).
  - Pulang cepat sebelum `17.00` tanpa isi format ketidakhadiran sebelum jam kerja dimulai lagi → sanksi `1 poin` *(dapat diubah/dinonaktifkan)*.
  - ½ hari kerja: `08.00–12.00` atau `13.00–17.00`.
  - Akumulasi telat bulanan: `1–2 mnt = 0 poin`, mulai `3 mnt = 1 poin`, `6–10 mnt = 2 poin`, `+5 mnt = +1 poin` *(diatur di `aturan_keterlambatan`)*.
- **Content Creator**:
  - Jam kerja full `09.00–17.00 WIB`, ½ hari `09.00–13.00 WIB` tanpa potong gaji.
  - **Tidak kena poin telat** *(toggle `cc_kena_poin_telat`, default nonaktif)*.
  - Target dihitung **per minggu (Senin–Minggu)**: minimal **4 hari/minggu** *(nilai dinamis)*. Jika `< 4 hari/minggu` kena potong upah; jika `> 4 hari/minggu` masuk kelebihan hari (tambahan fee).

### Modul 3 — Manajemen Shift & Absensi Host Live (TikTok & Shopee)
- **6 Shift Harian (3 jam/shift)** + tarif khusus override per karyawan (Adelia & Istiza) dengan toggle `is_aktif`.
- **Multi-Studio & 1 Tim**: Shopee & TikTok beda studio saat bersamaan, 1 tim host dapat bergantian di kedua platform.
- **Poin Keterlambatan Berlaku** *(toggle `host_kena_poin_telat`, default aktif)*: dihitung dari jam mulai shift (`host_live_sessions.menit_telat`).
- **Upah Prorata Pulang Cepat (Sakit & Non-Sakit)**: dihitung **per menit** `(tarif_shift ÷ 180) × durasi_menit_aktual` *(toggle `host_prorata_non_sakit_aktif`)*.
- **Backup Jadwal & Jadwal Kosong**: host yang izin/sakit tanpa pengganti ikut kena poin; host lain di luar pengecualian kena `4 poin`.
- **Laporan Sesi Live**: input Qty, Tap Layar (target **25.000 likes/shift**), upload screenshot → diperiksa Leader Host → totalan bulanan ke KPI oleh HRD. **Co-Host default tidak dibagi 2** *(toggle `host_cohost_bagi_dua`, default nonaktif)*.

### Modul 4 — Izin, Sakit & Cuti
- Pengajuan maks **H-1** (urgent: sebelum jam kerja dimulai), disetujui HRD. Tidak ada jatah cuti tahunan pribadi selain libur hari besar.
- Cuti menikah (7 hari) = gaji penuh. Libur nasional untuk CC, Shopkeeper, Host tidak ada upah tambahan.
- **Aturan Potongan & Poin Izin/Sakit (Dinamis)**:
  - Sakit + surat dokter maks **2 hari/bulan** → tidak potong upah *(nilai dinamis)*.
  - Izin/sakit tanpa surat **bukan di hari event/larangan/bentrok divisi** → **potong gaji harian saja** (tanpa 2 poin).
  - Izin/sakit di **hari event tanggal kembar (`1/1–12/12`) / hari larangan / bentrok teman sedivisi** → kena **2 poin (1 hr) atau 1 poin (½ hr)** + potongan gaji harian.

### Modul 5 — Negative Point & Potongan Dinamis (`1 Poin = Rp 5.000`)
- **Master Pelanggaran Lengkap (17 jenis resmi HRD)** di `master_pelanggaran` (Warehouse, Staff Kantor, Cleaning Service, Host Live) — semua poin editable & bisa diaktifkan/nonaktifkan.
- **Potongan Kolektif Tim Warehouse**: akumulasi temuan 1 bulan → `((temuan − toleransi) × nominal) ÷ jumlah tim warehouse` *(dinamis dari `DENDA-WHS`)*.
- **Rumus Potongan Harian Dinamis**:
  - Pembagi: **jumlah hari kerja riil bulan tsb** (`total hari − jumlah hari Minggu`, misal Des = 27, Nov = 25) *(bisa diubah ke mode tetap di `aturan_kebijakan`)*.
  - Basis potongan: **`Total Penghasilan (Gaji Pokok + Tunjangan + Bonus) ÷ hari kerja bulan tsb`** *(bisa diubah di `aturan_kebijakan`)*.

### Modul 6 — Pinjaman / Kasbon & Multi-Cabang
- Pencatatan pinjaman, cicilan bulanan, dan saldo sisa pinjaman di slip gaji.
- **Master Cabang & Lokasi Kantor (`/master/cabang`)**: mendukung banyak lokasi kantor dengan koordinat GPS, radius absen, dan peta Leaflet.

### Modul 7 — KPI Engine Dinamis (20 Jabatan)
- **Rumus Target Minimal**: `(realisasi ÷ target) × 100` (mendukung `unlimited` > 100 untuk penjualan/omset).
- **Rumus Target Maksimal (Metrik Negatif)**: **`max(0, ((target − realisasi) ÷ target) × 100)`** (contoh telat 60/125 → `52`; defect 2/5 → `60`) *(mode rumus dapat dipilih di `aturan_kebijakan`)*.
- **Kehadiran Staff**: `jumlah_hadir ÷ hari_kerja_bulan × 100` (otomatis ikut hari kerja riil bulan tsb).
- **Kehadiran Host Live**: `shift_masuk ÷ (shift_masuk + shift_kosong) × 100` (contoh 23/24 → `95,83`).
- **Host Single-Platform**: bobot penjualan dapat disesuaikan jadi `70%` langsung dari template/penilaian.
- *(Ditunda: `F1` konversi skor KPI → bonus rupiah & `E3` gaji cuti melahirkan menunggu konfirmasi lanjutan.)*

### Modul 8 — Payroll, Slip Gaji PDF & Portal Mobile Karyawan
- **2 Skema**: Bulanan (Staff Kantor & CC) dan Per Shift (Host Live), plus Slip Gaji PDF DomPDF (3 tanda tangan: Owner, CEO, HRD).
- **Portal Mobile Karyawan (`/m/...`)**: Dashboard mobile identik `presensigpsv2`, Presensi Selfie + Peta Leaflet & Radius, Histori terpisah, Ajuan Izin, Slip Gaji PDF, & Profil.

---

## 4. Rancangan Skema Database Inti (v2.0 — Pasca Klarifikasi SOP)

| Kelompok | Tabel Utama | Penyesuaian Redesign dari Klarifikasi SOP |
|---|---|---|
| **Auth & Master** | `users`, `roles`, `permissions`, `divisi`, `jabatan`, `cabang`, `karyawan`, `pengaturan_perusahaan` | Tambah `is_tim_warehouse` di `jabatan` (`D8` — 7 jabatan Tim Warehouse auto-filter). Tambah `cabang` multi-lokasi + `cabang_id` di `karyawan`. |
| **Aturan Dinamis** | `aturan_kebijakan`, `aturan_keterlambatan`, `master_pelanggaran`, `master_cuti`, `aturan_kompensasi` | Tambah tabel `aturan_kebijakan` (key-value + `is_aktif`). Tambah `kategori_pelanggaran` di `master_pelanggaran` untuk 17 jenis resmi HRD (`D9`). Default `CUTI-TAHUN` diset nonaktif (`E1`). |
| **Kalender** | `hari_libur`, `hari_larangan_izin` | Semua punya toggle `is_aktif`. |
| **Absensi Reguler** | `presensi`, `izin_pengajuan` | `presensi`: tambah `jam_istirahat_keluar`, `jam_istirahat_masuk` (absen 4x `A2`), `menit_lembur`, `is_pulang_cepat_tanpa_izin` (`A3`), `jarak_meter`, selfie & GPS. `izin_pengajuan`: tambah flag boolean `is_hari_larangan` & `is_bentrok_sedivisi` (`D3, D4, D6`) + cek batas `H-1` (`E5`). |
| **Host Live** | `host_shifts`, `host_shift_rates`, `host_schedules`, `host_live_sessions`, `host_live_reports`, `konten_ga_records` | Prorata per menit berlaku untuk sakit & non-sakit (`C3, C4`). Co-host default tidak dibagi 2 (`G4`, toggle dinamis). |
| **Poin & Potongan** | `negative_points`, `warehouse_denda`, `warehouse_denda_items` | Engine poin telat baca `presensi` (Staff) + `host_live_sessions` (Host `C2`), skip CC (`B1`). Poin izin hanya aktif jika `is_hari_larangan` atau `is_bentrok_sedivisi` (`D3, D4, D6`). |
| **Pinjaman** | `pinjaman`, `pinjaman_cicilan` | Tetap sesuai pondasi. |
| **KPI** | `kpi_templates`, `kpi_template_items`, `kpi_penilaian`, `kpi_penilaian_items` | Tambah `sumber_data = 'penjualan_perusahaan'` (`F5` — 1 input untuk semua staff terkait), rumus target maksimal `((target − realisasi) ÷ target) × 100` (`F3`), target kehadiran dinamis (`F4`), kehadiran host `masuk ÷ (masuk + kosong) × 100` (`G3`), dan override bobot per penilaian (`G1` host 1 platform → 70%). |
| **Payroll** | `gaji_karyawan`, `payroll_periods`, `slip_gaji`, `slip_gaji_items` | Pembagi harian dinamis (`total hari − Minggu` `D1`), basis potongan `Gaji Pokok + Tunjangan + Bonus` (`D2`), cek mingguan CC Senin–Minggu (`B3, B4`). |

---

## 5. Strategi Pengembangan Bertahap

| Fase | Fokus | Status |
|---|---|---|
| **Fase 1 — Pondasi & Master** | Auth/Role, V2 Layout, Master Data + Multi-Cabang, Kalender, Absensi, Host Live, Izin/Cuti, Pinjaman, Portal Mobile + Selfie/Leaflet | **Selesai (revisi minor di Fase 5)** |
| **Fase 2 — Poin, Potongan & Payroll** | Negative Points, Denda Kolektif Warehouse, Master Gaji terpisah, Generator Slip Gaji 2 Mode, PDF DomPDF | **Selesai (revisi rumus di Fase 5)** |
| **Fase 3 — Laporan Live & KPI Engine** | Laporan Sesi Live + Konten/FYP/GA, Template KPI 20 Jabatan, Penilaian Bulanan & Sinkron Payroll | **Selesai (revisi rumus di Fase 5)** |
| **Fase 4 — Testing & UAT** | Suite PHPUnit (`TweelySopPayrollTest`) + UAT Owner/HRD + Deploy | **Testing awal selesai** |
| **Fase 5 — Redesign & Penyesuaian Final SOP** | Mesin Kebijakan Dinamis (`aturan_kebijakan`), Absen 4x, Flag Izin Larangan/Bentrok, CC Mingguan, 7 Jabatan Warehouse, Rumus Potongan & KPI Final (`5A–5E`) | **Siap dikerjakan bertahap** |
