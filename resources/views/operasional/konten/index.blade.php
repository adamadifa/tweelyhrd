@extends('layouts.app')
@section('titlepage', 'Konten, FYP, Likes & Tip GA')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $kontenGrouped = $kontenRecords
        ->groupBy('karyawan_id')
        ->sortBy(fn ($g) => strtolower($g->first()?->karyawan?->nama_lengkap ?? ''));
    $videoByKategori = $videoReports->groupBy(fn ($v) => strtoupper($v['kategori'] ?: 'UMUM'));
    $masterKategoriNames = ($kontenKategoriRates ?? collect())
        ->where('is_aktif', true)
        ->pluck('nama_aturan')
        ->map(fn ($n) => strtoupper(trim((string) $n)))
        ->filter()
        ->values();
    $kategoriStatItems = $masterKategoriNames
        ->merge($videoByKategori->keys())
        ->unique()
        ->values()
        ->map(fn ($katName) => [
            'name' => $katName,
            'count' => ($videoByKategori->get($katName)?->count() ?? 0),
        ]);
    $katStatGridCls = match (min(6, max(2, $kategoriStatItems->count() + 1))) {
        2 => 'lg:grid-cols-2',
        3 => 'lg:grid-cols-3',
        4 => 'lg:grid-cols-4',
        5 => 'lg:grid-cols-5',
        default => 'lg:grid-cols-6',
    };
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ activeTab: @js(request('tab', 'laporan')), viewMode: 'table' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="sparkles" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Konten, FYP, Likes &amp; Tip GA</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Rekap bonus konten Host (Rp {{ number_format($rateKonten, 0, ',', '.') }}), Bonus FYP (Views), Bonus Likes (Khusus CC), dan Tip GA (Rp {{ number_format($rateGa, 0, ',', '.') }})
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Operasional</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Konten &amp; Bonus Video</span>
            </nav>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAturFyp"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span>Atur Tier FYP</span>
                </button>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAturLikes"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                    <i data-lucide="heart" class="w-3.5 h-3.5 text-pink-600"></i>
                    <span>Atur Tier Likes (CC)</span>
                </button>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAturKategoriKonten"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                    <i data-lucide="tags" class="w-3.5 h-3.5 text-indigo-600"></i>
                    <span>Atur Jenis Konten</span>
                </button>
                {{-- Disembunyikan sementara sesuai request: Generate FYP & Likes (By Link)
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalSyncFyp"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Generate FYP &amp; Likes (By Link)</span>
                </button>
                --}}
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAddKonten"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 rounded-lg text-white text-xs font-bold shadow-xs hover:opacity-90 transition active:scale-95 cursor-pointer"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Input Konten &amp; Tip GA</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div x-show="activeTab === 'laporan'" x-cloak class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 sm:grid-cols-3 {{ $katStatGridCls }} divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Video</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $videoReports->count() }}</span>
                    <span class="text-[10px] text-white/70 block">{{ $videoByKategori->count() }} kategori · {{ $periodeLabel }}</span>
                </div>
                <i data-lucide="clapperboard" class="w-8 h-8 text-white/[0.14] shrink-0"></i>
            </div>
            @forelse($kategoriStatItems as $katStat)
                <div class="p-3 sm:p-3.5 flex items-center justify-between">
                    <div class="space-y-0.5 min-w-0 pr-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block truncate" title="{{ $katStat['name'] }}">{{ $katStat['name'] }}</span>
                        <span class="text-lg sm:text-xl font-black font-mono-num block {{ $katStat['count'] === 0 ? 'text-white/55' : '' }}">{{ $katStat['count'] }}</span>
                        <span class="text-[10px] text-white/70 block">Video diproduksi</span>
                    </div>
                    <i data-lucide="film" class="w-8 h-8 text-white/[0.14] shrink-0"></i>
                </div>
            @empty
                <div class="p-3 sm:p-3.5 flex items-center justify-between">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Kategori</span>
                        <span class="text-lg sm:text-xl font-black font-mono-num block">0</span>
                        <span class="text-[10px] text-white/70 block">Belum ada data</span>
                    </div>
                    <i data-lucide="layers" class="w-8 h-8 text-white/[0.14] shrink-0"></i>
                </div>
            @endforelse
        </div>
    </div>

    <div x-show="activeTab === 'bonus'" x-cloak class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Bonus Disetujui</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_konten_bonus'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/70 block">{{ $stats['total_records'] }} item · {{ $periodeLabel }}</span>
                </div>
                <i data-lucide="gift" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Bonus FYP (Views)</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_fyp'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/70 block">Tier minimal views video</span>
                </div>
                <i data-lucide="eye" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Bonus Likes (CC) &amp; Tip GA</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_likes'] + $stats['total_ga'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/70 block">Likes CC: Rp {{ number_format($stats['total_likes'], 0, ',', '.') }} · GA: Rp {{ number_format($stats['total_ga'], 0, ',', '.') }}</span>
                </div>
                <i data-lucide="heart" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <div x-show="activeTab === 'rekap'" x-cloak class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        @php $topTalent = $rekapTalent->first(); @endphp
        <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Talent Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $rekapTalent->count() }}</span>
                    <span class="text-[10px] text-white/70 block">Periode {{ $periodeLabel }}</span>
                </div>
                <i data-lucide="users" class="w-8 h-8 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Partisipasi</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $rekapTalent->sum('jumlah') }}</span>
                    <span class="text-[10px] text-white/70 block">Dari {{ $videoReports->count() }} video</span>
                </div>
                <i data-lucide="clapperboard" class="w-8 h-8 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5 min-w-0 pr-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Top Talent #1</span>
                    <span class="text-sm sm:text-base font-black block truncate">{{ $topTalent['nama'] ?? '-' }}</span>
                    <span class="text-[10px] text-white/70 block">{{ $topTalent ? ($topTalent['jumlah'] . ' video') : 'Belum ada data' }}</span>
                </div>
                <i data-lucide="trophy" class="w-8 h-8 text-white/[0.14] shrink-0"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Grand Total Bonus</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($rekapTalent->sum('gr_total'), 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/70 block">Konten, FYP, Likes &amp; GA</span>
                </div>
                <i data-lucide="gift" class="w-8 h-8 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. TAB SWITCHER & FILTER BAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Main 3 Tabs -->
            <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80 flex-wrap gap-0.5">
                <button type="button" @click="activeTab = 'laporan'"
                        :class="activeTab === 'laporan' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        :style="activeTab === 'laporan' ? 'background-color: {{ $themeColor1 }};' : ''"
                        class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer">
                    <i data-lucide="clapperboard" class="w-3.5 h-3.5"></i>
                    <span>Laporan Konten</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono-num font-bold"
                          :class="activeTab === 'laporan' ? 'bg-white/20 text-white' : 'bg-white text-slate-600 border border-slate-200/80'">
                        {{ $videoReports->count() }}
                    </span>
                </button>
                <button type="button" @click="activeTab = 'rekap'"
                        :class="activeTab === 'rekap' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        :style="activeTab === 'rekap' ? 'background-color: {{ $themeColor1 }};' : ''"
                        class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer">
                    <i data-lucide="award" class="w-3.5 h-3.5"></i>
                    <span>Rekap Talent</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono-num font-bold"
                          :class="activeTab === 'rekap' ? 'bg-white/20 text-white' : 'bg-white text-slate-600 border border-slate-200/80'">
                        {{ $rekapTalent->count() }}
                    </span>
                </button>
                <button type="button" @click="activeTab = 'bonus'"
                        :class="activeTab === 'bonus' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        :style="activeTab === 'bonus' ? 'background-color: {{ $themeColor1 }};' : ''"
                        class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer">
                    <i data-lucide="coins" class="w-3.5 h-3.5"></i>
                    <span>Rincian Bonus</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono-num font-bold"
                          :class="activeTab === 'bonus' ? 'bg-white/20 text-white' : 'bg-white text-slate-600 border border-slate-200/80'">
                        {{ $kontenRecords->count() }}
                    </span>
                </button>
            </div>

            <!-- View Mode Toggle (Bonus Tab Only) -->
            <div x-show="activeTab === 'bonus'" x-cloak class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
        </div>

        <form action="{{ route('konten.index') }}" method="GET" class="flex flex-wrap items-center gap-1.5">
            <input type="hidden" name="tab" :value="activeTab">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                <input type="text" name="tanggal_dari" value="{{ $tanggalDari }}" class="flatpickr-date w-[132px] h-[34px] pl-8 pr-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white cursor-pointer" title="Tanggal Dari">
            </div>
            <span class="text-xs font-bold text-slate-400">–</span>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                <input type="text" name="tanggal_sampai" value="{{ $tanggalSampai }}" class="flatpickr-date w-[132px] h-[34px] pl-8 pr-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white cursor-pointer" title="Tanggal Sampai">
            </div>
            <div class="relative min-w-[180px]">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                <select name="karyawan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white">
                    <option value="">-- Semua Karyawan --</option>
                    @foreach($karyawanList as $hf)
                        <option value="{{ $hf->id }}" @selected((string) $karyawanId === (string) $hf->id)>{{ $hf->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="h-[34px] px-3.5 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background-color: {{ $themeColor1 }};">
                <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Filter</span>
            </button>
            @if($karyawanId !== '' || $tanggalDari !== now()->startOfMonth()->toDateString() || $tanggalSampai !== now()->endOfMonth()->toDateString())
                <a href="{{ route('konten.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                </a>
            @endif
            <div class="h-5 w-px bg-slate-200 hidden sm:block mx-0.5"></div>
            <a href="{{ route('konten.print', ['tanggal_dari' => $tanggalDari, 'tanggal_sampai' => $tanggalSampai, 'karyawan_id' => $karyawanId]) }}"
               target="_blank"
               class="h-[34px] px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 transition"
               title="Cetak gabungan Tab 1, 2 & 3">
                <i data-lucide="printer" class="w-3.5 h-3.5 text-slate-600"></i><span>Cetak</span>
            </a>
            <a href="{{ route('konten.export', ['tanggal_dari' => $tanggalDari, 'tanggal_sampai' => $tanggalSampai, 'karyawan_id' => $karyawanId]) }}"
               class="h-[34px] px-3 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold inline-flex items-center gap-1.5 transition"
               title="Export Excel 3 sheet (Tab 1, 2 & 3)">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i><span>Excel</span>
            </a>
        </form>
    </div>

    <!-- TAB 1: LAPORAN KONTEN (GROUPED BY KATEGORI, TANPA BONUS) -->
    <div x-show="activeTab === 'laporan'" x-cloak class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2"
                 style="background: linear-gradient(135deg, {{ $themeColor1 }}08, #ffffff 60%);">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl flex items-center justify-center border shadow-2xs"
                         style="background-color: {{ $themeColor1 }}14; border-color: {{ $themeColor1 }}28; color: {{ $themeColor1 }};">
                        <i data-lucide="clapperboard" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-[13px] font-extrabold text-slate-900 tracking-tight mb-0">Laporan Produksi Konten</h3>
                        <p class="text-[10.5px] text-slate-500 mb-0">Periode {{ $periodeLabel }} · Dikelompokkan per kategori konten</p>
                    </div>
                </div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-slate-200/80 text-[10.5px] font-bold text-slate-600 shadow-2xs">
                    <span>{{ $videoByKategori->count() }} kategori</span>
                    <span class="text-slate-300">•</span>
                    <span style="color: {{ $themeColor1 }};">{{ $videoReports->count() }} video</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/70 border-b border-slate-200/80 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap">
                            <th class="py-2.5 px-3 w-12 text-center">No</th>
                            <th class="py-2.5 px-3 w-28">Tanggal</th>
                            <th class="py-2.5 px-3 min-w-[240px]">Judul Konten</th>
                            <th class="py-2.5 px-3 w-40">Tas / Varian</th>
                            <th class="py-2.5 px-3 w-36 text-right">Performa</th>
                            <th class="py-2.5 px-3 min-w-[200px]">Talent</th>
                            <th class="py-2.5 px-3 w-20 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100/90 text-xs">
                        @forelse($videoByKategori as $katName => $katItems)
                            <tr class="border-t border-b border-slate-200/70"
                                style="background: linear-gradient(90deg, {{ $themeColor1 }}0b 0%, #f8fafc 60%, #ffffff 100%);">
                                <td colspan="7" class="py-2 px-3">
                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-lg flex items-center justify-center bg-white border border-slate-200/80 shadow-2xs" style="color: {{ $themeColor1 }};">
                                                <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                                            </span>
                                            <span class="font-extrabold text-slate-900 text-[12px] tracking-wide uppercase">{{ $katName }}</span>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200/80 text-[10.5px] font-mono-num font-bold" style="color: {{ $themeColor1 }};">
                                            {{ $katItems->count() }} video
                                        </span>
                                    </div>
                                </td>
                            </tr>
                            @foreach($katItems as $vr)
                                <tr class="hover:bg-pink-50/20 transition-colors">
                                    <td class="py-2.5 px-3 text-center font-mono-num text-[11px] font-bold text-slate-400 align-middle">{{ $loop->iteration }}</td>
                                    <td class="py-2.5 px-3 font-mono-num text-slate-600 whitespace-nowrap align-middle font-semibold text-[11.5px]">
                                        {{ $vr['tanggal']?->format('d/m/Y') ?? '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 align-middle">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-slate-800 font-semibold leading-snug break-words">{{ $vr['judul'] }}</span>
                                            @if($vr['link'])
                                                <a href="{{ $vr['link'] }}" target="_blank" rel="noopener noreferrer" class="shrink-0 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md bg-slate-100 hover:bg-pink-50 text-[10px] font-bold transition" style="color: {{ $themeColor1 }};">
                                                    <i data-lucide="external-link" class="w-2.5 h-2.5"></i><span>Link</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 align-middle text-[11.5px] font-medium text-slate-600">
                                        {{ ($vr['nama_tas'] ?? '') !== '' ? $vr['nama_tas'] : '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap align-middle">
                                        @if($vr['views'] > 0 || $vr['likes'] > 0)
                                            <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                                @if($vr['views'] > 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200/70 text-sky-700 font-mono-num text-[10px] font-bold">
                                                        <i data-lucide="eye" class="w-3 h-3"></i>
                                                        <span>{{ number_format($vr['views']) }}</span>
                                                    </span>
                                                @endif
                                                @if($vr['likes'] > 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-pink-50 border border-pink-200/70 text-pink-700 font-mono-num text-[10px] font-bold">
                                                        <i data-lucide="heart" class="w-3 h-3"></i>
                                                        <span>{{ number_format($vr['likes']) }}</span>
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 align-middle">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @forelse($vr['talents'] as $tl)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10.5px] font-semibold {{ $tl['is_cc'] ? 'bg-pink-50/90 text-pink-700 border-pink-200/70' : 'bg-indigo-50/80 text-indigo-700 border-indigo-200/70' }}"
                                                      title="{{ $tl['jabatan'] }}">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $tl['is_cc'] ? 'bg-pink-500' : 'bg-indigo-500' }}"></span>
                                                    <span>{{ $tl['nama'] }}</span>
                                                </span>
                                            @empty
                                                <span class="text-slate-300">-</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap align-middle">
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button"
                                                    class="btnEditVideoReport w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 inline-flex items-center justify-center cursor-pointer transition"
                                                    title="Edit Video"
                                                    data-id="{{ $vr['id'] }}"
                                                    data-tanggal="{{ $vr['tanggal_iso'] ?? '' }}"
                                                    data-kategori="{{ $vr['kategori'] ?? '' }}"
                                                    data-judul="{{ $vr['judul'] ?? '' }}"
                                                    data-tas="{{ $vr['nama_tas'] ?? '' }}"
                                                    data-platform="{{ $vr['platform'] ?? '' }}"
                                                    data-link="{{ $vr['link'] ?? '' }}"
                                                    data-views="{{ $vr['views'] ?? 0 }}"
                                                    data-likes="{{ $vr['likes'] ?? 0 }}"
                                                    data-talents='@json($vr["talent_ids"] ?? [])'>
                                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <form action="{{ route('host-live.konten.video.destroy', $vr['id']) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                                <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 inline-flex items-center justify-center cursor-pointer transition" title="Hapus Video">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center">
                                    <div class="w-11 h-11 rounded-2xl mx-auto flex items-center justify-center mb-2" style="background-color: {{ $themeColor1 }}14; color: {{ $themeColor1 }};">
                                        <i data-lucide="clapperboard" class="w-5 h-5"></i>
                                    </div>
                                    <div class="text-xs font-bold text-slate-700">Belum ada laporan konten pada periode {{ $periodeLabel }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">Klik <strong>Input Konten &amp; Tip GA</strong> atau input dari portal mobile CC.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
    </div>

    <!-- TAB 2: REKAP TALENT KONTEN -->
    <div x-show="activeTab === 'rekap'" x-cloak class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2"
             style="background: linear-gradient(135deg, {{ $themeColor1 }}08, #ffffff 60%);">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl flex items-center justify-center border shadow-2xs"
                     style="background-color: {{ $themeColor1 }}14; border-color: {{ $themeColor1 }}28; color: {{ $themeColor1 }};">
                    <i data-lucide="award" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 class="text-[13px] font-extrabold text-slate-900 tracking-tight mb-0">Rekap Talent Konten</h3>
                    <p class="text-[10.5px] text-slate-500 mb-0">Periode {{ $periodeLabel }} · Peringkat produksi per kategori &amp; pencapaian FYP</p>
                </div>
            </div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-slate-200/80 text-[10.5px] font-bold text-slate-600 shadow-2xs">
                <span>{{ $rekapTalent->count() }} talent</span>
                <span class="text-slate-300">•</span>
                <span style="color: {{ $themeColor1 }};">{{ $rekapTalent->sum('jumlah') }} total konten</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200/80 text-[9.5px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th colspan="{{ 4 + $rekapKategoriCols->count() }}" class="py-2 px-3 border-r border-slate-200/70">Produksi Konten per Kategori</th>
                        @foreach($rekapFypCols as $fc)
                            <th colspan="2" class="py-2 px-2 text-center border-r border-slate-200/70 bg-amber-50/50 text-amber-800">FYP {{ $fc['label'] }}</th>
                        @endforeach
                        <th class="py-2 px-3 text-right bg-emerald-50/50 text-emerald-800">Total</th>
                    </tr>
                    <tr class="bg-slate-50/60 border-b border-slate-200/80 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="py-2.5 px-3 w-10 text-center">No</th>
                        <th class="py-2.5 px-3 min-w-[160px]">Nama</th>
                        @foreach($rekapKategoriCols as $kCol)
                            <th class="py-2.5 px-2.5 text-center">{{ $kCol }}</th>
                        @endforeach
                        <th class="py-2.5 px-2.5 text-center text-slate-600">Jumlah</th>
                        <th class="py-2.5 px-2.5 text-center border-r border-slate-200/70 text-slate-600">Rank</th>
                        @foreach($rekapFypCols as $fc)
                            <th class="py-2.5 px-2 text-center bg-amber-50/30 text-amber-700">{{ $fc['label'] }}</th>
                            <th class="py-2.5 px-2 text-right border-r border-slate-200/70 bg-amber-50/30 text-amber-700">TOT</th>
                        @endforeach
                        <th class="py-2.5 px-3 text-right bg-emerald-50/30 text-emerald-700">GR TOTAL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100/90 text-xs">
                    @forelse($rekapTalent as $rt)
                        @php
                            $isTop3 = $rt['rank'] !== null && $rt['rank'] <= 3;
                            $rankCls = match($rt['rank']) {
                                1 => 'bg-amber-100 text-amber-800 border-amber-300/80',
                                2 => 'bg-slate-200 text-slate-800 border-slate-300',
                                3 => 'bg-orange-100 text-orange-800 border-orange-300/80',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <tr class="{{ $isTop3 ? 'bg-pink-50/30' : '' }} hover:bg-pink-50/20 transition-colors">
                            <td class="py-2.5 px-3 text-center font-mono-num text-[11px] font-bold text-slate-400">{{ $loop->iteration }}</td>
                            <td class="py-2.5 px-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900">{{ $rt['nama'] }}</span>
                                    @if($rt['is_cc'])
                                        <span class="px-1.5 py-0.5 rounded-full bg-pink-50 text-pink-700 border border-pink-200/70 text-[9px] font-bold">CC</span>
                                    @endif
                                </div>
                            </td>
                            @foreach($rekapKategoriCols as $kCol)
                                @php $cnt = $rt['kat_counts'][$kCol] ?? 0; @endphp
                                <td class="py-2.5 px-2.5 text-center font-mono-num {{ $cnt > 0 ? 'font-bold text-slate-800' : 'text-slate-300' }}">
                                    {{ $cnt > 0 ? $cnt : '-' }}
                                </td>
                            @endforeach
                            <td class="py-2.5 px-2.5 text-center font-mono-num font-black text-slate-900">
                                {{ $rt['jumlah'] > 0 ? $rt['jumlah'] : '-' }}
                            </td>
                            <td class="py-2.5 px-2.5 text-center border-r border-slate-100">
                                @if($rt['rank'] !== null)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full border font-mono-num text-[10.5px] font-extrabold {{ $rankCls }}">
                                        {{ $rt['rank'] }}
                                    </span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>
                            @foreach($rekapFypCols as $fc)
                                @php $fs = $rt['fyp_stats'][$fc['id']] ?? ['count' => 0, 'tot' => 0]; @endphp
                                <td class="py-2.5 px-2 text-center font-mono-num {{ $fs['count'] > 0 ? 'font-bold text-amber-700' : 'text-slate-300' }}">
                                    {{ $fs['count'] > 0 ? $fs['count'] : '-' }}
                                </td>
                                <td class="py-2.5 px-2 text-right font-mono-num border-r border-slate-100 {{ $fs['tot'] > 0 ? 'font-semibold text-slate-700' : 'text-slate-300' }}">
                                    {{ $fs['tot'] > 0 ? 'Rp ' . number_format($fs['tot'], 0, ',', '.') : '-' }}
                                </td>
                            @endforeach
                            <td class="py-2.5 px-3 text-right font-mono-num font-extrabold text-emerald-700">
                                {{ $rt['gr_total'] > 0 ? 'Rp ' . number_format($rt['gr_total'], 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 5 + $rekapKategoriCols->count() + ($rekapFypCols->count() * 2) }}" class="py-12 text-center">
                                <div class="w-11 h-11 rounded-2xl mx-auto flex items-center justify-center mb-2" style="background-color: {{ $themeColor1 }}14; color: {{ $themeColor1 }};">
                                    <i data-lucide="award" class="w-5 h-5"></i>
                                </div>
                                <div class="text-xs font-bold text-slate-700">Belum ada rekap talent pada periode {{ $periodeLabel }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rekapTalent->isNotEmpty())
                <tfoot>
                    <tr class="border-t border-slate-200 text-xs font-extrabold text-slate-800"
                        style="background: linear-gradient(90deg, #f8fafc 0%, {{ $themeColor1 }}08 100%);">
                        <td colspan="2" class="py-3 px-3 text-right uppercase tracking-wider text-[10.5px] text-slate-500">Total</td>
                        @foreach($rekapKategoriCols as $kCol)
                            @php $sumCol = $rekapTalent->sum(fn ($r) => $r['kat_counts'][$kCol] ?? 0); @endphp
                            <td class="py-3 px-2.5 text-center font-mono-num">{{ $sumCol > 0 ? $sumCol : '-' }}</td>
                        @endforeach
                        <td class="py-3 px-2.5 text-center font-mono-num font-black" style="color: {{ $themeColor1 }};">{{ $rekapTalent->sum('jumlah') }}</td>
                        <td class="py-3 px-2.5 border-r border-slate-200/70"></td>
                        @foreach($rekapFypCols as $fc)
                            @php
                                $sumFCnt = $rekapTalent->sum(fn ($r) => $r['fyp_stats'][$fc['id']]['count'] ?? 0);
                                $sumFTot = $rekapTalent->sum(fn ($r) => $r['fyp_stats'][$fc['id']]['tot'] ?? 0);
                            @endphp
                            <td class="py-3 px-2 text-center font-mono-num text-amber-700">{{ $sumFCnt > 0 ? $sumFCnt : '-' }}</td>
                            <td class="py-3 px-2 text-right font-mono-num border-r border-slate-200/70 text-amber-800">{{ $sumFTot > 0 ? 'Rp ' . number_format($sumFTot, 0, ',', '.') : '-' }}</td>
                        @endforeach
                        <td class="py-3 px-3 text-right font-mono-num text-[13.5px] font-black text-emerald-700">
                            Rp {{ number_format($rekapTalent->sum('gr_total'), 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- TAB 3: RINCIAN BONUS & TIP GA -->
    <div x-show="activeTab === 'bonus'" x-cloak class="space-y-3.5">
    <!-- 4. BULK ACTION & RESET BAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 px-3.5 py-2.5 shadow-2xs flex flex-wrap items-center justify-between gap-2">
        <form id="formBulkDestroyKonten" action="{{ route('host-live.konten.bulk-destroy') }}" method="POST" class="inline-flex items-center gap-2 m-0 p-0">
            @csrf
            <div id="bulkKontenHiddenInputs"></div>
            <button type="submit" id="bulkDeleteKontenBtn" disabled
                    class="h-[32px] px-3 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:bg-slate-200 disabled:text-slate-400 text-white text-xs font-bold inline-flex items-center gap-1.5 transition cursor-pointer disabled:cursor-not-allowed">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                <span>Hapus Terpilih (<span id="bulkKontenCount">0</span>)</span>
            </button>
        </form>
        <button type="button" data-bs-toggle="modal" data-bs-target="#modalResetKonten"
                class="h-[32px] px-3 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
            <span>Reset Data Konten</span>
        </button>
    </div>

    <!-- 5. CARD LIST VIEW (GROUPED BY KARYAWAN) -->
    <div x-show="viewMode === 'list'" x-cloak class="space-y-3">
        @forelse($kontenGrouped as $karId => $grp)
            @php
                $kar = $grp->first()?->karyawan;
                $nama = $kar->nama_lengkap ?? '-';
                $initials = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'K';
                $totalKarBonus = (int) $grp->where('status', 'disetujui')->sum('total_nominal');
                $byJenisSum = $grp->where('status', 'disetujui')->groupBy('jenis')->map(fn ($r) => (int) $r->sum('total_nominal'));
            @endphp
            <div x-data="{ open: true }" class="bg-white border border-slate-200/80 rounded-2xl shadow-2xs overflow-hidden">
                <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 cursor-pointer" @click="open = !open">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-xs border border-slate-200/80 bg-white shadow-2xs" style="color: {{ $themeColor1 }};">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-[13.5px] font-extrabold text-slate-900 mb-0">{{ $nama }}</h3>
                                <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200/80 text-[10px] font-bold text-slate-600">
                                    {{ $kar?->jabatan?->nama_jabatan ?? ($kar?->isContentCreator() ? 'Content Creator' : 'Host Live') }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-200/70 text-[10px] font-mono-num font-bold text-slate-700">
                                    {{ $grp->count() }} item
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                @foreach($byJenisSum as $jKey => $jNom)
                                    @if($jNom > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200/70 text-[10px] font-semibold text-slate-600">
                                            {{ strtoupper(str_replace('_', ' ', $jKey)) }}: <strong class="font-mono-num text-emerald-700">Rp {{ number_format($jNom, 0, ',', '.') }}</strong>
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <span class="block text-[9.5px] font-bold uppercase tracking-wider text-slate-400">Total Bonus</span>
                            <span class="text-sm font-black font-mono-num text-emerald-700">Rp {{ number_format($totalKarBonus, 0, ',', '.') }}</span>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition-transform duration-150" :class="open ? 'rotate-180' : ''"></i>
                    </div>
                </div>

                <div x-show="open" class="divide-y divide-slate-100">
                    @foreach($grp as $kr)
                        <div class="px-4 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50/60 transition">
                            <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                <input type="checkbox" value="{{ $kr->id }}" class="konten-row-check mt-0.5 w-4 h-4 rounded border-slate-300 text-pink-600 cursor-pointer shrink-0">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap text-xs">
                                        <span class="font-mono-num font-semibold text-slate-500">{{ $kr->tanggal->format('d/m/Y') }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">{{ str_replace('_', ' ', $kr->jenis) }}</span>
                                        @if($kr->platform)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9.5px] font-bold uppercase">{{ $kr->platform }}</span>
                                        @endif
                                        @if($kr->views > 0)
                                            <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-mono-num text-[10px] font-bold">{{ number_format($kr->views) }} views</span>
                                        @endif
                                        @if(($kr->likes ?? 0) > 0)
                                            <span class="px-1.5 py-0.5 rounded bg-pink-50 text-pink-700 font-mono-num text-[10px] font-bold">{{ number_format($kr->likes) }} likes</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-0.5 min-w-0">
                                        <span class="text-[11px] text-slate-600 truncate">{{ $kr->judul_atau_link ?: '-' }}</span>
                                        @if($kr->link_konten)
                                            <a href="{{ $kr->link_konten }}" target="_blank" rel="noopener noreferrer" class="shrink-0 inline-flex items-center gap-0.5 text-[10.5px] font-bold hover:underline" style="color: {{ $themeColor1 }};">
                                                <i data-lucide="external-link" class="w-3 h-3"></i><span>Link</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0">
                                <span class="text-xs font-black font-mono-num text-emerald-700">Rp {{ number_format($kr->total_nominal, 0, ',', '.') }}</span>
                                <div class="flex items-center gap-1">
                                    <button type="button"
                                            class="btnEditKonten w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center cursor-pointer"
                                            title="Edit"
                                            data-id="{{ $kr->id }}"
                                            data-karyawan="{{ $kr->karyawan_id }}"
                                            data-tanggal="{{ $kr->tanggal->format('Y-m-d') }}"
                                            data-jenis="{{ $kr->jenis }}"
                                            data-jumlah="{{ $kr->jumlah }}"
                                            data-views="{{ $kr->views }}"
                                            data-likes="{{ $kr->likes ?? 0 }}"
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
                    @endforeach
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="sparkles" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada catatan konten / FYP / Likes / Tip GA</h4>
                <p class="text-xs text-slate-400 mt-0.5">Klik <strong>Input Konten &amp; Tip GA</strong> untuk mulai mencatat.</p>
            </div>
        @endforelse
    </div>

    <!-- 6. TABLE VIEW (GROUPED BY KARYAWAN) -->
    <div x-show="viewMode === 'table'" x-cloak class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2"
             style="background: linear-gradient(135deg, {{ $themeColor1 }}08, #ffffff 60%);">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl flex items-center justify-center border shadow-2xs"
                     style="background-color: {{ $themeColor1 }}14; border-color: {{ $themeColor1 }}28; color: {{ $themeColor1 }};">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 class="text-[13px] font-extrabold text-slate-900 tracking-tight mb-0">Rincian Bonus Konten, FYP, Likes &amp; Tip GA</h3>
                    <p class="text-[10.5px] text-slate-500 mb-0">Periode {{ $periodeLabel }} · Dikelompokkan per karyawan</p>
                </div>
            </div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-slate-200/80 text-[10.5px] font-bold text-slate-600 shadow-2xs">
                <span>{{ $kontenGrouped->count() }} karyawan</span>
                <span class="text-slate-300">•</span>
                <span style="color: {{ $themeColor1 }};">{{ $kontenRecords->count() }} catatan</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-200/80 text-[10px] font-extrabold uppercase tracking-wider text-slate-400 whitespace-nowrap">
                        <th class="py-2.5 px-3 w-10 text-center">
                            <input type="checkbox" id="checkAllKonten" class="w-3.5 h-3.5 rounded border-slate-300 text-pink-600 cursor-pointer" title="Pilih Semua">
                        </th>
                        <th class="py-2.5 px-3 w-28">Tanggal</th>
                        <th class="py-2.5 px-3 min-w-[280px]">Konten &amp; Kategori</th>
                        <th class="py-2.5 px-3 w-32">Jenis Bonus</th>
                        <th class="py-2.5 px-3 w-14 text-center">Qty</th>
                        <th class="py-2.5 px-3 w-40 text-right">Performa</th>
                        <th class="py-2.5 px-3 w-36 text-right">Nominal</th>
                        <th class="py-2.5 px-3 w-20 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100/90 text-xs">
                    @forelse($kontenGrouped as $karId => $grp)
                        @php
                            $kar = $grp->first()?->karyawan;
                            $nama = $kar->nama_lengkap ?? '-';
                            $initials = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'K';
                            $totalKarBonus = (int) $grp->where('status', 'disetujui')->sum('total_nominal');
                            $isCcKar = $kar?->isContentCreator() ?? false;
                            $jabatanLabel = $kar?->jabatan?->nama_jabatan ?? ($isCcKar ? 'Content Creator' : 'Host Live');
                            $rolePillCls = $isCcKar
                                ? 'bg-pink-50 text-pink-700 border-pink-200/70'
                                : 'bg-indigo-50 text-indigo-700 border-indigo-200/70';
                        @endphp
                        <tr class="border-t border-b border-slate-200/70"
                            style="background: linear-gradient(90deg, {{ $themeColor1 }}08 0%, #f8fafc 55%, #ffffff 100%);">
                            <td colspan="6" class="py-2.5 px-3">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-[11px] border shadow-2xs"
                                         style="background: linear-gradient(135deg, {{ $themeColor1 }}18, {{ $themeColor2 }}0d); border-color: {{ $themeColor1 }}28; color: {{ $themeColor1 }};">
                                        {{ $initials }}
                                    </div>
                                    <span class="font-extrabold text-slate-900 text-[13px] tracking-tight">{{ $nama }}</span>
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $rolePillCls }}">
                                        {{ $jabatanLabel }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200/80 text-[10px] font-mono-num font-bold text-slate-600">
                                        {{ $grp->count() }} item
                                    </span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                <span class="font-mono-num font-extrabold text-emerald-700 text-xs">Rp {{ number_format($totalKarBonus, 0, ',', '.') }}</span>
                            </td>
                            <td class="py-2 px-3"></td>
                        </tr>
                        @foreach($grp as $kr)
                        @php
                            $jenisBadge = match($kr->jenis) {
                                'bonus_fyp' => 'bg-amber-50 text-amber-700 border-amber-200/80',
                                'bonus_likes' => 'bg-pink-50 text-pink-700 border-pink-200/80',
                                'tip_ga' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                                default => 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
                            };
                            $jenisLabel = match($kr->jenis) {
                                'bonus_fyp' => 'Bonus FYP',
                                'bonus_likes' => 'Bonus Likes',
                                'tip_ga' => 'Tip GA',
                                default => 'Konten',
                            };
                            $rawTitle = trim((string) ($kr->judul_atau_link ?? ''));
                            $tagPills = [];
                            while (preg_match('/^\[([^\]]+)\]\s*(.*)$/s', $rawTitle, $m)) {
                                $tagPills[] = trim($m[1]);
                                $rawTitle = trim($m[2]);
                            }
                            $cleanTitle = $rawTitle !== '' ? $rawTitle : '-';
                        @endphp
                        <tr class="hover:bg-pink-50/20 transition-colors">
                            <td class="py-2.5 px-3 text-center align-middle">
                                <input type="checkbox" value="{{ $kr->id }}" class="konten-row-check w-3.5 h-3.5 rounded border-slate-300 text-pink-600 cursor-pointer">
                            </td>
                            <td class="py-2.5 px-3 font-mono-num text-slate-600 whitespace-nowrap align-middle">
                                <div class="font-semibold text-[11.5px]">{{ $kr->tanggal->format('d M Y') }}</div>
                                @if($kr->status !== 'disetujui')
                                    <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded-md text-[9.5px] font-bold {{ $kr->status === 'pending' ? 'bg-amber-50 text-amber-700 border border-amber-200/60' : 'bg-rose-50 text-rose-700 border border-rose-200/60' }}">
                                        {{ ucfirst($kr->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 align-middle">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @foreach($tagPills as $tp)
                                        <span class="px-2 py-0.5 rounded-md bg-violet-50 text-violet-700 border border-violet-200/70 text-[9.5px] font-bold shrink-0">{{ $tp }}</span>
                                    @endforeach
                                    <span class="text-slate-800 font-semibold leading-snug break-words">{{ $cleanTitle }}</span>
                                    @if($kr->link_konten)
                                        <a href="{{ $kr->link_konten }}" target="_blank" rel="noopener noreferrer" class="shrink-0 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md bg-slate-100 hover:bg-pink-50 text-[10px] font-bold transition" style="color: {{ $themeColor1 }};">
                                            <i data-lucide="external-link" class="w-2.5 h-2.5"></i><span>Link</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap align-middle">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full border font-bold text-[10px] {{ $jenisBadge }}">
                                    {{ $jenisLabel }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono-num font-bold text-slate-700 align-middle">{{ $kr->jumlah }}</td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap align-middle">
                                @if($kr->views > 0 || ($kr->likes ?? 0) > 0)
                                    <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                        @if($kr->views > 0)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200/70 text-sky-700 font-mono-num text-[10px] font-bold">
                                                <i data-lucide="eye" class="w-3 h-3"></i>
                                                <span>{{ number_format($kr->views) }}</span>
                                            </span>
                                        @endif
                                        @if(($kr->likes ?? 0) > 0)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-pink-50 border border-pink-200/70 text-pink-700 font-mono-num text-[10px] font-bold">
                                                <i data-lucide="heart" class="w-3 h-3"></i>
                                                <span>{{ number_format($kr->likes) }}</span>
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono-num font-extrabold text-emerald-700 whitespace-nowrap align-middle">
                                Rp {{ number_format($kr->total_nominal, 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-3 text-center whitespace-nowrap align-middle">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            class="btnEditKonten w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 inline-flex items-center justify-center cursor-pointer transition"
                                            title="Edit"
                                            data-id="{{ $kr->id }}"
                                            data-karyawan="{{ $kr->karyawan_id }}"
                                            data-tanggal="{{ $kr->tanggal->format('Y-m-d') }}"
                                            data-jenis="{{ $kr->jenis }}"
                                            data-jumlah="{{ $kr->jumlah }}"
                                            data-views="{{ $kr->views }}"
                                            data-likes="{{ $kr->likes ?? 0 }}"
                                            data-nominal="{{ $kr->nominal_satuan }}"
                                            data-judul="{{ $kr->judul_atau_link ?? '' }}"
                                            data-link="{{ $kr->link_konten ?? '' }}"
                                            data-platform="{{ $kr->platform ?? '' }}"
                                            data-status="{{ $kr->status }}">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <form action="{{ route('host-live.konten.destroy', $kr) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 inline-flex items-center justify-center cursor-pointer transition" title="Hapus"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <div class="w-11 h-11 rounded-2xl mx-auto flex items-center justify-center mb-2" style="background-color: {{ $themeColor1 }}14; color: {{ $themeColor1 }};">
                                    <i data-lucide="sparkles" class="w-5 h-5"></i>
                                </div>
                                <div class="text-xs font-bold text-slate-700">Belum ada catatan konten pada periode {{ $periodeLabel }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">Klik <strong>Input Konten &amp; Tip GA</strong> untuk menambahkan data baru.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($kontenRecords->isNotEmpty())
                <tfoot>
                    <tr class="border-t border-slate-200 text-xs font-extrabold text-slate-800"
                        style="background: linear-gradient(90deg, #f8fafc 0%, {{ $themeColor1 }}08 100%);">
                        <td colspan="6" class="py-3 px-3 text-right uppercase tracking-wider text-[10.5px] text-slate-500">Grand Total Bonus Disetujui</td>
                        <td class="py-3 px-3 text-right font-mono-num text-[13.5px] font-black text-emerald-700 whitespace-nowrap">
                            Rp {{ number_format($stats['total_konten_bonus'], 0, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
    </div><!-- /TAB 2 -->
</div>

<!-- MODAL KONTEN / TIP GA -->
<div class="modal fade" id="modalAddKonten" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 680px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Input Konten, Bonus FYP, Likes &amp; Tip GA</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.konten.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="platform" id="kontenPlatformInput">
                    {{-- Disembunyikan: input manual by laporan tanpa wajib link --}}

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Judul Konten / Tema</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="judul" id="kontenJudulInput" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200" placeholder="Contoh: POV tas muat laptop 14 inch"></div>
                    </div>

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Tim yang Terlibat <span class="text-rose-500">*</span> <span class="text-slate-400 font-normal">(Bisa pilih lebih dari 1 orang)</span></label>
                        <select name="karyawan_ids[]" multiple data-required="Pilih minimal 1 anggota tim" class="select2 w-full text-xs rounded-lg border border-slate-200" data-placeholder="Pilih karyawan / host / content creator...">
                            @foreach($karyawanList as $h)<option value="{{ $h->id }}">{{ $h->nama_lengkap }}{{ $h->jabatan ? ' — ' . $h->jabatan->nama_jabatan : '' }}</option>@endforeach
                        </select>
                    </div>

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="tanggal" value="{{ date('Y-m-d') }}" data-required="Wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tag" class="w-3.5 h-3.5"></i></div>
                            <select name="jenis" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="konten">Konten (Tarif Jenis + Auto FYP &amp; Likes CC)</option>
                                <option value="tip_ga">Tip Giveaway (Default Rp {{ number_format($rateGa, 0, ',', '.') }})</option>
                            </select></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kategori Konten</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                            <select name="kategori_plan" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="">Default (Rp {{ number_format($rateKonten, 0, ',', '.') }})</option>
                                @foreach(($kontenKategoriRates ?? collect())->where('is_aktif', true) as $krCat)
                                    <option value="{{ $krCat->nama_aturan }}">{{ $krCat->nama_aturan }} (Rp {{ number_format($krCat->nominal, 0, ',', '.') }})</option>
                                @endforeach
                            </select></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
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
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Likes (Khusus CC)</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="heart" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="likes" id="kontenLikesInput" value="0" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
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
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 680px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Edit Data Konten / Bonus / Tip GA</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form id="formEditKonten" action="" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="platform" id="ek_platform">
                    {{-- Disembunyikan: edit manual by laporan tanpa link --}}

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
                                @foreach($karyawanList as $h)<option value="{{ $h->id }}">{{ $h->nama_lengkap }}</option>@endforeach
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
                                <option value="bonus_likes">Bonus Likes (Khusus CC)</option>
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

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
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
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Likes (CC)</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="heart" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="likes" id="ek_likes" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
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
            <div class="modal-body p-5 bg-white" x-data="{ fypTab: 'umum' }">
                <div class="flex items-center gap-1.5 p-1 rounded-xl bg-slate-100 border border-slate-200/70 mb-4">
                    <button type="button" @click="fypTab = 'umum'"
                            :class="fypTab === 'umum' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-700'"
                            class="flex-1 h-[32px] px-3 rounded-lg text-xs font-bold transition cursor-pointer">
                        Talent / Host Live (Umum)
                    </button>
                    <button type="button" @click="fypTab = 'cc'"
                            :class="fypTab === 'cc' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-700'"
                            class="flex-1 h-[32px] px-3 rounded-lg text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1.5">
                        <span>Khusus Content Creator (CC)</span>
                        @if(($ccFypTiers ?? collect())->where('is_aktif', true)->isNotEmpty())
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-extrabold bg-pink-100 text-pink-700">{{ ($ccFypTiers ?? collect())->where('is_aktif', true)->count() }}</span>
                        @endif
                    </button>
                </div>

                <form x-show="fypTab === 'umum'" action="{{ route('host-live.konten.fyp-tiers.save') }}" method="POST" class="space-y-4">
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
                                    <td class="py-2 px-3"><input type="text" name="tiers[{{ $tier->id }}][nama_aturan]" value="{{ $tier->nama_aturan }}" required class="w-full h-[34px] px-2.5 text-xs font-semibold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3"><input type="number" name="tiers[{{ $tier->id }}][min_views]" value="{{ $tier->min_views }}" min="1" required class="w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3"><input type="text" name="tiers[{{ $tier->id }}][nominal]" value="{{ $tier->nominal }}" required class="money w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3 text-center"><input type="checkbox" name="tiers[{{ $tier->id }}][is_aktif]" value="1" @checked($tier->is_aktif) class="w-4 h-4 rounded border-slate-300 text-pink-600 cursor-pointer"></td>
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
                            <input type="text" name="new_nama_aturan" placeholder="Nama Tier (mis. FYP > 250K)" class="h-[34px] px-2.5 text-xs rounded-lg border border-slate-200 bg-white">
                            <input type="number" name="new_min_views" min="1" placeholder="Min. Views (mis. 250000)" class="h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            <input type="text" name="new_nominal" placeholder="Nominal Bonus (Rp)" class="money h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                        </div>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Tier FYP</span></button>
                    </div>
                </form>

                <form x-show="fypTab === 'cc'" x-cloak action="{{ route('host-live.konten.cc-fyp-tiers.save') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="rounded-xl bg-pink-50/70 border border-pink-200/80 px-3 py-2 text-[11px] text-pink-900">
                        Nominal di tab ini khusus untuk <strong>Content Creator (CC)</strong> saat video mencapai target views FYP. Jika belum ada tier CC yang aktif, CC otomatis mengikuti tier umum.
                    </div>
                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-600">
                                    <th class="py-2 px-3">Nama Tier CC</th>
                                    <th class="py-2 px-3 w-36">Min. Views</th>
                                    <th class="py-2 px-3 w-40">Nominal Bonus (Rp)</th>
                                    <th class="py-2 px-3 text-center w-20">Aktif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse(($ccFypTiers ?? collect()) as $tier)
                                <tr>
                                    <td class="py-2 px-3"><input type="text" name="tiers[{{ $tier->id }}][nama_aturan]" value="{{ $tier->nama_aturan }}" required class="w-full h-[34px] px-2.5 text-xs font-semibold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3"><input type="number" name="tiers[{{ $tier->id }}][min_views]" value="{{ $tier->min_views }}" min="1" required class="w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3"><input type="text" name="tiers[{{ $tier->id }}][nominal]" value="{{ $tier->nominal }}" required class="money w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3 text-center"><input type="checkbox" name="tiers[{{ $tier->id }}][is_aktif]" value="1" @checked($tier->is_aktif) class="w-4 h-4 rounded border-slate-300 text-pink-600 cursor-pointer"></td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="py-4 px-3 text-center text-xs text-slate-400">Belum ada tier FYP khusus CC. Tambahkan di bawah ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 space-y-2">
                        <div class="text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-pink-600"></i>
                            <span>Tambah Tier FYP Khusus CC <span class="text-slate-400 font-normal">(Opsional)</span></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <input type="text" name="new_nama_aturan" placeholder="Nama Tier (mis. FYP CC > 50K)" class="h-[34px] px-2.5 text-xs rounded-lg border border-slate-200 bg-white">
                            <input type="number" name="new_min_views" min="1" placeholder="Min. Views (mis. 50000)" class="h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            <input type="text" name="new_nominal" placeholder="Nominal Bonus (Rp)" class="money h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                        </div>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Tier FYP CC</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ATUR TIER MINIMAL LIKES (KHUSUS CONTENT CREATOR) -->
<div class="modal fade" id="modalAturLikes" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 680px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white bg-pink-600">
                        <i data-lucide="heart" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Pengaturan Tier Bonus Likes (Khusus Content Creator)</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Hanya diberikan kepada karyawan Content Creator; Host Live tidak mendapat bonus likes</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.konten.like-tiers.save') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-600">
                                    <th class="py-2 px-3">Nama Tier</th>
                                    <th class="py-2 px-3 w-36">Min. Likes</th>
                                    <th class="py-2 px-3 w-40">Nominal Bonus (Rp)</th>
                                    <th class="py-2 px-3 text-center w-20">Aktif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse($likeTiers as $tier)
                                <tr>
                                    <td class="py-2 px-3"><input type="text" name="tiers[{{ $tier->id }}][nama_aturan]" value="{{ $tier->nama_aturan }}" required class="w-full h-[34px] px-2.5 text-xs font-semibold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3"><input type="number" name="tiers[{{ $tier->id }}][min_views]" value="{{ $tier->min_views }}" min="1" required class="w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3"><input type="text" name="tiers[{{ $tier->id }}][nominal]" value="{{ $tier->nominal }}" required class="money w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3 text-center"><input type="checkbox" name="tiers[{{ $tier->id }}][is_aktif]" value="1" @checked($tier->is_aktif) class="w-4 h-4 rounded border-slate-300 text-pink-600 cursor-pointer"></td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="py-4 px-3 text-center text-xs text-slate-400">Belum ada tier bonus likes. Tambahkan tier baru di bawah ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 space-y-2">
                        <div class="text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-pink-600"></i>
                            <span>Tambah Tier Likes Baru <span class="text-slate-400 font-normal">(Opsional)</span></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <input type="text" name="new_nama_aturan" placeholder="Nama Tier (mis. Likes ≥ 1.000)" class="h-[34px] px-2.5 text-xs rounded-lg border border-slate-200 bg-white">
                            <input type="number" name="new_min_views" min="1" placeholder="Min. Likes (mis. 1000)" class="h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            <input type="text" name="new_nominal" placeholder="Nominal Bonus (Rp)" class="money h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                        </div>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Tier Likes</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ATUR TARIF BONUS PER JENIS KONTEN -->
<div class="modal fade" id="modalAturKategoriKonten" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 640px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white bg-indigo-600">
                        <i data-lucide="tags" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Pengaturan Bonus Per Jenis Konten</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Tarif bonus talent (Host/Staff) untuk tiap kategori video (Launching, Nodong, dll.)</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.konten.kategori-rates.save') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-600">
                                    <th class="py-2 px-3">Jenis Konten</th>
                                    <th class="py-2 px-3 w-44">Nominal Bonus (Rp)</th>
                                    <th class="py-2 px-3 text-center w-20">Aktif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse(($kontenKategoriRates ?? collect()) as $katRule)
                                <tr>
                                    <td class="py-2 px-3"><input type="text" name="rates[{{ $katRule->id }}][nama_aturan]" value="{{ $katRule->nama_aturan }}" required class="w-full h-[34px] px-2.5 text-xs font-semibold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3"><input type="text" name="rates[{{ $katRule->id }}][nominal]" value="{{ $katRule->nominal }}" required class="money w-full h-[34px] px-2.5 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></td>
                                    <td class="py-2 px-3 text-center"><input type="checkbox" name="rates[{{ $katRule->id }}][is_aktif]" value="1" @checked($katRule->is_aktif) class="w-4 h-4 rounded border-slate-300 text-indigo-600 cursor-pointer"></td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="py-4 px-3 text-center text-xs text-slate-400">Belum ada tarif jenis konten.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 space-y-2">
                        <div class="text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-indigo-600"></i>
                            <span>Tambah Jenis Konten Baru <span class="text-slate-400 font-normal">(Opsional)</span></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <input type="text" name="new_nama_aturan" placeholder="Nama Jenis (mis. Affiliate)" class="h-[34px] px-2.5 text-xs rounded-lg border border-slate-200 bg-white">
                            <input type="text" name="new_nominal" placeholder="Nominal Bonus (Rp)" class="money h-[34px] px-2.5 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                        </div>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Tarif Jenis</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL RESET DATA KONTEN / BONUS -->
<div class="modal fade" id="modalResetKonten" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white bg-rose-600"><i data-lucide="rotate-ccw" class="w-4 h-4"></i></div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Reset Data Konten &amp; Bonus</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Hapus massal data konten/FYP/Likes berdasarkan periode &amp; jenis</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.konten.reset') }}" method="POST" class="space-y-3" onsubmit="return confirm('Yakin ingin menghapus permanen data konten/bonus sesuai filter ini?');">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Dari <span class="text-rose-500">*</span></label>
                            <input type="text" name="tanggal_dari" value="{{ $tanggalDari }}" required class="flatpickr-date w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200">
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Sampai <span class="text-rose-500">*</span></label>
                            <input type="text" name="tanggal_sampai" value="{{ $tanggalSampai }}" required class="flatpickr-date w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Karyawan</label>
                            <select name="karyawan_id" class="select2 w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200">
                                <option value="">Semua Karyawan</option>
                                @foreach($karyawanList as $h)<option value="{{ $h->id }}" @selected((string) $karyawanId === (string) $h->id)>{{ $h->nama_lengkap }}</option>@endforeach
                            </select>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Data</label>
                            <select name="jenis" class="select2 w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200">
                                <option value="">Semua Jenis</option>
                                <option value="konten">Konten</option>
                                <option value="bonus_fyp">Bonus FYP</option>
                                <option value="bonus_likes">Bonus Likes (CC)</option>
                                <option value="tema_konten">Tema Konten</option>
                                <option value="tip_ga">Tip Giveaway</option>
                            </select>
                        </div>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i><span>Reset Sekarang</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL GENERATE BONUS FYP & LIKES BY LINK -->
<div class="modal fade" id="modalSyncFyp" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white bg-emerald-600"><i data-lucide="refresh-cw" class="w-4 h-4"></i></div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Generate Bonus FYP &amp; Likes By Link</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Cek views &amp; likes terbaru lalu bayar selisih tier tanpa dobel bayar</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.konten.sync-fyp') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Upload Dari <span class="text-rose-500">*</span></label>
                            <input type="text" name="tanggal_dari" value="{{ $tanggalDari }}" data-required="Wajib diisi" class="flatpickr-date w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200">
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Upload Sampai <span class="text-rose-500">*</span></label>
                            <input type="text" name="tanggal_sampai" value="{{ $tanggalSampai }}" data-required="Wajib diisi" class="flatpickr-date w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Catat Bonus Ke Tanggal</label>
                        <input type="text" name="tanggal_bonus" value="{{ $tanggalSampai }}" class="flatpickr-date w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200">
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer bg-emerald-600 hover:bg-emerald-700"><i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Cek Link &amp; Generate</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT LAPORAN VIDEO -->
<div class="modal fade" id="modalEditVideoReport" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 660px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="clapperboard" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Edit Laporan Video</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Perbarui detail video, talent terlibat, dan metrik (bonus otomatis disesuaikan)</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form id="formEditVideoReport" action="" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="field-group sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Judul Konten / Tema <span class="text-rose-500">*</span></label>
                            <input type="text" name="judul" id="ev_judul" data-required="Judul wajib diisi" class="w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200">
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tas / Varian</label>
                            <input type="text" name="nama_tas" id="ev_tas" placeholder="Opsional" class="w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Talent Terlibat <span class="text-rose-500">*</span></label>
                        <select name="karyawan_ids[]" id="ev_talents" multiple data-required="Pilih minimal 1 talent" class="select2 w-full text-xs rounded-lg border border-slate-200">
                            @foreach($karyawanList as $h)<option value="{{ $h->id }}">{{ $h->nama_lengkap }}{{ $h->jabatan ? ' — ' . $h->jabatan->nama_jabatan : '' }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <input type="text" name="tanggal" id="ev_tanggal" data-required="Wajib diisi" class="flatpickr-date w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200">
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kategori Konten</label>
                            <select name="kategori_plan" id="ev_kategori" class="select2 w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200">
                                <option value="">Umum</option>
                                @foreach(($kontenKategoriRates ?? collect())->where('is_aktif', true) as $krCat)
                                    <option value="{{ $krCat->nama_aturan }}">{{ $krCat->nama_aturan }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Views</label>
                            <input type="number" name="views" id="ev_views" min="0" class="w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200">
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Likes</label>
                            <input type="number" name="likes" id="ev_likes" min="0" class="w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200">
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Link Video</label>
                            <input type="url" name="link_konten" id="ev_link" placeholder="https://..." class="w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Perubahan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    async function fetchVideoMetaToFields(url, { statusEl, btn, labelEl, judulEl, viewsEl, likesEl, platformEl }) {
        url = (url || '').trim();
        if (!url) {
            statusEl.removeClass('hidden text-emerald-600 text-slate-500').addClass('text-rose-600').text('Masukkan link video terlebih dahulu.');
            return;
        }
        btn.prop('disabled', true);
        labelEl.text('Mengambil...');
        statusEl.removeClass('hidden text-emerald-600 text-rose-600').addClass('text-slate-500').text('Mengambil metadata video dari link...');
        try {
            const res = await fetch('{{ route('host-live.konten.fetch-meta') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: JSON.stringify({ url }),
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                statusEl.removeClass('text-slate-500 text-emerald-600').addClass('text-amber-600').text(json.error || 'Metadata tidak terbaca otomatis.');
                if (json.platform) platformEl.val(json.platform);
                return;
            }
            if (json.title) judulEl.val(json.title);
            if (json.views && Number(json.views) > 0) viewsEl.val(json.views);
            if (likesEl && json.likes && Number(json.likes) > 0) likesEl.val(json.likes);
            if (json.platform) platformEl.val(json.platform);
            const parts = [];
            if (json.platform) parts.push(json.platform.toUpperCase());
            if (Number(json.views) > 0) parts.push(Number(json.views).toLocaleString('id-ID') + ' views');
            if (Number(json.likes) > 0) parts.push(Number(json.likes).toLocaleString('id-ID') + ' likes');
            statusEl.removeClass('text-slate-500 text-amber-600 text-rose-600').addClass('text-emerald-600').text('Berhasil diambil (' + (parts.join(' · ') || json.source) + ').');
        } catch (err) {
            statusEl.removeClass('text-slate-500 text-emerald-600').addClass('text-rose-600').text('Gagal menghubungi server: ' + err.message);
        } finally {
            btn.prop('disabled', false);
            labelEl.text('Ambil Info');
        }
    }

    $('#btnFetchKontenMeta').on('click', function () {
        fetchVideoMetaToFields($('#kontenLinkInput').val(), {
            statusEl: $('#kontenMetaStatus'), btn: $(this), labelEl: $('#btnFetchMetaLabel'),
            judulEl: $('#kontenJudulInput'), viewsEl: $('#kontenViewsInput'), likesEl: $('#kontenLikesInput'), platformEl: $('#kontenPlatformInput'),
        });
    });

    $('#btnFetchEditKontenMeta').on('click', function () {
        fetchVideoMetaToFields($('#ek_link').val(), {
            statusEl: $('#ek_meta_status'), btn: $(this), labelEl: $('#btnFetchEditMetaLabel'),
            judulEl: $('#ek_judul'), viewsEl: $('#ek_views'), likesEl: $('#ek_likes'), platformEl: $('#ek_platform'),
        });
    });

    function syncKontenBulkSelection() {
        const checkedIds = [];
        $('.konten-row-check:checked').each(function () {
            const val = $(this).val();
            if (!checkedIds.includes(val)) checkedIds.push(val);
        });
        $('#bulkKontenCount').text(checkedIds.length);
        $('#bulkDeleteKontenBtn').prop('disabled', checkedIds.length === 0);
        const container = $('#bulkKontenHiddenInputs').empty();
        checkedIds.forEach(id => container.append('<input type="hidden" name="ids[]" value="' + id + '">'));
    }

    $('#checkAllKonten').on('change', function () {
        $('.konten-row-check').prop('checked', $(this).is(':checked'));
        syncKontenBulkSelection();
    });
    $(document).on('change', '.konten-row-check', function () {
        const id = $(this).val();
        $('.konten-row-check[value="' + id + '"]').prop('checked', $(this).is(':checked'));
        syncKontenBulkSelection();
    });
    $('#formBulkDestroyKonten').on('submit', function (e) {
        const count = $('.konten-row-check:checked').length;
        if (!count || !confirm('Hapus ' + count + ' data konten/bonus terpilih?')) e.preventDefault();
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
        $('#ek_likes').val(d.likes || 0);
        $('#ek_nominal').val(d.nominal).trigger('input');
        $('#ek_judul').val(d.judul || '');
        $('#ek_link').val(d.link || '');
        $('#ek_platform').val(d.platform || '');
        $('#ek_meta_status').addClass('hidden').text('');
        window.TweelyForm?.clearAll('#formEditKonten');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditKonten'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '.btnEditVideoReport', function () {
        const d = $(this).data();
        $('#formEditVideoReport').attr('action', '/operasional/host-live/konten-video/' + d.id);
        $('#ev_judul').val(d.judul || '');
        $('#ev_tas').val(d.tas || '');
        const evTgl = document.getElementById('ev_tanggal');
        if (evTgl?._flatpickr) evTgl._flatpickr.setDate(d.tanggal, true);
        else $('#ev_tanggal').val(d.tanggal || '');
        $('#ev_kategori').val(d.kategori && d.kategori !== 'Umum' ? d.kategori : '').trigger('change');
        $('#ev_views').val(d.views || 0);
        $('#ev_likes').val(d.likes || 0);
        $('#ev_link').val(d.link || '');
        const talents = Array.isArray(d.talents) ? d.talents.map(String) : [];
        $('#ev_talents').val(talents).trigger('change');
        window.TweelyForm?.clearAll('#formEditVideoReport');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditVideoReport'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
