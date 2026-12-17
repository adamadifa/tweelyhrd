@extends('layouts.app')
@section('titlepage', 'Pengaturan Perusahaan')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full max-w-4xl mx-auto space-y-3.5">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="settings" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Pengaturan Perusahaan</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Identitas perusahaan, nilai 1 poin SOP, batas telat KPI, dan penandatangan slip gaji</p>
        </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200/80 p-5 shadow-2xs">
        <form action="{{ route('pengaturan.update') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf @method('PUT')
            <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-3.5 flex flex-col sm:flex-row sm:items-center gap-3.5">
                <div class="w-16 h-16 rounded-xl bg-white border border-slate-200/80 flex items-center justify-center shrink-0 overflow-hidden shadow-2xs">
                    <img id="logoPreviewImg"
                         src="{{ $setting->logo ? asset('storage/' . $setting->logo) : asset('logo.png') }}"
                         alt="Logo"
                         class="w-14 h-14 object-contain">
                </div>
                <div class="flex-1 min-w-0 space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-700 mb-0">Logo Perusahaan</label>
                    <input type="file" name="logo" id="logoFileInput" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                           class="block w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-pink-50 file:text-pink-700 hover:file:bg-pink-100 border border-slate-200 rounded-lg cursor-pointer bg-white">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[10.5px] text-slate-400">Format PNG/JPG/WEBP/SVG, maks. 2 MB.</span>
                        @if($setting->logo)
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_logo" value="1" class="w-3.5 h-3.5 rounded border-slate-300 text-rose-600">
                                <span>Hapus logo saat simpan</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Aplikasi <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="app-window" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_aplikasi" value="{{ old('nama_aplikasi', $setting->nama_aplikasi) }}" data-required="Nama aplikasi wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                    </div>
                </div>
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Perusahaan <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_perusahaan" value="{{ old('nama_perusahaan', $setting->nama_perusahaan) }}" data-required="Nama perusahaan wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                    </div>
                </div>
            </div>

            <div class="field-group">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Alamat Perusahaan</label>
                <textarea name="alamat" rows="2" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200">{{ old('alamat', $setting->alamat) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nilai 1 Negative Point (Rp)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="coins" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nilai_per_poin" value="{{ old('nilai_per_poin', $setting->nilai_per_poin) }}" data-required="Nilai poin wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200">
                    </div>
                </div>
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Batas Telat KPI (Menit/Bln)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                        <input type="number" name="batas_telat_kpi_menit" value="{{ old('batas_telat_kpi_menit', $setting->batas_telat_kpi_menit) }}" data-required="Batas telat KPI wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200">
                    </div>
                </div>
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Warna Tema 1</label>
                    <input type="color" name="theme_color_1" value="{{ old('theme_color_1', $setting->theme_color_1) }}" class="w-full h-[36px] p-1 rounded-lg border border-slate-200">
                </div>
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Warna Tema 2</label>
                    <input type="color" name="theme_color_2" value="{{ old('theme_color_2', $setting->theme_color_2) }}" class="w-full h-[36px] p-1 rounded-lg border border-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Penandatangan Owner</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user-check" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_owner" value="{{ old('nama_owner', $setting->nama_owner) }}" data-required="Nama Owner wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200">
                    </div>
                </div>
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Penandatangan CEO</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user-check" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_ceo" value="{{ old('nama_ceo', $setting->nama_ceo) }}" data-required="Nama CEO wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200">
                    </div>
                </div>
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Penandatangan HRD</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user-check" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_hrd" value="{{ old('nama_hrd', $setting->nama_hrd) }}" data-required="Nama HRD wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200">
                    </div>
                </div>
            </div>

            <div class="pt-3 flex justify-end border-t border-slate-100">
                <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Pengaturan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- RESET DATA SISTEM (GO-LIVE) -->
    <div class="rounded-xl bg-white border border-rose-200/80 p-5 shadow-2xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-rose-50 border border-rose-200/80 text-rose-600 flex items-center justify-center shrink-0">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 mb-0">Reset Data Sistem (Persiapan Go-Live)</h3>
                    <p class="text-[11.5px] text-slate-500 mt-0.5 mb-0">
                        Hapus semua data dummy/transaksi &amp; karyawan, sambil mempertahankan akun <strong>HRD / Owner / Super Admin</strong> dan seluruh master default.
                    </p>
                </div>
            </div>
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalResetData"
                    class="shrink-0 h-[34px] px-4 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                <span>Reset Data</span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-[11px]">
            <div class="rounded-lg bg-emerald-50/70 border border-emerald-200/70 p-3">
                <div class="font-extrabold text-emerald-800 mb-1 flex items-center gap-1.5">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i><span>Data yang Dipertahankan</span>
                </div>
                <ul class="text-emerald-900/85 space-y-0.5 pl-4 list-disc mb-0">
                    <li>Akun user role <strong>HRD</strong>, <strong>Owner</strong> &amp; <strong>Super Admin</strong></li>
                    <li>Roles &amp; Permissions, Pengaturan Perusahaan &amp; Logo</li>
                    <li>Kategori Kerja SOP, Divisi, Jabatan, Cabang</li>
                    <li>Jam Kerja, Host Shift, Platform, Cuti, Tunjangan, Pelanggaran</li>
                    <li>Aturan Kebijakan, Keterlambatan, Kompensasi (FYP/Likes/Konten), Template KPI</li>
                </ul>
            </div>
            <div class="rounded-lg bg-rose-50/70 border border-rose-200/70 p-3">
                <div class="font-extrabold text-rose-800 mb-1 flex items-center gap-1.5">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i><span>Data yang Dihapus Permanen</span>
                </div>
                <ul class="text-rose-900/85 space-y-0.5 pl-4 list-disc mb-0">
                    <li>Semua data Karyawan, Gaji Pokok &amp; akun login selain HRD/Owner</li>
                    <li>Jadwal Kerja, Jadwal Host, Presensi &amp; Sesi Live</li>
                    <li>Laporan Penjualan Host, Konten/Bonus FYP/Likes/Tip GA</li>
                    <li>Ajuan Izin, Kalender Libur/Larangan, Penilaian KPI</li>
                    <li>Poin Negatif, Denda Warehouse, Pinjaman/Kasbon &amp; Slip Gaji Payroll</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI RESET DATA -->
<div class="modal fade" id="modalResetData" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <div class="modal-content border border-rose-200 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-rose-50 border-b border-rose-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-rose-600 text-white">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-rose-950 mb-0">Konfirmasi Reset Data</h5>
                        <p class="text-[11px] text-rose-700 mb-0">Tindakan ini tidak dapat dibatalkan</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-rose-400 hover:bg-rose-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('pengaturan.reset-data') }}" method="POST" class="space-y-3.5">
                    @csrf
                    <p class="text-xs text-slate-600 leading-relaxed mb-0">
                        Semua data karyawan, presensi, jadwal, konten, pinjaman, poin negatif, KPI, dan payroll akan dihapus permanen. Hanya akun <strong>HRD, Owner, Super Admin</strong> dan master/aturan default yang dipertahankan.
                    </p>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Ketik <code class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-mono">RESET DATA</code> untuk konfirmasi</label>
                        <input type="text" name="confirm_text" required placeholder="RESET DATA" autocomplete="off"
                               class="w-full h-[36px] px-3 text-xs font-mono font-bold rounded-lg border border-slate-300 focus:border-rose-500 focus:outline-none">
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i><span>Ya, Reset Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    document.getElementById('logoFileInput')?.addEventListener('change', function (e) {
        const file = e.target.files?.[0];
        const img = document.getElementById('logoPreviewImg');
        const icon = document.getElementById('logoPreviewIcon');
        if (!file || !img) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            img.src = ev.target.result;
            img.classList.remove('hidden');
            icon?.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });
</script>
@endpush
