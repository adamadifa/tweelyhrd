# Aturan Posisi: Tim Warehouse

Mengacu pada [PRD.md](../PRD.md) serta menu `/operasional/poin` (`Denda Warehouse`).

---

## 1. Jam Kerja & Absensi

- Mengikuti aturan **Staff Kantor**:
  - `6 hari kerja/minggu` (libur Minggu), jam kerja `08:00 – 17:00 WIB` (absen 4x jika `absen_4x_aktif = 1`).
  - Akumulasi telat bulanan & sanksi pulang cepat tanpa izin (`1 poin`) berlaku sama dengan Staff Kantor.

---

## 2. Denda Kolektif Tim Warehouse (`DENDA-WHS`)

- Temuan kesalahan tim warehouse diakumulasi dalam 1 bulan dan dibagi rata ke seluruh anggota tim yang terlibat:
  `denda_per_orang = ((jumlah_temuan − toleransi) × nominal_denda) ÷ jumlah_anggota`
- **Parameter Default (`DENDA-WHS`)**:
  - **Toleransi**: `1 temuan` per insiden/periode
  - **Nominal Denda**: `Rp 30.000` per temuan melewati toleransi

---

## 3. Pelanggaran Khusus Warehouse (`master_pelanggaran`)

| Kode | Nama Pelanggaran | Default Poin | Nilai Rupiah |
| :--- | :--- | :---: | :---: |
| `WH-SALAH-PACK` | Salah Packing / Item Pesanan Tidak Sesuai | `2` | `Rp 10.000` |
| `WH-STOK-SELISIH` | Selisih Stok Opname / Barang Hilang | `2` | `Rp 10.000` |
| `WH-TELAT-KIRIM` | Keterlambatan Serah Terima Resi / Ekspedisi | `1` | `Rp 5.000` |
| `WH-AREA-KOTOR` | Area Gudang / Meja Packing Tidak Rapi | `1` | `Rp 5.000` |

---

## 4. Penggajian & KPI

- **Skema Gaji**: Bulanan (`Gaji Pokok + Tunjangan − Potongan Absen − Poin − Denda Kolektif Warehouse`).
- **KPI**: Mengikuti template masing-masing jabatan Warehouse (Admin Gudang, SPV Warehouse, Checker, QC, Helper Bahan, Helper Packing) dengan rumus target maksimal untuk metrik defect/kesalahan.
