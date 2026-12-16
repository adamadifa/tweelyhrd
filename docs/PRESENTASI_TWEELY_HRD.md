# Tweely HRD — Materi Presentasi HTML Slide Deck (Per Bagian Divisi)

> **Organisasi:** CV Tweely Jaya Group  
> **Nama Sistem:** Tweely HRD (Sistem Absensi, Operasional, KPI & Penggajian Terpadu)  
> **Tema Visual Slide:** Primary `#C2185B` · Secondary `#880E4F` · Font `Plus Jakarta Sans`

---

## Struktur Slide HTML (12 Slide)

### Slide 1 — Cover
- **On-Screen:** **Tweely HRD** — *Sistem Absensi, Operasional, KPI & Penggajian Terpadu* · CV Tweely Jaya Group
- **Talking Points:** Pengantar sistem terpadu untuk menyatukan 4 kelompok kerja (`Staff Manajemen`, `Warehouse`, `Content Creator`, `Host Live`) dalam satu alur SOP & Payroll otomatis.

---

### Slide 2 — Peta Divisi & Fitur Utama Sistem
- **On-Screen:** 4 Kartu Divisi (**Staff Manajemen**, **Warehouse**, **Content Creator**, **Host Live**) + fondasi bersama (**Aturan Dinamis**, **Izin/Cuti**, **Pinjaman**, **Portal Mobile `/m/*`**).
- **Talking Points:** Jelaskan bahwa presentasi dibagi per bagian kerja supaya masing-masing divisi bisa langsung memvalidasi alur & aturan SOP-nya.

---

### Slide 3 — Bagian 1: Staff Manajemen / Kantor
- **On-Screen:**
  - **Presensi:** Absen 4x sehari (`absen_4x_aktif`: Masuk, Keluar Istirahat, Kembali Istirahat, Pulang) + opsi validasi radius GPS (`reguler_validasi_radius_aktif`).
  - **Alpa Otomatis:** Laporan presensi menandai tidak hadir sebagai Alpa (view logic), lalu otomatis tersimpan saat **Generate Payroll**.
  - **Potongan & Evaluasi:** Potongan harian ketidakhadiran, Negative Point (telat/alpa/pulang cepat), & KPI per jabatan.
  - **Payroll:** Masuk tabel kategori **Manajemen / Staff Kantor** (Gaji Pokok + Tunjangan Dinamis + Bonus - Potongan).
- **Route Demo:** `/operasional/presensi`, `/laporan/presensi`, `/payroll`
- **Talking Points:** Jelaskan alur dari absen harian 4x, deteksi alpa, hingga potongan otomatis di slip gaji.

---

### Slide 4 — Bagian 2: Tim Warehouse
- **On-Screen:**
  - **Presensi & Gaji:** Mengikuti pola kerja reguler (jadwal kerja, izin/cuti, potongan harian, & KPI).
  - **Fitur Khusus — Denda Kolektif Tim Warehouse (`DENDA-WHS`):**
    - Input `Tanggal Temuan` + `Jumlah Temuan` + pilih anggota tim yang terlibat.
    - Rumus otomatis: `max(0, Jumlah Temuan - Toleransi) × Nominal Denda ÷ Jumlah Anggota`.
    - Nominal potongan langsung masuk ke komponen potongan gaji masing-masing anggota di periode tersebut.
- **Route Demo:** `/operasional/poin` (bagian Denda Warehouse), `/pengaturan/aturan` (`DENDA-WHS`)
- **Talking Points:** Jelaskan bagaimana temuan defect/kesalahan packing di warehouse dihitung adil sesuai toleransi dan dibagi rata ke tim yang bertugas.

---

### Slide 5 — Bagian 3: Content Creator (CC)
- **On-Screen:**
  - **Presensi Mingguan:** Laporan presensi dipisah dari staff biasa & dikelompokkan per minggu (`M1–M5`), mendukung perhitungan **lintas bulan**.
  - **Target Hari Kerja:** Kelebihan hari mendapat fee tambahan; kekurangan hari kena potongan tarif harian CC (`POT-CC`).
  - **Bonus Konten:**
    - **Bonus Likes CC:** Dihitung dari tier jumlah likes video (khusus CC).
    - **Bonus FYP Views:** Didapat jika CC dimasukkan ke tim yang terlibat pada video di modul **Konten**.
- **Route Demo:** `/laporan/presensi`, `/operasional/konten`, `/payroll` (tabel kategori **Content Creator**)
- **Talking Points:** Tekankan bahwa CC tidak memakai aturan absen kaku staff kantor, melainkan berbasis target hari mingguan dan performa konten.

---

### Slide 6 — Bagian 4: Host Live
- **On-Screen:**
  - **Penjadwalan 6 Shift:** Roster mingguan (`/operasional/host-live/jadwal`), *Copy Week Roster*, *Cetak Jadwal*, *Backup Shift*, dukungan split shift & lintas malam.
  - **Absen Sesi Live:** Check-in & check-out per sesi dengan validasi radius GPS (`host_validasi_radius_aktif`) & opsional foto selfie.
  - **Upah & Insentif:** Upah per sesi (tarif default atau tarif khusus per host/shift), insentif `qty efektif` penjualan live + `tap layar` (melalui approval), serta bonus konten/FYP jika terlibat.
- **Route Demo:** `/operasional/host-live/jadwal`, `/operasional/host-live/sesi`, `/operasional/host-live/laporan`, `/laporan/presensi-host`
- **Talking Points:** Jelaskan alur lengkap Host Live dari jadwal → check-in sesi → laporan penjualan → approval → masuk tabel kategori **Host Live** di payroll.

---

### Slide 7 — Modul Konten & Sistem Tier Bonus Dinamis (`/operasional/konten`)
- **On-Screen:**
  - Menu khusus **Konten** (terpisah dari laporan penjualan live).
  - Simpan link video + tim terlibat → **Generate Bonus FYP (Views)** & **Bonus Likes CC**.
  - **Kenaikan Tier Otomatis:** Jika video bulan lalu sudah dibayar tier 50rb views lalu bulan ini tembus 150rb views, yang dibayar hanya **selisih kenaikan tier**.
- **Route Demo:** `/operasional/konten`
- **Talking Points:** Jelaskan pengaturan minimal views/likes yang dinamis dan fitur bulk delete/reset.

---

### Slide 8 — Pengajuan Izin, Sakit, Cuti & Pulang Cepat (`/operasional/izin`)
- **On-Screen:**
  - Tab terpisah (**Izin, Sakit, Cuti, Pulang Cepat**) + badge kuning pending di tab, sidebar, & lonceng navbar.
  - **Validasi SOP Otomatis:** Penanda pengajuan `< H-N`, `Hari Larangan`, `Bentrok Sedivisi`, & `Tanpa Surat Dokter`.
  - **Konsekuensi SOP:** Sakit dengan surat dokter tidak kena poin/potong; sakit tanpa surat dokter di hari biasa potong gaji harian (0 poin), di hari event/larangan/bentrok kena poin + potong harian.
- **Route Demo:** `/operasional/izin`
- **Talking Points:** Tunjukkan modal detail approval (lengkap dengan foto karyawan & lampiran surat dokter).

---

### Slide 9 — Pinjaman / Kasbon & Potong Gaji Otomatis (`/operasional/pinjaman`)
- **On-Screen:**
  - Input nominal + tenor + mulai bulan → **Rencana Cicilan Bulanan** otomatis (bisa disesuaikan).
  - Halaman detail: **Rencana & Realisasi** berdampingan dengan **Histori Pembayaran**.
  - **Bayar Manual:** Alokasi otomatis **FIFO** dari cicilan ke-1 + keterangan otomatis.
  - **Potong Gaji:** Generate massal di `/operasional/pinjaman` atau otomatis saat **Generate Payroll** → langsung masuk histori bayar & kolom `Cicilan Pinjaman / Kasbon`.
- **Route Demo:** `/operasional/pinjaman`
- **Talking Points:** Tekankan konsistensi antara bayar manual di luar gaji dan potongan otomatis saat payroll.

---

### Slide 10 — Payroll Engine, KPI & Cetak Slip (`/payroll` & `/kpi/templates`)
- **On-Screen:**
  - **KPI Engine:** Template indikator & bobot per jabatan (`/kpi/templates`) → penilaian bulanan terhubung ke slip.
  - **Payroll Tabel Kategori:** Dipisah **Manajemen**, **Content Creator**, **Host Live**.
  - **Klik Angka Komponen** → modal rincian tanggal/item.
  - **Cetak:** Rekap Payroll, Slip PDF Satuan, & **Cetak Slip Massal (4 Slip / 1 A4)**.
- **Route Demo:** `/kpi/templates`, `/payroll`, `/payroll/cetak`, `/payroll/cetak-slip-massal`

---

### Slide 11 — Dual Login & Portal Mobile Karyawan (`/login` & `/m/*`)
- **On-Screen:**
  - **Dual Login (`jenssegers/agent`):** Desktop Login vs Mobile Login otomatis.
  - **Portal Mobile:**
    - `/m/dashboard` — Statistik kehadiran (`Hadir/Sesi`, `Izin`, `Telat`, `Alpa`) & menu grid 3×2.
    - `/m/presensi` — Absen GPS/selfie & sesi Host Live.
    - `/m/izin` — List, bottom sheet, form Flatpickr + upload surat + batal pending.
    - `/m/slip` — List → detail desain tiket slip digital + unduh PDF.
    - `/m/poin` & `/m/pinjaman` — Filter bulan poin + tab Daftar Pinjaman & Histori Bayar.

---

### 