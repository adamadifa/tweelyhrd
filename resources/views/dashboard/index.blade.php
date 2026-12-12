@extends('layouts.app')
@section('titlepage', 'Dashboard')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- ================= 1. PAGE HEADER ================= -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="layout-grid" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Dashboard HRD</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Ringkasan operasional absensi, Host Live, Negative Point, dan KPI CV Tweely Jaya Group
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <span class="font-bold text-slate-800 flex items-center gap-1">
                    <i data-lucide="home" class="w-3.5 h-3.5"></i>
                    <span>Dashboard</span>
                </span>
            </nav>
        </div>
    </div>

    <!-- ================= 2. STATISTIC CARDS STRIP (V2 EXACT) ================= -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs hover:shadow-md transition duration-200"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15 relative z-10">
            <div class="p-3 sm:p-3.5 flex items-center justify-between group">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Karyawan</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">{{ $totalKaryawan }}</span>
                    <span class="text-[10px] text-white/55 block">Staff Kantor &amp; Content Creator</span>
                </div>
                <div class="shrink-0 pl-2 text-white/[0.14] group-hover:text-white/[0.22] transition">
                    <i data-lucide="users" class="w-9 h-9"></i>
                </div>
            </div>

            <div class="p-3 sm:p-3.5 flex items-center justify-between group">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Host Live Aktif</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">{{ $totalHostLive }}</span>
                    <span class="text-[10px] text-white/55 block">{{ $totalShifts }} Shift / Hari (Shopee &amp; TikTok)</span>
                </div>
                <div class="shrink-0 pl-2 text-white/[0.14] group-hover:text-white/[0.22] transition">
                    <i data-lucide="radio" class="w-9 h-9"></i>
                </div>
            </div>

            <div class="p-3 sm:p-3.5 flex items-center justify-between group">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Negative Point</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">0</span>
                    <span class="text-[10px] text-white/55 block">1 Poin = Rp 5.000</span>
                </div>
                <div class="shrink-0 pl-2 text-white/[0.14] group-hover:text-white/[0.22] transition">
                    <i data-lucide="alert-triangle" class="w-9 h-9"></i>
                </div>
            </div>

            <div class="p-3 sm:p-3.5 flex items-center justify-between group">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Jabatan SOP</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">{{ $totalJabatan }}</span>
                    <span class="text-[10px] text-white/55 block">{{ $totalRoles }} Role Sistem Aktif</span>
                </div>
                <div class="shrink-0 pl-2 text-white/[0.14] group-hover:text-white/[0.22] transition">
                    <i data-lucide="shield-check" class="w-9 h-9"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= 3. ROADMAP TABLE (V2 EXACT) ================= -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="3" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="layers" class="w-3.5 h-3.5 text-white/80"></i>
                                    <span class="text-xs font-bold">Progres Pondasi Project</span>
                                </div>
                                <span class="text-[11px] font-semibold text-white/80 font-mono-num">Acuan: SOP TWEELYFORBAG</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 w-28">Fase</th>
                        <th class="py-2 px-3">Cakupan Modul</th>
                        <th class="py-2 px-3 text-center w-40">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-1.5 px-3 font-bold text-slate-800">Fase 0</td>
                        <td class="py-1.5 px-3 font-medium text-slate-700">Init Laravel 13, Layout V2 (Standar Presensigpsv2), Auth &amp; Role Seeder</td>
                        <td class="py-1.5 px-3 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold text-[11px]">Selesai</span>
                        </td>
                    </tr>
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-1.5 px-3 font-bold text-slate-800">Fase 1</td>
                        <td class="py-1.5 px-3 font-medium text-slate-700">Master Data, 20 Jabatan, Shift Host 1–6 &amp; Tarif Khusus, Kalender, Absensi, Izin/Cuti, Pinjaman</td>
                        <td class="py-1.5 px-3 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-bold text-[11px]">Berikutnya</span>
                        </td>
                    </tr>
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-1.5 px-3 font-bold text-slate-800">Fase 2</td>
                        <td class="py-1.5 px-3 font-medium text-slate-700">Negative Point, Potongan Kolektif Warehouse, Payroll &amp; Slip Gaji PDF</td>
                        <td class="py-1.5 px-3 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-bold text-[11px]">Tunggu Klarifikasi</span>
                        </td>
                    </tr>
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-1.5 px-3 font-bold text-slate-800">Fase 3</td>
                        <td class="py-1.5 px-3 font-medium text-slate-700">Laporan Sesi Live, Bonus Konten/GA, KPI Engine 20 Jabatan</td>
                        <td class="py-1.5 px-3 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-bold text-[11px]">Tunggu Klarifikasi</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
