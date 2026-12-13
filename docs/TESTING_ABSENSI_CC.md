# Skema Testing Absensi Content Creator (CC)

Dokumen skenario pengujian end-to-end untuk alur presensi karyawan kategori **Content Creator** (`cc` / `content_creator`), mulai dari konfigurasi kebijakan, absensi mobile, monitoring & koreksi admin, hingga dampak ke poin dan payroll.

---

## 1. Persiapan Data & Akun Uji

| Peran | Nama | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Admin / Super Admin** | Super Admin | `superadmin@tweely.id` | `password` | Akses penuh + fitur **Login As** di `/pengaturan/users` |
| **HRD** | HRD | `hrd@tweely.id` | `password` | Punya permission `operasional.koreksi_presensi` |
| **Content Creator 1** | Raka Pratama (CC) | `cc@tweely.id` | `password` | `NIK: TWL-CC-01`, `kategori_kerja: cc` |
| **Content Creator 2** | Dimas Saputra (CC) | `cc2@tweely.id` | `password` | `NIK: TWL-CC-02`, `kategori_kerja: cc` |

> [!TIP]
> Gunakan tombol **Login As** pada menu `/pengaturan/users` untuk berpindah cepat antara akun Admin/HRD dan akun Content Creator.

---

## 2. Skenario Pengujian Konfigurasi Kebijakan (`/pengaturan/aturan`)

Login sebagai **Super Admin / HRD**, buka `/pengaturan/aturan` → grup **Kebijakan Content Creator**:

| ID | Skenario | Langkah Uji | Ekspektasi Hasil |
| :--- | :--- | :--- | :--- |
| **CC-CFG-01** | Ubah Jam Masuk & Jam Pulang CC | Isi `cc_jam_masuk` (mis. `09:30`) & `cc_jam_pulang` (mis. `17:30`) menggunakan input `.mask-time` (`HH:MM`), klik **Simpan**. | Tersimpan di tabel `aturan_kebijakan`, input tetap format `HH:MM`, jadwal di halaman mobile CC ikut berubah. |
| **CC-CFG-02** | Ubah Target Hari / Minggu | Ubah `cc_target_hari_minggu` (default `4`) menjadi `5`, klik **Simpan**. | Header tabel *Rekap Mingguan Content Creator* di `/operasional/presensi` & jadwal mobile CC menampilkan `Target 5 hr/mgg`. |
| **CC-CFG-03** | Toggle Poin Telat CC | Uji `cc_kena_poin_telat` dalam kondisi nonaktif (`0`) lalu aktif (`1`). | Saat nonaktif, generate poin telat melewati CC; saat aktif, keterlambatan CC dihitung ke poin. |

---

## 3. Skenario Presensi Mobile CC (`/m/presensi`)

Login sebagai **Content Creator** (`cc@tweely.id` atau `cc2@tweely.id`), buka `/m/presensi`:

| ID | Skenario | Langkah Uji | Ekspektasi Hasil |
| :--- | :--- | :--- | :--- |
| **CC-MOB-01** | Tampilan UI Kamera & Jadwal | Buka `/m/presensi` pada viewport mobile. | Jam real-time, badge GPS, dan mini-map berada **di dalam** kotak kamera. Card jadwal menampilkan `Jadwal: <cc_jam_masuk> – <cc_jam_pulang> WIB (Target <N> hr/mgg)`. Kolom waktu hanya menampilkan **Masuk** & **Pulang** (tanpa istirahat 4x). |
| **CC-MOB-02** | Validasi GPS Aktif (Luar Radius) | Pastikan `validasi_gps_radius_aktif` aktif di `/pengaturan/aturan`, lalu coba Check-In di luar radius cabang (`> radius_cabang`). | Sistem menolak Check-In dengan pesan error jarak di luar radius. |
| **CC-MOB-03** | Validasi GPS Nonaktif | Matikan `validasi_gps_radius_aktif`, lalu Check-In dari lokasi luar radius. | Check-In berhasil meskipun jarak di luar radius cabang. |
| **CC-MOB-04** | Check-In Tepat Waktu | Check-In pada/sebelum jam `cc_jam_masuk` (mis. `08:55` untuk target `09:00`). | Record `presensi` terbuat dengan `status = hadir`, `menit_telat = 0`, foto & lokasi masuk tersimpan. |
| **CC-MOB-05** | Check-In Terlambat | Check-In setelah jam `cc_jam_masuk` (mis. `09:20` untuk target `09:00`). | Check-In berhasil dengan notifikasi `(Telat 20 mnt)` dan `menit_telat = 20` tersimpan. |
| **CC-MOB-06** | Check-Out Sebelum Jam Pulang | Setelah Check-In, lakukan Check-Out sebelum `cc_jam_pulang` (mis. `16:00`). | Check-Out langsung tercatat di `jam_pulang` (tanpa step istirahat). `is_pulang_cepat_tanpa_izin` tetap `false` (khusus Staff Reguler). |
| **CC-MOB-07** | Check-Out Lewat Jam Pulang | Check-Out setelah `cc_jam_pulang` (mis. `17:45` untuk target `17:00`). | `jam_pulang` tersimpan dan `menit_lembur = 45` terhitung otomatis. |
| **CC-MOB-08** | Histori Presensi Mobile | Buka `/m/histori`. | Data absen masuk/pulang CC beserta status & fotonya muncul pada riwayat 30 hari terakhir. |

---

## 4. Skenario Monitoring, Rekap & Koreksi Admin (`/operasional/presensi`)

Login sebagai **HRD / Super Admin** (punya `operasional.koreksi_presensi`) dan **Leader** (tanpa `operasional.koreksi_presensi`):

| ID | Skenario | Langkah Uji | Ekspektasi Hasil |
| :--- | :--- | :--- | :--- |
| **CC-ADM-01** | Monitoring & Filter CC | Buka `/operasional/presensi`, pilih filter kategori `Content Creator`. | Hanya data absensi karyawan CC yang tampil beserta jam masuk, pulang, telat, foto, dan titik GPS. |
| **CC-ADM-02** | Rekap Mingguan CC | Cek tabel **Rekap Mingguan Content Creator** di bagian bawah `/operasional/presensi`. | Menampilkan jumlah hari hadir per minggu (`Senin–Minggu`), serta kalkulasi kolom **Kurang** dan **Lebih** terhadap `cc_target_hari_minggu`. |
| **CC-ADM-03** | Koreksi Presensi CC (Berhak) | Login sebagai **HRD**, klik tombol **Koreksi** pada card CC, ubah `jam_masuk` ke `08:50` dan `jam_pulang` ke `18:00` pakai `.mask-time`, klik **Simpan Absensi**. | Modal menampilkan **card profile CC** (karyawan tidak bisa diganti). Setelah simpan, `menit_telat` terhitung ulang jadi `0` dan `menit_lembur` jadi `60` (jika `cc_jam_pulang = 17:00`). |
| **CC-ADM-04** | Hak Akses Koreksi (Ditolak) | Login sebagai **Leader** (role tanpa `operasional.koreksi_presensi`), buka `/operasional/presensi` atau kirim `PUT /operasional/presensi/{id}`. | Tombol **Koreksi** tidak tampil di UI; request langsung ke endpoint mengembalikan HTTP `403 Forbidden`. |

---

## 5. Skenario Dampak ke Poin & Payroll

| ID | Skenario | Langkah Uji | Ekspektasi Hasil |
| :--- | :--- | :--- | :--- |
| **CC-INT-01** | Generate Poin Telat (`/operasional/poin`) | Jalankan hitung/generate poin telat untuk bulan berjalan saat `cc_kena_poin_telat = 0` vs `1`. | Saat `0`: CC tidak mendapat poin telat. Saat `1`: CC dengan `menit_telat > 0` mendapat poin sesuai aturan keterlambatan. |
| **CC-INT-02** | Hitung Payroll (`/payroll`) | Generate payroll periode berjalan untuk karyawan CC. | Perhitungan gaji CC memperhitungkan jumlah hari hadir mingguan vs `cc_target_hari_minggu` (kurang/lebih hari kerja). |

---

## 6. Checklist Verifikasi Otomatis

Jalankan perintah berikut untuk memastikan seluruh alur backend, view Blade, dan RBAC tetap lulus:

```sh
php artisan view:cache && php artisan view:clear
php artisan test
```
