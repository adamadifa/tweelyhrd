@extends('layouts.app')
@section('titlepage', 'Laporan Live, Konten & GA Host')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ activeTab: '{{ $tab }}', viewMode: 'list' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="video" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Laporan Live, Konten &amp; GA</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Tarif aktif SOP: Insentif <strong class="font-mono-num">Rp {{ number_format($ratePcs, 0, ',', '.') }}/pcs</strong> · Konten <strong class="font-mono-num">Rp {{ number_format($rateKonten, 0, ',', '.') }}</strong> · Tip GA <strong class="font-mono-num">Rp {{ number_format($rateGa, 0, ',', '.') }}</strong>
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Host Live</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Laporan &amp; Bonus</span>
            </nav>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAturFyp"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span>Atur Tier FYP</span>
                </button>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalSyncFyp"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Generate FYP (By Link)</span>
                </button>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAddKonten"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                    <span>Input Konten / FYP / GA</span>
                </button>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAddReport"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Input Laporan Live</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Qty Efektif ({{ $periodeLabel }})</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ number_format($stats['total_qty'], 0, ',', '.') }} pcs</span>
                    <span class="text-[10px] text-white/60 block">Penjualan sesi disetujui</span>
                </div>
                <i data-lucide="shopping-bag" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Tap Layar</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ number_format($stats['total_tap'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">Target 25.000 / shift</span>
                </div>
                <i data-lucide="mouse-pointer-click" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Menunggu Approval</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['pending_count'] }} Laporan</span>
                    <span class="text-[10px] text-white/60 block">Perlu cek Leader/HRD</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Bonus Konten / GA</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_bonus_konten_ga'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">Konten, FYP &amp; Tip GA</span>
                </div>
                <i data-lucide="gift" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. TABS & FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80 gap-0.5">
            <button type="button" @click="activeTab = 'laporan'" :class="activeTab === 'laporan' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                    :style="activeTab === 'laporan' ? 'background-color: {{ $themeColor1 }};' : ''"
                    class="px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1.5 transition cursor-pointer">
                <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i><span>Laporan Sesi Live</span>
            </button>
            <button type="button" @click="activeTab = 'konten'" :class="activeTab === 'konten' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                    :style="activeTab === 'konten' ? 'background-color: {{ $themeColor1 }};' : ''"
                    class="px-3 py-1.5 rounded-lg text-xs inline-flex items-center gap-1.5 transition cursor-pointer">
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i><span>Konten, FYP, Tema &amp; Tip GA</span>
            </button>
        </div>

        <div class="flex items-center gap-2">
            <div class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
            <form action="{{ route('host-live.laporan.index') }}" method="GET" class="flex flex-wrap items-center gap-1.5">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="tanggal_dari" value="{{ $tanggalDari }}" class="flatpickr-date w-[132px] h-[34px] pl-8 pr-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white cursor-pointer" title="Tanggal Dari">
                </div>
                <span class="text-xs font-bold text-slate-400">–</span>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="tanggal_sampai" value="{{ $tanggalSampai }}" class="flatpickr-date w-[132px] h-[34px] pl-8 pr-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white cursor-pointer" title="Tanggal Sampai">
                </div>
                <div class="relative min-w-[165px]">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                    <select name="karyawan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white">
                        <option value="">-- Semua Host --</option>
                        @foreach($hostFilterList as $hf)
                            <option value="{{ $hf->id }}" @selected((string) $karyawanId === (string) $hf->id)>{{ $hf->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="h-[34px] px-3.5 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background-color: {{ $themeColor1 }};">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Filter</span>
                </button>
                @if($karyawanId !== '' || $tanggalDari !== now()->startOfMonth()->toDateString() || $tanggalSampai !== now()->endOfMonth()->toDateString())
                    <a href="{{ route('host-live.laporan.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </form>
        </div>
    </div>

    <!-- TAB 1: LAPORAN SESI LIVE (CARD LIST) -->
    <div x-show="activeTab === 'laporan' && viewMode === 'list'" class="space-y-2">
        @forelse($reports as $r)
            @php
                $nama = $r->karyawan->nama_lengkap ?? '-';
                $initials = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
            @endphp
            <div class="bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-xs border border-slate-200/80 bg-slate-50" style="color: {{ $themeColor1 }};">
                            {{ $initials ?: 'H' }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $nama }}</h3>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $r->platform === 'tiktok' ? 'bg-slate-900 text-white' : 'bg-orange-50 text-orange-700 border border-orange-200/70' }}">{{ $r->platform }}</span>
                                @if($r->is_cohost)
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">Co-Host</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 mb-0 flex items-center gap-1.5 font-mono-num">
                                <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                                <span>{{ $r->tanggal->format('d M Y') }}</span>
                                @if($r->screenshot)
                                    <span class="text-slate-300">&bull;</span>
                                    <button type="button"
                                            class="text-sky-600 font-semibold hover:underline font-sans cursor-pointer inline-flex items-center gap-1 btnPreviewBukti"
                                            data-img="{{ asset('storage/' . $r->screenshot) }}"
                                            data-nama="{{ $r->karyawan->nama_lengkap ?? '-' }}"
                                            data-info="{{ strtoupper($r->platform) }} · {{ $r->tanggal->format('d M Y') }} · {{ number_format($r->qty_terjual, 0) }} qty / {{ number_format($r->tap_layar) }} tap">
                                        <i data-lucide="image" class="w-3 h-3"></i><span>Lihat Bukti</span>
                                    </button>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Penjualan</span>
                        <div class="flex items-center gap-2 text-xs font-mono-num">
                            <span class="font-extrabold text-slate-900">{{ number_format($r->qty_efektif, 0) }} pcs efektif</span>
                            @if((float) $r->qty_efektif !== (float) $r->qty_terjual)
                                <span class="text-[10.5px] text-slate-400">(asal {{ number_format($r->qty_terjual) }})</span>
                            @endif
                        </div>
                    </div>

                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tap Layar</span>
                        <div class="flex items-center gap-1.5 text-xs font-mono-num font-bold text-slate-700">
                            <i data-lucide="mouse-pointer-click" class="w-3.5 h-3.5 text-slate-400"></i>
                            <span>{{ number_format($r->tap_layar) }} likes</span>
                        </div>
                    </div>

                    <div class="lg:col-span-2 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-between lg:justify-end gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold border {{ $r->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : ($r->status === 'ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200/70' : 'bg-amber-50 text-amber-700 border-amber-200/70') }}">
                            {{ ucfirst($r->status) }}
                        </span>
                        <div class="flex items-center gap-1">
                            <button type="button"
                                    class="w-7 h-7 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-600 border border-sky-200/60 flex items-center justify-center cursor-pointer btnEditReport"
                                    data-id="{{ $r->id }}"
                                    data-karyawan="{{ $r->karyawan_id }}"
                                    data-tanggal="{{ $r->tanggal->format('Y-m-d') }}"
                                    data-platform="{{ $r->platform }}"
                                    data-qty="{{ $r->qty_terjual }}"
                                    data-tap="{{ $r->tap_layar }}"
                                    data-cohost="{{ $r->is_cohost ? 1 : 0 }}"
                                    title="Edit Hasil Laporan">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                            @if($r->status === 'pending')
                                <form action="{{ route('host-live.laporan.approve', $r) }}" method="POST" class="inline-flex m-0 p-0">@csrf<button type="submit" class="w-7 h-7 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border border-emerald-200/60 flex items-center justify-center cursor-pointer" title="Setujui"><i data-lucide="check" class="w-3.5 h-3.5"></i></button></form>
                                <form action="{{ route('host-live.laporan.reject', $r) }}" method="POST" class="inline-flex m-0 p-0">@csrf<button type="submit" class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center cursor-pointer" title="Tolak"><i data-lucide="x" class="w-3.5 h-3.5"></i></button></form>
                            @else
                                <form action="{{ route('host-live.laporan.cancel', $r) }}" method="POST" class="inline-flex m-0 p-0">@csrf<button type="submit" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200/80 flex items-center justify-center cursor-pointer" title="Batalkan Persetujuan"><i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i></button></form>
                            @endif
                            <form action="{{ route('host-live.laporan.destroy', $r) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')<button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button></form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="video" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada laporan sesi live</h4>
                <p class="text-xs text-slate-400 mt-0.5">Tidak ada laporan live pada periode {{ $periodeLabel }}.</p>
            </div>
        @endforelse
    </div>

    <!-- TAB 1: LAPORAN SESI LIVE (TABLE) -->
    <div x-show="activeTab === 'laporan' && viewMode === 'table'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="9" class="px-3.5 py-2"><span class="text-xs font-bold flex items-center gap-2"><i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i> Laporan Sesi Live ({{ $periodeLabel }})</span></th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Host Live</th>
                        <th class="py-2 px-3 text-center">Platform</th>
                        <th class="py-2 px-3 text-right">Qty Terjual</th>
                        <th class="py-2 px-3 text-right">Qty Efektif</th>
                        <th class="py-2 px-3 text-right">Tap Layar</th>
                        <th class="py-2 px-3 text-center">Bukti</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($reports as $r)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num">{{ $r->tanggal->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">
                                {{ $r->karyawan->nama_lengkap ?? '-' }}
                                @if($r->is_cohost)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">Co-Host (÷2)</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-center uppercase font-bold">{{ $r->platform }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num">{{ number_format($r->qty_terjual) }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-slate-900">{{ number_format($r->qty_efektif, 1) }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num">{{ number_format($r->tap_layar) }}</td>
                            <td class="py-1.5 px-3 text-center">
                                @if($r->screenshot)
                                    <button type="button"
                                            class="text-blue-600 font-bold hover:underline cursor-pointer btnPreviewBukti"
                                            data-img="{{ asset('storage/' . $r->screenshot) }}"
                                            data-nama="{{ $r->karyawan->nama_lengkap ?? '-' }}"
                                            data-info="{{ strtoupper($r->platform) }} · {{ $r->tanggal->format('d M Y') }} · {{ number_format($r->qty_terjual, 0) }} qty / {{ number_format($r->tap_layar) }} tap">
                                        Lihat
                                    </button>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $r->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : ($r->status === 'ditolak' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ ucfirst($r->status) }}</span>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button"
                                            class="w-6 h-6 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-600 flex items-center justify-center cursor-pointer btnEditReport"
                                            data-id="{{ $r->id }}"
                                            data-karyawan="{{ $r->karyawan_id }}"
                                            data-tanggal="{{ $r->tanggal->format('Y-m-d') }}"
                                            data-platform="{{ $r->platform }}"
                                            data-qty="{{ $r->qty_terjual }}"
                                            data-tap="{{ $r->tap_layar }}"
                                            data-cohost="{{ $r->is_cohost ? 1 : 0 }}"
                                            title="Edit Hasil Laporan">
                                        <i data-lucide="pencil" class="w-3 h-3"></i>
                                    </button>
                                    @if($r->status === 'pending')
                                        <form action="{{ route('host-live.laporan.approve', $r) }}" method="POST" class="inline-flex m-0 p-0">@csrf<button type="submit" class="w-6 h-6 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-600 flex items-center justify-center cursor-pointer" title="Setujui"><i data-lucide="check" class="w-3 h-3"></i></button></form>
                                        <form action="{{ route('host-live.laporan.reject', $r) }}" method="POST" class="inline-flex m-0 p-0">@csrf<button type="submit" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer" title="Tolak"><i data-lucide="x" class="w-3 h-3"></i></button></form>
                                    @else
                                        <form action="{{ route('host-live.laporan.cancel', $r) }}" method="POST" class="inline-flex m-0 p-0">@csrf<button type="submit" class="w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer" title="Batalkan Persetujuan"><i data-lucide="rotate-ccw" class="w-3 h-3"></i></button></form>
                                    @endif
                                    <form action="{{ route('host-live.laporan.destroy', $r) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')<button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-slate-400 text-xs">Belum ada laporan sesi live pada periode {{ $periodeLabel }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: KONTEN, FYP, TEMA & TIP GA (CARD LIST) -->
    <div x-show="activeTab === 'konten' && viewMode === 'list'" class="space-y-2" style="display: none;">
        @forelse($kontenRecords as $kr)
            @php
                $nama = $kr->karyawan->nama_lengkap ?? '-';
                $initials = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
            @endphp
            <div class="bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-xs border border-slate-200/80 bg-slate-50" style="color: {{ $themeColor1 }};">
                            {{ $initials ?: 'K' }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $nama }}</h3>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">{{ str_replace('_', ' ', $kr->jenis) }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 mb-0 flex items-center gap-1.5 font-mono-num">
                                <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                                <span>{{ $kr->tanggal->format('d M Y') }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="lg:col-span-4 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[11px] font-semibold text-slate-700 font-mono-num">Qty: {{ $kr->jumlah }} · Views: {{ number_format($kr->views) }}</span>
                            @if($kr->platform)
                                <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[9.5px] font-bold uppercase">{{ $kr->platform }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="text-[11px] text-slate-500 truncate">{{ $kr->judul_atau_link ?: '-' }}</span>
                            @if($kr->link_konten)
                                <a href="{{ $kr->link_konten }}" target="_blank" rel="noopener noreferrer" class="shrink-0 inline-flex items-center gap-0.5 text-[10.5px] font-bold hover:underline" style="color: {{ $themeColor1 }};">
                                    <i data-lucide="external-link" class="w-3 h-3"></i><span>Link</span>
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Bonus</span>
                        <span class="text-sm font-black font-mono-num text-emerald-700">Rp {{ number_format($kr->total_nominal, 0, ',', '.') }}</span>
                    </div>
                    <div class="lg:col-span-1 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-end gap-1.5">
                        <button type="button"
                                class="btnEditKonten w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center cursor-pointer"
                                title="Edit"
                                data-id="{{ $kr->id }}"
                                data-karyawan="{{ $kr->karyawan_id }}"
                                data-tanggal="{{ $kr->tanggal->format('Y-m-d') }}"
                                data-jenis="{{ $kr->jenis }}"
                                data-jumlah="{{ $kr->jumlah }}"
                                data-views="{{ $kr->views }}"
                                data-nominal="{{ $kr->nominal_satuan }}"
                                data-judul="{{ $kr->judul_atau_link ?? '' }}"
                                data-link="{{ $kr->link_konten ?? '' }}"
                                data-platform="{{ $kr->platform ?? '' }}"
                                data-status="{{ $kr->status }}">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </button>
                        <form action="{{ route('host-live.konten.destroy', $kr) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                            <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="sparkles" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada catatan konten / FYP / Tip GA</h4>
            </div>
        @endforelse
    </div>

    <!-- TAB 2: KONTEN, FYP, TEMA & TIP GA (TABLE) -->
    <div x-show="activeTab === 'konten' && viewMode === 'table'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="8" class="px-3.5 py-2"><span class="text-xs font-bold flex items-center gap-2"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Konten, FYP, Tema &amp; Tip GA ({{ $periodeLabel }})</span></th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Karyawan</th>
                        <th class="py-2 px-3 text-center">Jenis</th>
                        <th class="py-2 px-3 text-center">Jumlah</th>
                        <th class="py-2 px-3 text-right">Views</th>
                        <th class="py-2 px-3 text-right">Total Nominal</th>
                        <th class="py-2 px-3">Judul / Link</th>
                        <th class="py-2 px-3 text-center w-16">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($kontenRecords as $kr)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num">{{ $kr->tanggal->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $kr->karyawan->nama_lengkap ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-center"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10.5px] uppercase">{{ str_replace('_', ' ', $kr->jenis) }}</span></td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold">{{ $kr->jumlah }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num">{{ number_format($kr->views) }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-emerald-700">Rp {{ number_format($kr->total_nominal, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-slate-500 max-w-xs truncate">
                                @if($kr->platform)
                                    <span class="px-1.5 py-0.2 mr-1 rounded bg-slate-100 text-slate-600 text-[9.5px] font-bold uppercase">{{ $kr->platform }}</span>
                                @endif
                                <span>{{ $kr->judul_atau_link ?? '-' }}</span>
                                @if($kr->link_konten)
                                    <a href="{{ $kr->link_konten }}" target="_blank" rel="noopener noreferrer" class="ml-1.5 inline-flex items-center gap-0.5 text-[10.5px] font-bold hover:underline" style="color: {{ $themeColor1 }};">
                                        <i data-lucide="external-link" class="w-3 h-3"></i><span>Buka</span>
                                    </a>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-center">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            class="btnEditKonten w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 inline-flex items-center justify-center cursor-pointer"
                                            title="Edit"
                                            data-id="{{ $kr->id }}"
                                            data-karyawan="{{ $kr->karyawan_id }}"
                                            data-tanggal="{{ $kr->tanggal->format('Y-m-d') }}"
                                            data-jenis="{{ $kr->jenis }}"
                                            data-jumlah="{{ $kr->jumlah }}"
                                            data-views="{{ $kr->views }}"
                                            data-nominal="{{ $kr->nominal_satuan }}"
                                            data-judul="{{ $kr->judul_atau_link ?? '' }}"
                                            data-link="{{ $kr->link_konten ?? '' }}"
                                            data-platform="{{ $kr->platform ?? '' }}"
                                            data-status="{{ $kr->status }}">
                                        <i data-lucide="pencil" class="w-3 h-3"></i>
                                    </button>
                                    <form action="{{ route('host-live.konten.destroy', $kr) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')<button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3 h-3"></i></button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400 text-xs">Belum ada catatan konten / FYP / Tip GA pada periode {{ $periodeLabel }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL LAPORAN SESI LIVE -->
<div class="modal fade" id="modalAddReport" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 660px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalReportTitle">Input Laporan Sesi Live</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Catat qty penjualan, tap layar, dan bukti screenshot live</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form id="formReport" action="{{ route('host-live.laporan.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="rep_method" value="POST">
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Host Live <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                        <select name="karyawan_id" id="rep_karyawan" data-required="Host wajib dipilih" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            @foreach($hostList as $h)<option value="{{ $h->id }}">{{ $h->nama_lengkap }}</option>@endforeach
                        </select></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="tanggal" id="rep_tanggal" value="{{ date('Y-m-d') }}" data-required="Tanggal wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Platform <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="smartphone" class="w-3.5 h-3.5"></i></div>
                            <select name="platform" id="rep_platform" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                @foreach(\App\Models\MasterPlatform::where('is_aktif', true)->orderBy('urutan')->get() as $pf)
                                    <option value="{{ $pf->kode }}">{{ $pf->nama }}</option>
                                @endforeach
                            </select></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Qty Terjual (Pcs) <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="qty_terjual" id="rep_qty" min="0" value="0" data-required="Qty wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tap Layar</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="mouse-pointer-click" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="tap_layar" id="rep_tap" min="0" value="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer"><input type="checkbox" name="is_cohost" id="rep_cohost" value="1"><span>Live Berdua / Co-Host{{ \App\Support\Policy::enabled('host_cohost_bagi_dua') ? ' (Qty efektif dibagi 2)' : '' }}</span></label>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Screenshot Bukti Live</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="image" class="w-3.5 h-3.5"></i></div>
                        <input type="file" name="screenshot" accept="image/*" class="w-full h-[36px] pl-8 pr-3 py-1.5 text-xs rounded-lg border border-slate-200"></div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KONTEN / FYP / TIP GA -->
<div class="modal fade" id="modalAddKonten" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 660px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Input Konten, Bonus FYP, Tema &amp; Tip GA</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Catat bonus keterlibatan konten, views FYP, dan giveaway</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.konten.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="platform" id="kontenPlatformInput" value="">

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Link Konten <span class="text-slate-400 font-normal">(TikTok / YouTube / IG / Shopee)</span></label>
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="link" class="w-3.5 h-3.5"></i></div>
                                <input type="url" name="link_konten" id="kontenLinkInput" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200" placeholder="https://www.tiktok.com/@.../video/...">
                            </div>
                            <button type="button" id="btnFetchKontenMeta"
                                    class="h-[36px] px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition">
                                <i data-lucide="sparkles" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                                <span id="btnFetchMetaLabel">Ambil Info</span>
                            </button>
                        </div>
                        <p id="kontenMetaStatus" class="hidden text-[11px] mt-1 mb-0"></p>
                    </div>

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Judul Konten / Tema</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="judul" id="kontenJudulInput" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200" placeholder="Otomatis terisi dari link atau ketik manual"></div>
                    </div>

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Tim yang Terlibat <span class="text-rose-500">*</span> <span class="text-slate-400 font-normal">(Bisa pilih lebih dari 1 orang)</span></label>
                        <select name="karyawan_ids[]" multiple data-required="Pilih minimal 1 anggota tim" class="select2 w-full text-xs rounded-lg border border-slate-200" data-placeholder="Pilih karyawan / host / content creator...">
                            @foreach($hostList as $h)<option value="{{ $h->id }}">{{ $h->nama_lengkap }}{{ $h->jabatan ? ' — ' . $h->jabatan->nama_jabatan : '' }}</option>@endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="tanggal" value="{{ date('Y-m-d') }}" data-required="Wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tag" class="w-3.5 h-3.5"></i></div>
                            <select name="jenis" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="konten">Konten (Auto Bonus Konten + Tier FYP)</option>
                                <option value="tip_ga">Tip Giveaway (Default Rp {{ number_format($rateGa, 0, ',', '.') }})</option>
                            </select></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="jumlah" value="1" min="1" data-required="Wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Views (FYP)</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="eye" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="views" id="kontenViewsInput" value="0" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nominal Satuan</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nominal_satuan" placeholder="Auto SOP" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT KONTEN / FYP / TIP GA -->
<div class="modal fade" id="modalEditKonten" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="pencil" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Edit Catatan Konten / FYP / Tip GA</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Perbarui karyawan, tanggal, views, link, atau nominal bonus</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form id="formEditKonten" action="" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="platform" id="ek_platform" value="">

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Link Konten</label>
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="link" class="w-3.5 h-3.5"></i></div>
                                <input type="url" name="link_konten" id="ek_link" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200" placeholder="https://www.tiktok.com/@.../video/...">
                            </div>
                            <button type="button" id="btnFetchEditKontenMeta"
                                    class="h-[36px] px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition">
                                <i data-lucide="sparkles" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                                <span id="btnFetchEditMetaLabel">Ambil Info</span>
                            </button>
                        </div>
                        <p id="ek_meta_status" class="hidden text-[11px] mt-1 mb-0"></p>
                    </div>

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Judul Konten / Keterangan</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="judul" id="ek_judul" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200"></div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Karyawan <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="karyawan_id" id="ek_karyawan" required class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                @foreach($hostList as $h)<option value="{{ $h->id }}">{{ $h->nama_lengkap }}</option>@endforeach
                            </select></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="tanggal" id="ek_tanggal" required class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tag" class="w-3.5 h-3.5"></i></div>
                            <select name="jenis" id="ek_jenis" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="konten">Konten</option>
                                <option value="bonus_fyp">Bonus FYP</option>
                                <option value="tema_konten">Tema Konten</option>
                                <option value="tip_ga">Tip Giveaway</option>
                            </select></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i></div>
                            <select name="status" id="ek_status" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="disetujui">Disetujui</option>
                                <option value="pending">Pending</option>
                                <option value="ditolak">Ditolak</option>
                            </select></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="jumlah" id="ek_jumlah" min="1" required class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Views</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="eye" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="views" id="ek_views" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nominal Satuan <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nominal_satuan" id="ek_nominal" required class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Perubahan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ATUR TIER MINIMAL VIEWS & BONUS FYP -->
<div class="modal fade" id="modalAturFyp" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 680px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white bg-amber-600">
                        <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Pengaturan Tier Minimal Views &amp; Bonus FYP</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Atur batas minimal views dan nominal bonus tiap tingkatan FYP secara dinamis</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.konten.fyp-tiers.save') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-600">
                                    <th class="py-2 px-3">Nama Tier</th>
                                    <th class="py-2 px-3 w-36">Min. Views</th>
                                    <th class="py-2 px-3 w-40">Nominal Bonus (Rp)</th>
                                    <th class="py-2 px-3 text-center w-20">Aktif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @foreach($fypTiers as $tier)
                                <tr>
                                    <td class="py-2 px-3">
                                        <input type="text" name="tiers[{{ $tier->id }}][nama_aturan]" value="{{ $tier->nama_aturan }}" required
                                               class="w-full h-[34px] px-2.5 text-xs font-semibold rounded-lg border border-slate-200">
                                    </td>
                                    <td class="py-2 px-3">
                                        <input type="number" name="tiers[{{ $tier->id }}][min_views]" value="{{ $tier->min_views }}" min="1" required
                                               class="w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200">
                                    </td>
                                    <td class="py-2 px-3">
                                        <input type="text" name="tiers[{{ $tier->id }}][nominal]" value="{{ $tier->nominal }}" required
                                               class="money w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200">
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <input type="checkbox" name="tiers[{{ $tier->id }}][is_aktif]" value="1" @checked($tier->is_aktif)
                                               class="w-4 h-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500 cursor-pointer">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 space-y-2">
                        <div class="text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                            <span>Tambah Tier FYP Baru <span class="text-slate-400 font-normal">(Opsional)</span></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <input type="text" name="new_nama_aturan" placeholder="Nama Tier (mis. FYP > 250K)"
                                   class="h-[34px] px-2.5 text-xs rounded-lg border border-slate-200 bg-white">
                            <input type="number" name="new_min_views" min="1" placeholder="Min. Views (mis. 250000)"
                                   class="h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            <input type="text" name="new_nominal" placeholder="Nominal Bonus (Rp)"
                                   class="money h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Tier FYP</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL GENERATE BONUS FYP BY LINK -->
<div class="modal fade" id="modalSyncFyp" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white bg-emerald-600">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Generate Bonus FYP By Link</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Cek views terbaru semua link konten &amp; bayar selisih tier FYP</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.konten.sync-fyp') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5 text-[11px] text-slate-600">
                        Sistem akan memeriksa link konten pada rentang tanggal upload di bawah, memperbarui views via scraper, lalu menghitung selisih tier FYP (<strong>≥50K</strong>, <strong>≥100K</strong>, <strong>≥1JT</strong>) tanpa dobel bayar.
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Upload Dari <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="tanggal_dari" value="{{ $tanggalDari }}" data-required="Wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Upload Sampai <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="tanggal_sampai" value="{{ $tanggalSampai }}" data-required="Wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Catat Bonus FYP ke Tanggal / Periode</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar-check" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="tanggal_bonus" value="{{ $tanggalSampai }}" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        <p class="text-[10.5px] text-slate-400 mt-1 mb-0">Contoh: jika cek ulang video November pada bulan Desember, isi tanggal Desember agar bonus masuk payroll Desember.</p>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer bg-emerald-600 hover:bg-emerald-700">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Cek Views &amp; Generate FYP</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PREVIEW BUKTI SCREENSHOT -->
<div class="modal fade" id="modalBuktiLive" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shrink-0" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="image" class="w-4 h-4"></i>
                    </div>
                    <div class="min-w-0">
                        <h5 class="text-sm font-bold text-slate-900 mb-0 truncate" id="buktiNama">Bukti Screenshot Live</h5>
                        <p class="text-[11px] text-slate-400 mb-0 truncate" id="buktiInfo">-</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer shrink-0" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-4 bg-slate-50 flex items-center justify-center">
                <img id="buktiImg" src="" alt="Bukti Screenshot Live" class="max-h-[70vh] w-auto rounded-xl border border-slate-200 shadow-xs object-contain bg-white">
            </div>
            <div class="px-5 py-3 bg-white border-t border-slate-100 flex justify-end">
                <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $(document).on('click', '.btnPreviewBukti', function () {
        const d = $(this).data();
        $('#buktiNama').text(d.nama || 'Bukti Screenshot Live');
        $('#buktiInfo').text(d.info || '-');
        $('#buktiImg').attr('src', d.img);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalBuktiLive'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '[data-bs-target="#modalAddReport"]', function () {
        $('#modalReportTitle').text('Input Laporan Sesi Live');
        $('#formReport').attr('action', '{{ route('host-live.laporan.store') }}');
        $('#rep_method').val('POST');
        $('#formReport')[0].reset();
        $('#rep_tanggal').val('{{ date('Y-m-d') }}');
        $('#rep_karyawan').trigger('change');
        $('#rep_platform').trigger('change');
        $('#rep_cohost').prop('checked', false);
        window.TweelyForm?.clearAll('#formReport');
    });

    $(document).on('click', '.btnEditReport', function () {
        const d = $(this).data();
        $('#modalReportTitle').text('Edit Hasil Laporan Sesi Live');
        $('#formReport').attr('action', '/operasional/host-live/laporan/' + d.id);
        $('#rep_method').val('PUT');
        $('#rep_karyawan').val(d.karyawan).trigger('change');
        $('#rep_tanggal').val(d.tanggal);
        $('#rep_platform').val(d.platform).trigger('change');
        $('#rep_qty').val(d.qty);
        $('#rep_tap').val(d.tap);
        $('#rep_cohost').prop('checked', Number(d.cohost) === 1);
        window.TweelyForm?.clearAll('#formReport');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddReport'), { backdrop: 'static', keyboard: false }).show();
    });

    async function fetchVideoMetaToFields(url, { statusEl, btn, labelEl, judulEl, viewsEl, platformEl }) {
        url = (url || '').trim();
        if (!url) {
            statusEl.removeClass('hidden text-emerald-600 text-amber-600').addClass('text-rose-600').text('Masukkan URL video terlebih dahulu.');
            return;
        }
        btn.prop('disabled', true);
        labelEl.text('Mengambil...');
        statusEl.removeClass('hidden text-emerald-600 text-rose-600').addClass('text-slate-500').text('Mengambil metadata video dari link...');

        try {
            const res = await fetch('{{ route('host-live.konten.fetch-meta') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ url }),
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                statusEl.removeClass('text-slate-500 text-emerald-600').addClass('text-amber-600').text(json.error || 'Metadata tidak terbaca otomatis, silakan isi judul & views manual.');
                if (json.platform) platformEl.val(json.platform);
                return;
            }
            if (json.title) judulEl.val(json.title);
            if (json.views && Number(json.views) > 0) viewsEl.val(json.views);
            if (json.platform) platformEl.val(json.platform);

            const infoParts = [];
            if (json.platform) infoParts.push(json.platform.toUpperCase());
            if (json.author) infoParts.push(json.author);
            if (Number(json.views) > 0) {
                infoParts.push(Number(json.views).toLocaleString('id-ID') + ' views');
                statusEl.removeClass('text-slate-500 text-amber-600 text-rose-600').addClass('text-emerald-600')
                    .text('Berhasil diambil (' + infoParts.join(' · ') + ').');
            } else {
                statusEl.removeClass('text-slate-500 text-emerald-600 text-rose-600').addClass('text-amber-600')
                    .text('Judul diambil (' + (infoParts.join(' · ') || json.source) + '), views belum terbaca — silakan isi manual.');
            }
        } catch (err) {
            statusEl.removeClass('text-slate-500 text-emerald-600').addClass('text-rose-600').text('Gagal menghubungi server: ' + err.message);
        } finally {
            btn.prop('disabled', false);
            labelEl.text('Ambil Info');
        }
    }

    $('#btnFetchKontenMeta').on('click', function () {
        fetchVideoMetaToFields($('#kontenLinkInput').val(), {
            statusEl: $('#kontenMetaStatus'),
            btn: $(this),
            labelEl: $('#btnFetchMetaLabel'),
            judulEl: $('#kontenJudulInput'),
            viewsEl: $('#kontenViewsInput'),
            platformEl: $('#kontenPlatformInput'),
        });
    });

    $('#btnFetchEditKontenMeta').on('click', function () {
        fetchVideoMetaToFields($('#ek_link').val(), {
            statusEl: $('#ek_meta_status'),
            btn: $(this),
            labelEl: $('#btnFetchEditMetaLabel'),
            judulEl: $('#ek_judul'),
            viewsEl: $('#ek_views'),
            platformEl: $('#ek_platform'),
        });
    });

    $(document).on('click', '.btnEditKonten', function () {
        const d = $(this).data();
        $('#formEditKonten').attr('action', '/operasional/host-live/konten/' + d.id);
        $('#ek_karyawan').val(d.karyawan).trigger('change');
        const ekTgl = document.getElementById('ek_tanggal');
        if (ekTgl?._flatpickr) ekTgl._flatpickr.setDate(d.tanggal, true);
        else $('#ek_tanggal').val(d.tanggal);
        $('#ek_jenis').val(d.jenis).trigger('change');
        $('#ek_status').val(d.status).trigger('change');
        $('#ek_jumlah').val(d.jumlah);
        $('#ek_views').val(d.views);
        $('#ek_nominal').val(d.nominal).trigger('input');
        $('#ek_judul').val(d.judul || '');
        $('#ek_link').val(d.link || '');
        $('#ek_platform').val(d.platform || '');
        $('#ek_meta_status').addClass('hidden').text('');
        window.TweelyForm?.clearAll('#formEditKonten');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditKonten'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
