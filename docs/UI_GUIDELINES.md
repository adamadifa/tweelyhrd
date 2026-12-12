# Aturan Desain & UI Guidelines (Standar V2 `presensigpsv2`)

Seluruh halaman admin di **`tweelyhrd`** wajib mengikuti aturan styling **V2** dari `presensigpsv2` secara persis agar tampilan, jarak (*spacing*), interaksi form, dan validasi seragam di semua modul.

> **Tema Default Tweely:**
> `--theme-color-1: #C2185B` · `--theme-color-2: #880E4F` (di-inject global melalui `$general_setting`).
> Gunakan `lucide` (`<i data-lucide="...">`) sebagai ikon utama dan panggil `if (window.lucide) window.lucide.createIcons();` setelah render AJAX/modal.

---

## 1. Jarak & Struktur Menu Sidebar (`layouts/sidebar.blade.php`)

- **Container Sidebar (`#v2Sidebar`)**:
  - Lebar `w-64`, gradient `linear-gradient(180deg, $tc1 0%, $tc2 100%)`, `text-white`.
  - Top Logo Header: `h-[70px] min-h-[70px] px-5 border-b border-white/[0.08]`.
- **Container Navigasi (`#sidebarNavContainer`)**:
  - Class wajib: `flex-1 min-h-0 overflow-y-auto px-3 py-2.5 space-y-3 relative z-10`.
- **User Info Card** (di atas menu):
  - `px-2.5 py-2 rounded-xl bg-white/[0.06] border border-white/10 flex items-center justify-between gap-2.5`.
  - Avatar: `w-9 h-9 rounded-lg bg-white/15 border border-white/20`.
- **Divider**:
  - `<div class="h-px bg-gradient-to-r from-transparent via-white/20 to-transparent mx-2"></div>`
- **Judul Grup Menu**:
  - `<span class="text-[10px] font-bold uppercase tracking-wider text-white/50 px-2 block mb-1">NAMA GRUP</span>`
- **List Item dalam Grup**:
  - Wrapper: `<div class="space-y-0.5">`
  - Link / Button Level 1:
    `w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 group`
    - **Aktif (link)**: `bg-white/20 text-white font-semibold shadow-xs`
    - **Terbuka (dropdown)**: `bg-white/15 text-white font-semibold`
    - **Normal**: `text-white/80 hover:bg-white/10 hover:text-white font-medium`
    - **Ikon Level 1**: `w-4 h-4` (`text-white` jika aktif, `text-white/70 group-hover:text-white` jika normal), jarak teks `gap-2.5`.
    - **Chevron Dropdown**: `w-3.5 h-3.5 text-white/60 transition-transform duration-200`, rotasi `rotate-180` saat `open`.
- **Submenu Tree (`sidebar-tree-container`)**:
  - Class: `sidebar-tree-container space-y-0.5` (`margin-left: 1.15rem; padding-left: 1rem; margin-top: 0.1rem; margin-bottom: 0.2rem;`).
  - Tiap item dibungkus `<div class="sidebar-tree-branch">` (`min-height: 26px`).
  - Link Level 2:
    `w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150`
    - **Aktif**: `bg-white/20 text-white font-semibold` + `<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>`
    - **Normal**: `text-white/75 hover:text-white hover:bg-white/10 font-medium`

---

## 2. Struktur Halaman Standar (`space-y-3.5`)

Setiap halaman modul dibungkus `<div class="w-full space-y-3.5" x-data="{ viewMode: 'list' }">` dengan urutan blok:
1. **Page Header** (Judul + Deskripsi di kiri; Breadcrumb + Tombol Aksi di kanan)
2. **Statistic Cards Strip**
3. **Filter Toolbar & View Switcher** (`Kartu` / `Tabel`)
4. **List Data** (Grid Cards View + Table View)
5. **Universal Modal** (Create / Edit via AJAX)

### Page Header & Tombol Aksi
- Judul: `<h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">` + `<i data-lucide="..." class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>`.
- Subjudul: `<p class="text-xs text-slate-500 mt-0.5">...</p>`.
- Breadcrumb: `<nav class="flex items-center text-xs text-slate-400 font-medium">` dengan separator `<span class="mx-2 text-slate-300">/</span>`.
- **Tombol Primary**:
  `inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90` dengan `style="background: linear-gradient(135deg, $themeColor1, $themeColor2);"`.
- **Tombol Secondary** (Export, Import, dll):
  `inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95`.

---

## 3. Styling Statistic Card

### A. Statistic Cards Strip (Untuk Halaman List Data)
Menggunakan **1 strip gradient menyatu** (bukan card terpisah-pisah):
```html
<div class="relative overflow-hidden rounded-xl text-white shadow-xs hover:shadow-md transition duration-200"
     style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
    <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15 relative z-10">
        <div class="p-3 sm:p-3.5 flex items-center justify-between group">
            <div class="space-y-0.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">LABEL STAT</span>
                <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">0</span>
                <span class="text-[10px] text-white/55 block">Keterangan singkat</span>
            </div>
            <div class="shrink-0 pl-2 text-white/[0.14] group-hover:text-white/[0.22] transition">
                <i data-lucide="users" class="w-9 h-9"></i>
            </div>
        </div>
    </div>
</div>
```
- Jika 4–5 metrik, ubah `grid-cols-2 lg:grid-cols-4` atau `lg:grid-cols-5`.

### B. Statistic Card Putih (Khusus Dashboard)
- `bg-white rounded-xl p-3.5 sm:p-4 border border-slate-200/80 shadow-2xs flex items-center justify-between`.
- Angka: `text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight font-mono-num`.

---

## 4. Filter Toolbar & Switcher Kartu/Tabel

Aturan wajib Filter Toolbar: **NO-LABEL, `h-[34px]`, `rounded-lg`, LUCIDE ICON PREFIX** pada semua `<input>` dan `<select>`:
- Container: `rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5`.
- Grid wajib memaksimalkan lebar penuh (`w-full`): `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center` (total `col-span` = 12).
- Setiap Input & Select Filter wajib dibungkus `<div class="relative">` dengan ikon kiri `pl-2.5`.
- Semua `<select>` di filter dan form wajib memakai class `select2` (otomatis terinisialisasi `width: 100%`, `theme: 'v2'`, `dropdownParent` modal otomatis).
  - Input / Select class: `w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition`.
- Tombol Cari: `h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90` (`background-color: $themeColor1`).
- Tombol Reset (muncul saat filter aktif): `h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center` (`data-lucide="rotate-ccw"`).
- Baris Info & Switcher di bawah form (`pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs`):
  - Switcher container: `flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80`.
  - Tombol `Kartu` (`viewMode === 'list'`) & `Tabel` (`viewMode === 'table'`): `flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer`.

---

## 5. Styling List Data: Grid Cards View (`x-show="viewMode === 'list'"`)

- Grid: `grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3`
- Card item: `bg-white border border-slate-200/80 rounded-xl p-3 sm:p-3.5 shadow-2xs hover:shadow-xs transition-all duration-200 group flex flex-col justify-between`
- Header card (`pb-2 mb-2.5 border-b border-slate-100 flex items-center justify-between gap-2`):
  - Kiri: Badge kode (`px-2 py-0.5 rounded-md text-[11px] font-black uppercase tracking-wider text-white font-mono-num` dengan gradient tema) + nomor `#1` (`text-[11px] font-bold text-slate-400 font-mono-num`).
  - Kanan: Tombol aksi kecil `w-6 h-6 rounded-md`:
    - Edit: `bg-amber-50 hover:bg-amber-100 text-amber-600` (`w-3 h-3`)
    - Hapus: `bg-rose-50 hover:bg-rose-100 text-rose-600` (`w-3 h-3`)
- Body card: ikon kotak `w-9 h-9 rounded-lg bg-slate-50 border border-slate-200/80` + judul `text-xs sm:text-sm font-bold text-slate-800 truncate`.
- Footer card (`mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs`): info ringkas kiri + link aksi kanan.
- Empty state: `col-span-full py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs`.

---

## 6. Styling List Data: Table View (`x-show="viewMode === 'table'"`)

- Wrapper: `rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden`
- Table: `w-full text-left border-collapse whitespace-nowrap`
- **2 Baris `<thead>` Wajib**:
  1. Baris judul tabel: `<tr class="text-white" style="background-color: {{ $themeColor1 }};">` → `th colspan="N" class="px-3.5 py-2"` berisi ikon + judul `text-xs font-bold` di kiri, dan `Total: X Data` (`text-[11px] font-semibold text-white/80 font-mono-num`) di kanan.
  2. Baris kolom header: `<tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">` → `th class="py-2 px-3"`.
- **Body (`tbody`)**:
  - `divide-y divide-slate-100 text-xs`
  - Baris: `<tr class="hover:bg-slate-50/80 transition-colors">`
  - Sel: `py-1.5 px-3` (padat/compact), nomor urut `text-center font-mono-num text-slate-500`.
  - Tombol aksi di kolom Aksi identik dengan card (`w-6 h-6 rounded-md`, amber edit, rose delete).

---

## 7. Styling Modal & Form

### Modal Wrapper
- `<div class="modal fade" id="..." tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">`
- `<div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">`
- Header: `px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between` dengan ikon kotak `w-8 h-8 rounded-lg text-white` (gradient tema), judul `text-sm sm:text-base font-bold text-slate-900`, subjudul `text-[11px] text-slate-500`.
- Body: `modal-body p-5 bg-white`.

### Form Elements (`.field-group`)
- Form: `class="space-y-3 v2-validate" novalidate`
- Banner Info (opsional di atas form): `rounded-lg border border-blue-200 bg-blue-50/80 px-3 py-2.5 text-xs text-blue-700 flex items-start gap-2.5`.
- Tiap field wajib dibungkus `<div class="field-group">`:
  - **Label**: `block text-[11px] font-bold text-slate-700 mb-1` + `<span class="text-rose-500">*</span>` jika wajib.
  - **ATURAN WAJIB IKON KIRI**: **Setiap `<input>` dan `<select>` (baik di halaman maupun di dalam modal, termasuk tab Aturan Dinamis SOP) WAJIB memiliki ikon Lucide di sisi kiri (`pl-8 pr-3`)**. Dilarang membuat input/select polos (`px-3`) tanpa ikon kiri.
  - **Input Tanggal**: wajib pakai `type="text"` + class `flatpickr-date` (bukan `type="date"` bawaan browser) dengan ikon kiri `calendar` (`pl-8`).
  - **Input & Select dengan ikon kiri**:
    - Wrapper `relative`, ikon `<div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="..." class="w-3.5 h-3.5"></i></div>`
    - Input class: `w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition`
    - Select class: `select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200` (saat edit/reset via JS, panggil `.trigger('change')`).
    - *(Untuk kode/angka tambahkan `font-mono-num uppercase tracking-wider`)*
  - **Helper text / counter** di bawah input: `flex justify-between items-center text-[10.5px] text-slate-400 mt-1`.
- **Footer Tombol Aksi Form**:
  - `pt-3 flex items-center justify-end gap-2 border-t border-slate-100`
  - Batal: `h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold transition cursor-pointer`
  - Simpan: `h-[34px] px-4 text-xs font-bold text-white rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 transition cursor-pointer` dengan ikon `<i data-lucide="save" class="w-3.5 h-3.5"></i>`.

---

## 8. Aturan Validasi Form

### A. Validasi Client-Side (Di dalam Form Modal / Halaman)
Gunakan atribut `novalidate` pada `<form>` dan fungsi standar `setErr` / `clearErr`:
```js
function clearErr(el) {
    $(el).removeClass('border-rose-500 ring-2 ring-rose-500/20');
    $(el).closest('.field-group').find('.field-error-msg').remove();
}

function setErr(el, msg) {
    $(el).addClass('border-rose-500 ring-2 ring-rose-500/20');
    const $g = $(el).closest('.field-group');
    $g.find('.field-error-msg').remove();
    $g.append(`<p class="field-error-msg text-[11px] font-semibold text-rose-500 mt-1 mb-0">${msg}</p>`);
}
```
- Bersihkan error otomatis saat user mengetik/memilih (`input` / `change`).
- Saat submit invalid: panggil `e.preventDefault()`, fokus ke `firstErr.focus()`.
- Saat submit valid: disable tombol submit & ubah teks menjadi spinner + `Menyimpan...` agar tidak double-submit.

### B. Validasi Server-Side (Laravel)
- Untuk form non-AJAX: tampilkan `@error('field')` di dalam `.field-group` menggunakan class sama persis:
  `<p class="field-error-msg text-[11px] font-semibold text-rose-500 mt-1 mb-0">{{ $message }}</p>`
  dan tambahkan `border-rose-500 ring-2 ring-rose-500/20` pada input.
- Untuk feedback global (sukses/gagal/validasi): otomatis ditangani oleh **Toast Engine V2** (`session('success')`, `session('error')`, `$errors->any()`) di `layouts/app.blade.php`.
- Konfirmasi hapus data: wajib gunakan **SweetAlert2** sebelum submit form `DELETE`.
