# TODO List Pengembangan — `tweelyhrd`

Status:
- `[ ]` Belum dikerjakan
- `[/]` Sedang dikerjakan
- `[x]` Selesai
- `[WAIT]` Menunggu jawaban klarifikasi klien (lihat kode di `PERTANYAAN_KLARIFIKASI_SOP_TWEELY.docx`)

---

## FASE 0 — Persiapan & Inisialisasi Project (Selesai)

- [x] **0.1** Init project Laravel baru di `/Users/mac/Adam Adifa/Gawe/tweelyhrd` (Laravel 13.46.0)
- [x] **0.2** Konfigurasi `.env` (database MySQL `tweelyhrd`, timezone `Asia/Jakarta`, locale `id`)
- [x] **0.3** Install package inti: `spatie/laravel-permission`, `barryvdh/laravel-dompdf`, `phpoffice/phpspreadsheet` *(auth custom Vuexy tanpa Breeze)*
- [x] **0.4** Copas assets pendukung (`public/assets/`) dari `presensigpsv2` ke `tweelyhrd`
- [x] **0.5** Copas & adopsi **Layout V2** (`presensigpsv2/resources/views/v2/layouts/`: Tailwind CSS, Alpine.js, Plus Jakarta Sans, Lucide + Tabler Icons, Toast engine, Quick Search `⌘/Ctrl K`, Login V2)
- [x] **0.6** Bersihkan sidebar V2 (`#v2Sidebar` dengan tree-line submenu) jadi 8 menu inti Tweely + tema warna pink Tweely (`#C2185B`)
- [x] **0.7** Setup seeder Role & Permission awal (`Owner`, `CEO`, `HRD`, `Leader`, `Karyawan`, `Host Live`) + akun admin awal (`hrd@tweely.id`, `owner@tweely.id`)

---

## FASE 1 — Master Data, Kalender & Absensi Dasar (Bisa Langsung Jalan)

### 1A. Master Data
- [x] **1.1** Migration + CRUD `divisi` dan `jabatan` terpisah (`/master/divisi` & `/master/jabatan`, seed 20 jabatan SOP)
- [x] **1.2** Migration + CRUD `karyawan` via Modal V2 (`modal-xl`, biodata/KTP/kontak/rekening/foto/kategori SOP lengkap tanpa gaji/tunjangan)
- [x] **1.3** Migration + CRUD `pengaturan_perusahaan` (nama, alamat, logo, warna tema, nilai 1 poin = Rp 5.000, nama penandatangan Owner/CEO/HRD)

### 1B. Master Shift & Tarif Host Live
- [x] **1.4** Migration + CRUD `host_shifts` (seed Shift 1–6: `05.00–08.00` s/d `21.30–00.30`, durasi 3 jam, tarif default 50rb/40rb/60rb, flag `lintas_hari`)
- [x] **1.5** Migration + CRUD `host_shift_rates` (override tarif per karyawan, contoh Adelia & Istiza: 70rb / 50rb)

### 1C. Kalender Perusahaan & Aturan Libur
- [x] **1.6** Migration + CRUD `hari_libur` (dengan cakupan kategori karyawan: semua / kecuali host / kantor saja)
- [x] **1.7** Migration + CRUD `hari_larangan_izin` (tanggal kembar, Senin kantor, Kamis CS, Sabtu produksi, Minggu shopkeeper)

### 1D. Absensi Reguler (Staff Kantor & Content Creator)
- [x] **1.8** Migration + modul `presensi` (check-in/out, hitung menit telat dari `08.00` untuk kantor / `09.00` untuk CC, rekap akumulasi telat)
- [ ] **1.9** `[WAIT A2]` Tambah fitur absen istirahat siang (4x scan) jika klien konfirmasi wajib
- [ ] **1.10** `[WAIT]` Integrasi metode absen (GPS web mobile / foto selfie / mesin fingerprint) sesuai konfirmasi klien

### 1E. Jadwal & Absensi Host Live
- [x] **1.11** Migration + CRUD `host_schedules` (penjadwalan Shift 1–6 per tanggal & platform Shopee/TikTok, mendukung 1 host 2 shift/hari)
- [x] **1.12** Migration + modul `host_live_sessions` (check-in/out per sesi, support lintas hari Shift 6 `21.30–00.30`, tarif khusus otomatis)
- [x] **1.13** Fitur **Backup / Tukar Jadwal Host** (pengajuan pengganti + tanda jika dibackup staff kantor/freelancer)
- [x] **1.14** Perhitungan otomatis **upah prorata pulang cepat karena sakit** `(upah ÷ 3 jam) × durasi` `[WAIT C3–C4]`

### 1F. Izin, Sakit, Cuti & Pinjaman
- [x] **1.15** Migration + CRUD & approval `izin_pengajuan` (izin, sakit + surat dokter, ½ hari, cuti menikah 7 hari, cuti melahirkan 2 bulan)
- [x] **1.16** Validasi otomatis: cek **Hari Larangan Izin** & cek **tidak boleh libur berbarengan sedivisi** `[WAIT D6, E5]`
- [x] **1.17** Migration + CRUD `pinjaman` & `pinjaman_cicilan` (saldo awal, cicilan bulanan, sisa pinjaman)

### 1G. Mesin Aturan Dinamis (SOP)
- [x] **1.18** Migration, Seeder (`SopRulesSeeder`), & CRUD `/pengaturan/aturan` (`aturan_keterlambatan`, `master_pelanggaran`, `master_cuti`, `aturan_kompensasi`) + toggle `is_aktif` universal pada seluruh aturan SOP (`host_shifts`, `host_shift_rates`, `hari_libur`, `hari_larangan_izin`)

---

## FASE 2 — Negative Point, Potongan & Payroll (Sebagian Tunggu Klarifikasi)

- [x] **2.1** Migration + CRUD `negative_points` (input manual HRD/leader: tidak rapikan tempat kerja 1–2 poin, pelanggaran marketplace, kelalaian lain)
- [x] **2.2** Engine otomatis **poin akumulasi keterlambatan bulanan**: `3–5 mnt = 1`, `>5–10 mnt = 2`, `+5 mnt = +1` (dinamis dari `aturan_keterlambatan`)
- [x] **2.3** Engine otomatis **poin izin/sakit tanpa surat dokter** (`1 hari = 2 poin`, `½ hari = 1 poin`, dinamis dari `master_pelanggaran` & `master_cuti`)
- [x] **2.4** Engine bantu **poin jadwal host kosong (4 poin)** dari `host_schedules` status `kosong` & `master_pelanggaran`
- [x] **2.5** Migration + kalkulator **potongan kolektif Tim Warehouse**: `((temuan − toleransi) × nominal) ÷ jumlah tim` (dinamis dari `WH-DENDA-REKAP`)
- [x] **2.6** Engine **potongan ketidakhadiran Staff Kantor** (alpha + `master_cuti.potong_gaji` ÷ `pembagi_harian`)
- [x] **2.7** Migration + generator `gaji_karyawan`, `payroll_periods`, `slip_gaji`, `slip_gaji_items` (2 mode: Bulanan & Per Shift Host)
- [x] **2.8** Input **Catatan Evaluasi** per karyawan per periode & kolom **Penyesuaian (+/- wajib alasan)**
- [x] **2.9** Cetak **Slip Gaji PDF** (DomPDF) dengan rincian, Nilai KPI, Sisa Pinjaman, Catatan Evaluasi, dan 3 tanda tangan (Owner, CEO, HRD)

---

## FASE 3 — Laporan Live, Bonus & KPI Engine (Tunggu Klarifikasi Prioritas)

### 3A. Laporan Sesi Live & Bonus Host
- [x] **3.1** Migration + form `host_live_reports` (input Qty Shopee/TikTok, Tap Layar, upload screenshot pasca check-out + approval Leader/HRD)
- [x] **3.2** Logika pembagian qty co-host (live berdua: `qty_efektif = qty / 2`)
- [x] **3.3** Modul input/rekap **Konten (Rp 5.000/konten)**, **Bonus FYP (views)**, **Tema Konten**, dan **Tip Giveaway (Rp 25.000)** terhubung ke `aturan_kompensasi` & Payroll

### 3B. KPI Engine Dinamis (20 Jabatan)
- [x] **3.4** Migration + CRUD `kpi_templates` & `kpi_template_items` (bobot, target, jenis `minimal`/`maksimal`, batas `cap_100`/`unlimited`, sumber data, toggle `is_aktif`)
- [x] **3.5** Seeder 20 template KPI jabatan dari dokumen SOP (`KpiTemplateSeeder`)
- [x] **3.6** Engine tarik otomatis indikator Kehadiran & Keterlambatan (max 125 menit) dari absensi
- [x] **3.7** Engine tarik otomatis indikator KPI Host Live (jadwal kosong, penjualan, konten, tap layar)
- [x] **3.8** Form input realisasi KPI bulanan oleh Leader/HRD (`kpi_penilaian`)
- [x] **3.9** Rumus skor metrik negatif (target maksimal) & integrasi **Skor KPI → Slip Gaji (`nilai_kpi`)**

---

## FASE 4 — Testing, UAT & Deployment

- [x] **4.1** Uji hitung payroll dengan data sampel nyata (Staff Kantor, Host Normal, Host Khusus Adelia, Tim Warehouse, PDF DomPDF) via `TweelySopPayrollTest`
- [x] **4.2** Uji kasus batas: Shift 6 lintas tengah malam (`21.30–00.30`), Host split shift (Shift 2 + Shift 4), izin ½ hari, akumulasi telat tepat di batas `2`, `3`, `5`, `6`, `10`, `11` menit via `TweelySopPayrollTest`
- [ ] **4.3** Demo & UAT bersama Owner & HRD Tweely
- [ ] **4.4** Deploy produksi & migrasi data master karyawan

---

## FASE 5 — Redesign & Penyesuaian Final Klarifikasi SOP (100% Dinamis, Bertahap)

### Tahap 5A — Mesin Kebijakan Dinamis & Redesign Master (`aturan_kebijakan`, `divisi`, `master_cuti`)
- [x] **5.1** Migration + Model + Seeder `aturan_kebijakan` (key, grup, label, tipe `boolean|integer|string|select`, nilai, opsi, `is_aktif`, keterangan) + helper service `Policy::get()` & `Policy::enabled()`
- [x] **5.2** Tambah tab **Kebijakan Sistem** di `/pengaturan/aturan` agar semua parameter SOP bisa diubah nilainya & diaktifkan/nonaktifkan dari UI
- [x] **5.3** Redesign Master Fase 1: tambah `is_warehouse` di `divisi` (tandai `WHS` + pre-select tim warehouse), tambah `kategori_pelanggaran` di `master_pelanggaran` + seed 17 jenis pelanggaran HRD (`D9`), set default `CUTI-TAHUN` nonaktif (`E1`), & buat master `kategori_sop` (Kategori Kerja)

### Tahap 5B — Redesign Absensi 4x, Flag Izin, & CC Mingguan (`A2, A3, B1–B4, D3–D6, E5`)
- [x] **5.4** Redesign `presensi`: tambah `jam_istirahat_keluar`, `jam_istirahat_masuk`, `menit_lembur`, `is_pulang_cepat_tanpa_izin` + alur 4x scan di `/m/presensi` & tampilan `/operasional/presensi` (mengikuti toggle `absen_4x_aktif`)
- [x] **5.5** Redesign `izin_pengajuan`: tambah flag boolean `is_hari_larangan` & `is_bentrok_sedivisi` (otomatis terisi saat submit) + validasi peringatan batas pengajuan `H-1` (`E5`)
- [x] **5.6** Rekap mingguan Content Creator (Senin–Minggu, target dinamis 4 hr/minggu: deteksi `< 4` hari untuk potong & `> 4` hari untuk fee tambahan)

### Tahap 5C — Redesign Engine Poin, Warehouse & Payroll Dinamis (`B1, C2, D1–D8`)
- [x] **5.7** Update `NegativePointController`: CC bebas poin telat (ikut `cc_kena_poin_telat`), Host Live tarik `menit_telat` dari `host_live_sessions` (ikut `host_kena_poin_telat`), & auto-select Tim Warehouse (`divisi.is_warehouse`) di kalkulator denda WH
- [x] **5.8** Update engine poin izin/sakit: hari biasa tanpa surat = potong gaji saja; hari event/larangan/bentrok (`is_hari_larangan` / `is_bentrok_sedivisi`) = 2 poin (1 hr) / 1 poin (½ hr) + potong gaji; sakit surat dokter maks `2` hr/bln bebas potong
- [x] **5.9** Update `PayrollController`: pembagi harian dinamis (`total hari − jumlah Minggu`), basis potongan `Gaji Pokok + Tunjangan + Bonus`, & integrasi kurang/lebih hari mingguan CC (semua ikut `aturan_kebijakan`)

### Tahap 5D — Redesign Host Live & KPI Engine (`C3, C4, F2–F5, G1–G4`)
- [x] **5.10** Update `HostLiveController` & `HostLiveReportController`: prorata per menit untuk sakit & non-sakit (`pulang_cepat_lain`), co-host default tidak dibagi 2 (ikut `host_cohost_bagi_dua`)
- [x] **5.11** Update `KpiController` & `KpiTemplateSeeder`: rumus target maksimal `((target − realisasi) ÷ target) × 100`, target kehadiran dinamis sesuai hari kerja bulan, sumber `penjualan_perusahaan` (`50.000 pcs` untuk semua staff kecuali CS/Shopkeeper/Host), tap layar `25.000/shift`, kehadiran host `masuk ÷ (masuk + kosong) × 100`, & override bobot host 1 platform (`70%`)

### Tahap 5E — Verifikasi & Uji Angka Nyata Klien
- [ ] **5.12** Update `TweelySopPayrollTest` dengan studi kasus angka klien (Nov 25 hr, Des 27 hr, telat 60/125 = 52, defect 2/5 = 60, host 23/24 = 95,83, CC mingguan, absen 4x, izin hari biasa vs event) & verifikasi seluruh route
- [x] **5.12** Update `TweelySopPayrollTest` dengan studi kasus angka klien (Nov 25 hr, Des 27 hr, telat 60/125 = 52, defect 2/5 = 60, host 23/24 = 95,83, CC mingguan, absen 4x, izin hari biasa vs event) & verifikasi seluruh route
