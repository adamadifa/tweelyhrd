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
        <form action="{{ route('pengaturan.update') }}" method="POST" class="space-y-3">
            @csrf @method('PUT')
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
</div>
@endsection
