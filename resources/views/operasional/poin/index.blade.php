@extends('layouts.app')
@section('titlepage', 'Negative Point & Denda Warehouse')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $sumberMeta = [
        'manual'                => ['label' => 'Input Manual', 'cls' => 'bg-slate-100 text-slate-700 border-slate-200/70'],
        'otomatis_telat'        => ['label' => 'Akumulasi Telat', 'cls' => 'bg-amber-50 text-amber-700 border-amber-200/70'],
        'otomatis_pulang_cepat' => ['label' => 'Pulang Cepat', 'cls' => 'bg-orange-50 text-orange-700 border-orange-200/70'],
        'otomatis_izin'         => ['label' => 'Izin Larangan / Bentrok', 'cls' => 'bg-rose-50 text-rose-700 border-rose-200/70'],
        'jadwal_kosong'         => ['label' => 'Jadwal Host Kosong', 'cls' => 'bg-sky-50 text-sky-700 border-sky-200/70'],
    ];
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ viewMode: 'list' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="alert-triangle" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Negative Point &amp; Denda Warehouse</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Nilai 1 Poin = <strong class="font-mono-num text-slate-800">Rp {{ number_format($nilaiPerPoin, 0, ',', '.') }}</strong> · Mengikuti Pengaturan Perusahaan &amp; Kebijakan SOP aktif
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Poin &amp; Denda</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Negative Points</span>
            </nav>
            <div class="flex flex-wrap items-center gap-1.5">
                <form action="{{ route('poin.generate') }}" method="POST" class="inline-flex m-0 p-0">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <button type="submit" class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                        <i data-lucide="cpu" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                        <span>Generate ({{ $bulan }})</span>
                    </button>
                </form>
                @if($stats['poin_otomatis'] > 0)
                    <form action="{{ route('poin.reset-generate') }}" method="POST" id="formResetGenerate" class="inline-flex m-0 p-0">
                        @csrf @method('DELETE')
                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                        <button type="submit" class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-rose-50 border border-rose-200/80 hover:bg-rose-100 text-rose-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer" title="Hapus semua poin hasil generate otomatis periode {{ $bulan }}">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>Reset Generate</span>
                        </button>
                    </form>
                @endif
                <button type="button" id="btnOpenWarehouse"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                    <i data-lucide="package-x" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span>Denda Warehouse</span>
                </button>
                <button type="button" id="btnOpenAddPoin"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Input Poin</span>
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
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Poin ({{ $bulan }})</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ number_format($stats['total_poin']) }} Poin</span>
                    <span class="text-[10px] text-white/60 block">Manual: {{ $stats['poin_manual'] }} · Otomatis: {{ $stats['poin_otomatis'] }}</span>
                </div>
                <i data-lucide="award" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Potongan Poin</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_rupiah'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">Periode {{ $bulan }}</span>
                </div>
                <i data-lucide="trending-down" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Denda Tim Warehouse</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_wh'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">{{ $warehouseDenda->count() }} rekap insiden</span>
                </div>
                <i data-lucide="package-x" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Tarif Denda WH (SOP)</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">
                        {{ $whRule ? 'Rp ' . number_format($whRule->nominal, 0, ',', '.') : 'Nonaktif' }}
                    </span>
                    <span class="text-[10px] text-white/60 block">Per temuan · Toleransi: {{ $whRule->toleransi ?? 0 }} temuan</span>
                </div>
                <i data-lucide="sliders" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR (NO-LABEL 12-COL + VIEW SWITCHER) -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <form action="{{ route('poin.index') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="bulan" value="{{ $bulan }}"
                           class="flatpickr-month w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 cursor-pointer focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="lg:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                    <select name="karyawan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Karyawan</option>
                        @foreach($karyawanList as $k)
                            <option value="{{ $k->id }}" @selected($karyawanId == $k->id)>{{ $k->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="filter" class="w-3.5 h-3.5"></i></div>
                    <select name="sumber" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Sumber Poin</option>
                        <option value="manual" @selected($sumber === 'manual')>Input Manual HRD</option>
                        <option value="otomatis_telat" @selected($sumber === 'otomatis_telat')>Akumulasi Telat</option>
                        <option value="otomatis_pulang_cepat" @selected($sumber === 'otomatis_pulang_cepat')>Pulang Cepat Tanpa Izin</option>
                        <option value="otomatis_izin" @selected($sumber === 'otomatis_izin')>Izin Larangan / Bentrok</option>
                        <option value="jadwal_kosong" @selected($sumber === 'jadwal_kosong')>Jadwal Host Kosong</option>
                    </select>
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-3 text-white font-bold text-xs rounded-lg shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer hover:opacity-90"
                            style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Filter</span>
                    </button>
                    @if($karyawanId || $sumber || $bulan !== now()->format('Y-m'))
                        <a href="{{ route('poin.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="text-slate-500 text-[11.5px]">
                Menampilkan <strong class="text-slate-800 font-mono-num">{{ $poinList->count() }}</strong> dari <strong class="font-mono-num">{{ $poinList->total() }}</strong> catatan poin ({{ $bulan }})
            </div>
            <div class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
        </div>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div x-show="viewMode === 'list'" class="space-y-2">
        @forelse($poinList as $p)
            @php
                $sm = $sumberMeta[$p->sumber] ?? ['label' => strtoupper(str_replace('_', ' ', $p->sumber)), 'cls' => 'bg-slate-100 text-slate-700 border-slate-200/70'];
                $nama = $p->karyawan->nama_lengkap ?? '-';
                $initials = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
            @endphp
            <div class="bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Karyawan & Tanggal -->
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-xs border border-slate-200/80 bg-slate-50"
                             style="color: {{ $themeColor1 }};">
                            {{ $initials ?: 'P' }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $nama }}</h3>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono-num text-[10px] font-bold shrink-0">{{ $p->karyawan->divisi->kode_divisi ?? '-' }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 mb-0 flex items-center gap-1.5 font-mono-num">
                                <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                                <span>{{ $p->tanggal->format('d M Y') }}</span>
                            </p>
                        </div>
                    </div>

                    <!-- Sumber & Pelanggaran -->
                    <div class="lg:col-span-4 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-1 min-w-0">
                        <div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10.5px] font-bold {{ $sm['cls'] }}">
                                {{ $sm['label'] }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-600 truncate mb-0">
                            @if($p->masterPelanggaran)
                                <span class="font-semibold text-slate-800">{{ $p->masterPelanggaran->nama_pelanggaran }}</span>
                                @if($p->keterangan) &middot; {{ $p->keterangan }} @endif
                            @else
                                {{ $p->keterangan ?: '-' }}
                            @endif
                        </p>
                    </div>

                    <!-- Poin & Nilai Rupiah -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-black font-mono-num text-rose-600">-{{ $p->poin }} Poin</span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="text-xs font-extrabold font-mono-num text-slate-900">Rp {{ number_format($p->nilai_rupiah, 0, ',', '.') }}</span>
                        </div>
                        <span class="text-[10.5px] text-slate-400">Periode {{ $p->periode_bulan }}</span>
                    </div>

                    <!-- Aksi -->
                    <div class="lg:col-span-1 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-end">
                        <form action="{{ route('poin.destroy', $p) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus Poin">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="award" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada negative point</h4>
                <p class="text-xs text-slate-400 mt-0.5">Tidak ada catatan pelanggaran pada periode {{ $bulan }}.</p>
            </div>
        @endforelse
    </div>

    <!-- 5. TABLE VIEW -->
    <div x-show="viewMode === 'table'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="list" class="w-3.5 h-3.5"></i> Daftar Negative Point Karyawan ({{ $bulan }})</span>
                                <span class="text-[11px] font-mono-num text-white/80">Total: {{ $poinList->total() }} Record</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Karyawan</th>
                        <th class="py-2 px-3">Sumber / Pelanggaran</th>
                        <th class="py-2 px-3 text-center">Poin</th>
                        <th class="py-2 px-3 text-right">Nilai Potongan</th>
                        <th class="py-2 px-3">Keterangan</th>
                        <th class="py-2 px-3 text-center w-16">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($poinList as $p)
                        @php $sm = $sumberMeta[$p->sumber] ?? ['label' => strtoupper(str_replace('_', ' ', $p->sumber)), 'cls' => 'bg-slate-100 text-slate-700']; @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num">{{ $p->tanggal->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $p->karyawan->nama_lengkap ?? '-' }} <span class="text-[10.5px] text-slate-400">({{ $p->karyawan->divisi->kode_divisi ?? '-' }})</span></td>
                            <td class="py-1.5 px-3">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold border {{ $sm['cls'] }}">{{ $sm['label'] }}</span>
                                @if($p->masterPelanggaran)
                                    <span class="ml-1 text-slate-700 font-semibold">{{ $p->masterPelanggaran->nama_pelanggaran }}</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold text-rose-600">{{ $p->poin }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-slate-800">Rp {{ number_format($p->nilai_rupiah, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-slate-500 whitespace-normal max-w-xs">{{ $p->keterangan ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('poin.destroy', $p) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                    <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400 text-xs">Belum ada negative point pada periode {{ $bulan }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $poinList->links() }}</div>

    <!-- 6. DENDA KOLEKTIF TIM WAREHOUSE -->
    <div id="warehouse" class="scroll-mt-24 rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="6" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="package-x" class="w-3.5 h-3.5"></i> Denda Kolektif Tim Warehouse ({{ $bulan }})</span>
                                <span class="text-[11px] font-mono-num text-white/80">{{ $warehouseDenda->count() }} Insiden</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Tanggal Temuan</th>
                        <th class="py-2 px-3 text-center">Temuan (Toleransi)</th>
                        <th class="py-2 px-3 text-right">Total Denda</th>
                        <th class="py-2 px-3 text-right">Potongan / Orang</th>
                        <th class="py-2 px-3">Anggota Terkena</th>
                        <th class="py-2 px-3 text-center w-16">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($warehouseDenda as $wd)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num">{{ $wd->tanggal_temuan->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold">{{ $wd->jumlah_temuan }} <span class="text-slate-400 font-normal">(tol. {{ $wd->toleransi }})</span></td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-rose-600">Rp {{ number_format($wd->total_denda, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-slate-800">Rp {{ number_format($wd->denda_per_orang, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 whitespace-normal max-w-md">
                                @foreach($wd->items as $it)
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10.5px] font-semibold mr-1 mb-0.5">{{ $it->karyawan->nama_lengkap ?? '-' }}</span>
                                @endforeach
                            </td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('poin.warehouse.destroy', $wd) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                    <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada denda kolektif Tim Warehouse pada periode {{ $bulan }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL INPUT POIN MANUAL -->
<div class="modal fade" id="modalAddPoin" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="award" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Input Poin Pelanggaran Manual</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Catat negative point karyawan berdasarkan master pelanggaran SOP</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('poin.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Karyawan <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                        <select name="karyawan_id" data-required="Karyawan wajib dipilih" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="">-- Pilih Karyawan --</option>
                            @foreach($karyawanList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_lengkap }}{{ $k->divisi ? ' (' . $k->divisi->nama_divisi . ')' : '' }}</option>
                            @endforeach
                        </select></div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Pelanggaran (SOP)</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="alert-octagon" class="w-3.5 h-3.5"></i></div>
                        <select name="master_pelanggaran_id" id="mpSelect" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="">-- Custom / Lainnya --</option>
                            @foreach($pelanggaranList as $mp)
                                <option value="{{ $mp->id }}" data-poin="{{ $mp->poin_default }}">{{ $mp->nama_pelanggaran }} ({{ $mp->poin_default }} poin)</option>
                            @endforeach
                        </select></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="tanggal" value="{{ date('Y-m-d') }}" data-required="Tanggal wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah Poin <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="award" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="poin" id="mpPoinInput" value="1" min="1" data-required="Poin wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="keterangan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200" placeholder="Catatan kejadian"></div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Poin</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KALKULATOR DENDA KOLEKTIF TIM WAREHOUSE -->
<div class="modal fade" id="modalWarehouse" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="package-x" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Kalkulator Denda Kolektif Warehouse</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Otomatis pilih karyawan divisi Tim Warehouse (dapat diubah manual)</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('poin.warehouse.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Temuan <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="tanggal_temuan" value="{{ date('Y-m-d') }}" data-required="Tanggal wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah Temuan <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="package-x" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="jumlah_temuan" value="2" min="1" data-required="Jumlah wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Anggota Tim Warehouse <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="users" class="w-3.5 h-3.5"></i></div>
                        <select name="karyawan_ids[]" multiple data-required="Minimal 1 anggota" class="select2 w-full pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            @foreach($karyawanList as $k)
                                <option value="{{ $k->id }}" @selected($k->divisi?->is_warehouse)>{{ $k->nama_lengkap }}{{ $k->divisi ? ' (' . $k->divisi->nama_divisi . ')' : '' }}</option>
                            @endforeach
                        </select></div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="keterangan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200" placeholder="Rekap kesalahan packing / stok"></div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Hitung &amp; Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $('#btnOpenAddPoin').on('click', function () {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddPoin'), { backdrop: 'static', keyboard: false }).show();
    });
    $('#btnOpenWarehouse').on('click', function () {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalWarehouse'), { backdrop: 'static', keyboard: false }).show();
    });
    $('#mpSelect').on('change', function () {
        const poin = $(this).find(':selected').data('poin');
        if (poin !== undefined) {
            $('#mpPoinInput').val(poin);
        }
    });
    $('#formResetGenerate').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: 'Reset hasil generate {{ $bulan }}?',
            text: 'Semua poin otomatis (telat, pulang cepat, izin larangan, jadwal kosong) periode ini akan dihapus. Input manual tetap aman.',
            icon: 'warning',
            showCancelButton: true,
            reverseButtons: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Ya, Reset!',
            cancelButtonText: 'Batal'
        }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
</script>
@endpush
