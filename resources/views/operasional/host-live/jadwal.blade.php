@extends('layouts.app')
@section('titlepage', 'Jadwal 6 Shift Host Live')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="calendar-clock" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Jadwal 6 Shift Host Live</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Penjadwalan Shopee &amp; TikTok, split shift, serta pencatatan backup jadwal kosong (SOP 4 poin)
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-2xs">
                <a href="{{ route('host-live.jadwal', ['view' => 'roster', 'tanggal' => $tanggal, 'platform' => $activePlatform]) }}"
                   class="h-[30px] px-3 rounded-md text-xs font-bold inline-flex items-center gap-1.5 transition {{ $viewMode === 'roster' ? 'text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}"
                   @if($viewMode === 'roster') style="background-color: {{ $themeColor1 }};" @endif>
                    <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i><span>Roster Board</span>
                </a>
                <a href="{{ route('host-live.jadwal', ['view' => 'harian', 'tanggal' => $tanggal, 'platform' => $platform]) }}"
                   class="h-[30px] px-3 rounded-md text-xs font-bold inline-flex items-center gap-1.5 transition {{ $viewMode === 'harian' ? 'text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}"
                   @if($viewMode === 'harian') style="background-color: {{ $themeColor1 }};" @endif>
                    <i data-lucide="list" class="w-3.5 h-3.5"></i><span>Daftar Harian</span>
                </a>
            </div>
            <a href="{{ route('host-live.jadwal.cetak', ['view' => $viewMode, 'tanggal' => $tanggal, 'platform' => $viewMode === 'roster' ? $activePlatform : $platform, 'karyawan_id' => $karyawanId]) }}"
               target="_blank"
               class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs">
                <i data-lucide="printer" class="w-3.5 h-3.5 text-slate-500"></i><span>Cetak</span>
            </a>
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalJadwalHost"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs cursor-pointer"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Atur Jadwal Shift</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Terjadwal</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['terjadwal'] }}</span>
                    <span class="text-[10px] text-white/55 block">
                        {{ $viewMode === 'roster' ? ($weekStart->format('d M') . ' – ' . $weekEnd->format('d M Y')) : ('Tanggal ' . $tanggal) }}
                    </span>
                </div>
                <i data-lucide="calendar" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Selesai</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['selesai'] }}</span>
                    <span class="text-[10px] text-white/55 block">Shift terlaksana</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Backup</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['backup'] }}</span>
                    <span class="text-[10px] text-white/55 block">Host lain / kantor / freelancer</span>
                </div>
                <i data-lucide="repeat" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Kosong</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['kosong'] }}</span>
                    <span class="text-[10px] text-white/55 block">Tidak terbackup</span>
                </div>
                <i data-lucide="alert-triangle" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    @if($viewMode === 'roster')
        <!-- 3A. ROSTER BOARD MINGGUAN (7 HARI x 6 SHIFT) -->
        <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
            {{-- Platform Tabs + Filter Host --}}
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-1.5 flex-wrap">
                    @foreach($platforms as $pf)
                        <a href="{{ route('host-live.jadwal', ['view' => 'roster', 'tanggal' => $tanggal, 'platform' => $pf->kode, 'karyawan_id' => $karyawanId]) }}"
                           class="h-[34px] px-3.5 rounded-lg text-xs font-bold inline-flex items-center gap-1.5 border transition {{ $activePlatform === $pf->kode ? 'text-white border-transparent shadow-xs' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}"
                           @if($activePlatform === $pf->kode) style="background-color: {{ $themeColor1 }};" @endif>
                            <i data-lucide="tv" class="w-3.5 h-3.5"></i>
                            <span>{{ $pf->nama }}</span>
                        </a>
                    @endforeach
                </div>
                <form action="{{ route('host-live.jadwal') }}" method="GET" class="m-0">
                    <input type="hidden" name="view" value="roster">
                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                    <input type="hidden" name="platform" value="{{ $activePlatform }}">
                    <div class="relative min-w-[190px]">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                        <select name="karyawan_id" onchange="this.form.submit()" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                            <option value="">Semua Host Live</option>
                            @foreach($hosts as $h)
                                <option value="{{ $h->id }}" @selected((string) $karyawanId === (string) $h->id)>{{ $h->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            {{-- Navigasi Minggu & Salin Minggu Lalu --}}
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden">
                    <a href="{{ route('host-live.jadwal', ['view' => 'roster', 'tanggal' => $weekStart->copy()->subWeek()->toDateString(), 'platform' => $activePlatform, 'karyawan_id' => $karyawanId]) }}"
                       class="h-[34px] w-8 inline-flex items-center justify-center text-slate-600 hover:bg-slate-50 border-r border-slate-200" title="Minggu Sebelumnya">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </a>
                    <span class="px-3 text-xs font-bold text-slate-800 font-mono-num">
                        {{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M Y') }}
                    </span>
                    <a href="{{ route('host-live.jadwal', ['view' => 'roster', 'tanggal' => $weekStart->copy()->addWeek()->toDateString(), 'platform' => $activePlatform, 'karyawan_id' => $karyawanId]) }}"
                       class="h-[34px] w-8 inline-flex items-center justify-center text-slate-600 hover:bg-slate-50 border-l border-slate-200" title="Minggu Berikutnya">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <a href="{{ route('host-live.jadwal', ['view' => 'roster', 'tanggal' => now()->toDateString(), 'platform' => $activePlatform, 'karyawan_id' => $karyawanId]) }}"
                   class="h-[34px] px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 inline-flex items-center">
                    Minggu Ini
                </a>

                <form action="{{ route('host-live.jadwal.copy-week') }}" method="POST" id="formCopyWeek" class="inline-flex m-0">
                    @csrf
                    <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
                    <input type="hidden" name="platform" value="{{ $activePlatform }}">
                    <button type="submit" class="h-[34px] px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-700 inline-flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="copy" class="w-3.5 h-3.5 text-slate-500"></i><span>Salin Minggu Lalu</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            @php
                $hostPalettes = [
                    ['bg' => 'bg-pink-50 border-pink-200/80 text-pink-900', 'dot' => 'bg-pink-500'],
                    ['bg' => 'bg-sky-50 border-sky-200/80 text-sky-900', 'dot' => 'bg-sky-500'],
                    ['bg' => 'bg-violet-50 border-violet-200/80 text-violet-900', 'dot' => 'bg-violet-500'],
                    ['bg' => 'bg-emerald-50 border-emerald-200/80 text-emerald-900', 'dot' => 'bg-emerald-500'],
                    ['bg' => 'bg-amber-50 border-amber-200/80 text-amber-900', 'dot' => 'bg-amber-500'],
                    ['bg' => 'bg-indigo-50 border-indigo-200/80 text-indigo-900', 'dot' => 'bg-indigo-500'],
                ];
            @endphp
            {{-- Mode Klik Cepat (Opsional Paint Mode) --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-bold text-slate-600 mr-1">Klik Cepat:</span>
                    <button type="button" data-brush="" class="btnBrush h-7 px-2.5 rounded-lg text-[11px] font-bold border transition cursor-pointer inline-flex items-center gap-1.5 bg-slate-900 text-white border-slate-900">
                        <i data-lucide="mouse-pointer" class="w-3 h-3"></i><span>Normal (Modal)</span>
                    </button>
                    @foreach($hosts as $h)
                        @php $hc = $h->badgeColor(); @endphp
                        <button type="button" data-brush="{{ $h->id }}" data-brush-name="{{ $h->nama_lengkap }}" data-brush-color="{{ $hc }}"
                                class="btnBrush h-7 px-2.5 rounded-lg text-[11px] font-bold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition cursor-pointer inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $hc }};"></span>
                            <span>{{ $h->nama_lengkap }}</span>
                        </button>
                    @endforeach
                    <button type="button" data-brush="__clear__" data-brush-name="Kosongkan"
                            class="btnBrush h-7 px-2.5 rounded-lg text-[11px] font-bold border border-rose-200 bg-rose-50/60 text-rose-700 hover:bg-rose-100 transition cursor-pointer inline-flex items-center gap-1">
                        <i data-lucide="eraser" class="w-3 h-3"></i><span>Kosongkan</span>
                    </button>
                </div>
                <span id="brushHint" class="text-[10.5px] text-slate-400">Pilih host untuk langsung klik-klik slot tanpa modal.</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[920px]">
                    <thead>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-white" style="background-color: {{ $themeColor1 }};">
                            <th class="py-2.5 px-3 w-40 sticky left-0 z-10" style="background-color: {{ $themeColor2 }};">Shift / Hari</th>
                            @foreach($weekDays as $day)
                                @php $isToday = $day->isToday(); @endphp
                                <th class="py-2.5 px-2 text-center border-l border-white/15 {{ $isToday ? 'bg-black/15' : '' }}">
                                    <div>{{ $day->translatedFormat('D') }}</div>
                                    <div class="text-[10.5px] font-mono-num font-semibold {{ $isToday ? 'text-amber-200' : 'text-white/80' }}">
                                        {{ $day->format('d/m') }}@if($isToday) · Hari Ini @endif
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 text-xs">
                        @foreach($shifts as $sh)
                            <tr class="divide-x divide-slate-100">
                                <td class="py-2.5 px-3 bg-slate-50/90 sticky left-0 z-10 align-middle">
                                    <div class="font-bold text-slate-800">Shift {{ $sh->shift_ke }}</div>
                                    <div class="text-[10.5px] font-mono-num text-slate-500">{{ substr($sh->jam_mulai, 0, 5) }}–{{ substr($sh->jam_selesai, 0, 5) }}</div>
                                </td>
                                @foreach($weekDays as $day)
                                    @php
                                        $tglStr = $day->format('Y-m-d');
                                        $sc = $rosterMap->get($tglStr . '_' . $sh->id);
                                        $scColor = $sc?->karyawan?->badgeColor() ?? '#EC4899';
                                    @endphp
                                    <td class="p-1.5 align-top {{ $day->isToday() ? 'bg-pink-50/20' : '' }}">
                                        @if($sc)
                                            <button type="button"
                                                    class="w-full text-left rounded-lg border px-2.5 py-2 transition hover:shadow-xs cursor-pointer btnRosterCell text-slate-900"
                                                    style="background-color: {{ $scColor }}16; border-color: {{ $scColor }}55;"
                                                    data-id="{{ $sc->id }}"
                                                    data-tanggal="{{ $tglStr }}"
                                                    data-tanggal-label="{{ $day->translatedFormat('l, d M Y') }}"
                                                    data-shift="{{ $sh->id }}"
                                                    data-shift-label="Shift {{ $sh->shift_ke }} ({{ substr($sh->jam_mulai, 0, 5) }}–{{ substr($sh->jam_selesai, 0, 5) }})"
                                                    data-platform="{{ $activePlatform }}"
                                                    data-karyawan="{{ $sc->karyawan_id }}"
                                                    data-status="{{ $sc->status }}"
                                                    data-backup-tipe="{{ $sc->backup_tipe }}"
                                                    data-backup-oleh="{{ $sc->backup_oleh_karyawan_id }}"
                                                    data-catatan="{{ $sc->catatan }}">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $scColor }};"></span>
                                                    <span class="font-bold text-[11px] truncate">{{ $sc->karyawan->nama_lengkap ?? '-' }}</span>
                                                </div>
                                                <div class="mt-1 flex items-center justify-between gap-1">
                                                    @if($sc->backup_tipe !== 'none')
                                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9.5px] font-bold truncate">
                                                            Backup{{ $sc->backupOleh ? ': ' . \Illuminate\Support\Str::words($sc->backupOleh->nama_lengkap, 2, '') : '' }}
                                                        </span>
                                                    @else
                                                        <span class="text-[10px] opacity-70">{{ ucfirst($sc->status) }}</span>
                                                    @endif
                                                    <i data-lucide="pencil" class="w-2.5 h-2.5 opacity-40 shrink-0"></i>
                                                </div>
                                            </button>
                                        @else
                                            <button type="button"
                                                    class="w-full h-[50px] rounded-lg border border-dashed border-slate-200 hover:border-slate-400 hover:bg-slate-50 text-slate-400 hover:text-slate-600 text-[10.5px] font-semibold inline-flex items-center justify-center gap-1 cursor-pointer transition btnRosterCell"
                                                    data-id=""
                                                    data-tanggal="{{ $tglStr }}"
                                                    data-tanggal-label="{{ $day->translatedFormat('l, d M Y') }}"
                                                    data-shift="{{ $sh->id }}"
                                                    data-shift-label="Shift {{ $sh->shift_ke }} ({{ substr($sh->jam_mulai, 0, 5) }}–{{ substr($sh->jam_selesai, 0, 5) }})"
                                                    data-platform="{{ $activePlatform }}"
                                                    data-karyawan=""
                                                    data-status="terjadwal"
                                                    data-backup-tipe="none"
                                                    data-backup-oleh=""
                                                    data-catatan="">
                                                <i data-lucide="plus" class="w-3 h-3"></i><span>Kosong</span>
                                            </button>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Ringkasan Beban Shift Per Host Minggu Ini --}}
            <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-wrap items-center gap-2 text-[11px]">
                <span class="font-bold text-slate-600">Beban Minggu Ini:</span>
                @foreach($hosts as $h)
                    @php $cnt = $hostCounts[$h->id] ?? 0; $hc = $h->badgeColor(); @endphp
                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-700 font-semibold font-mono-num inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $hc }};"></span>
                        <span>{{ $h->nama_lengkap }}: <span class="font-bold text-slate-900" data-host-count-id="{{ $h->id }}">{{ $cnt }}</span> shift</span>
                    </span>
                @endforeach
            </div>
        </div>
    @else
        <!-- 3B. FILTER TOOLBAR (V2 NO-LABEL, h-[34px], LUCIDE ICON PREFIX) -->
        <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
            <form action="{{ route('host-live.jadwal') }}" method="GET" class="w-full">
                <input type="hidden" name="view" value="harian">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                    <div class="lg:col-span-3 relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="tanggal" value="{{ $tanggal }}" class="flatpickr-date w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                    </div>
                    <div class="lg:col-span-3 relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tv" class="w-3.5 h-3.5"></i></div>
                        <select name="platform" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            <option value="">Semua Platform</option>
                            @foreach($platforms as $pf)
                                <option value="{{ $pf->kode }}" @selected($platform === $pf->kode)>{{ $pf->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-4 relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                        <select name="karyawan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            <option value="">Semua Host Live</option>
                            @foreach($hosts as $h)
                                <option value="{{ $h->id }}" @selected((string) $karyawanId === (string) $h->id)>{{ $h->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2 flex items-center gap-1.5">
                        <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                            <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Tampilkan</span>
                        </button>
                        @if($platform || $karyawanId || $tanggal !== now()->format('Y-m-d'))
                            <a href="{{ route('host-live.jadwal', ['view' => 'harian']) }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <!-- 4. TABLE VIEW -->
        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse whitespace-nowrap">
                    <thead>
                        <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                            <th colspan="7" class="px-3.5 py-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="radio" class="w-3.5 h-3.5 text-white/80"></i> Jadwal Live Tanggal {{ \Carbon\Carbon::parse($tanggal)->format('d/m/Y') }}</span>
                                    <span class="text-[11px] font-mono-num text-white/80">Total: {{ $schedules->count() }} Slot</span>
                                </div>
                            </th>
                        </tr>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                            <th class="py-2 px-3">Platform</th>
                            <th class="py-2 px-3">Shift &amp; Jam</th>
                            <th class="py-2 px-3">Host Utama</th>
                            <th class="py-2 px-3">Backup Oleh</th>
                            <th class="py-2 px-3 text-center">Status</th>
                            <th class="py-2 px-3">Catatan</th>
                            <th class="py-2 px-3 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($schedules as $sc)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-1.5 px-3 uppercase font-bold">{{ $sc->platform }}</td>
                                <td class="py-1.5 px-3 font-mono-num">Shift {{ $sc->shift->shift_ke ?? '-' }} ({{ substr($sc->shift->jam_mulai ?? '', 0, 5) }}–{{ substr($sc->shift->jam_selesai ?? '', 0, 5) }})</td>
                                <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $sc->karyawan->nama_lengkap ?? '-' }}</td>
                                <td class="py-1.5 px-3">
                                    @if($sc->backup_tipe !== 'none')
                                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-bold text-[10.5px]">
                                            {{ str_replace('_', ' ', ucfirst($sc->backup_tipe)) }}{{ $sc->backupOleh ? ': ' . $sc->backupOleh->nama_lengkap : '' }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-1.5 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10.5px]">{{ ucfirst($sc->status) }}</span>
                                </td>
                                <td class="py-1.5 px-3 text-slate-500">{{ $sc->catatan ?? '-' }}</td>
                                <td class="py-1.5 px-3">
                                    <div class="flex items-center justify-center gap-1">
                                        <button type="button" class="px-2 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold text-[10.5px] cursor-pointer btnBackup"
                                                data-id="{{ $sc->id }}"
                                                data-karyawan="{{ $sc->karyawan_id }}"
                                                data-status="{{ $sc->status }}"
                                                data-backup-tipe="{{ $sc->backup_tipe !== 'none' ? $sc->backup_tipe : 'host_lain' }}"
                                                data-backup-oleh="{{ $sc->backup_oleh_karyawan_id }}"
                                                data-catatan="{{ $sc->catatan }}">Backup</button>
                                        @if($sc->backup_tipe !== 'none')
                                            <form action="{{ route('host-live.jadwal.backup.cancel', $sc) }}" method="POST" class="inline-flex m-0 p-0 cancel-backup-form">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-2 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10.5px] cursor-pointer" title="Batalkan Backup">Batal</button>
                                            </form>
                                        @endif
                                        <form action="{{ route('host-live.jadwal.destroy', $sc) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-10 text-center text-slate-400 text-xs">Belum ada jadwal pada tanggal ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- MODAL TAMBAH JADWAL -->
<div class="modal fade" id="modalJadwalHost" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Atur Jadwal Shift Host Live</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.jadwal.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal" value="{{ $tanggal }}" data-required="Tanggal wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Platform</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tv" class="w-3.5 h-3.5"></i></div>
                                <select name="platform" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="shopee">Shopee</option>
                                <option value="tiktok">TikTok</option>
                            </select>
                            </div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Shift (1–6) <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="radio" class="w-3.5 h-3.5"></i></div>
                            <select name="host_shift_id" data-required="Shift wajib dipilih" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}">Shift {{ $s->shift_ke }} ({{ substr($s->jam_mulai, 0, 5) }}–{{ substr($s->jam_selesai, 0, 5) }})</option>
                            @endforeach
                        </select>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Host Live <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="karyawan_id" data-required="Pilih Host Live terlebih dahulu" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            <option value="">-- Pilih Host Live --</option>
                            @foreach($hosts as $h)
                                <option value="{{ $h->id }}">{{ $h->nama_lengkap }}</option>
                            @endforeach
                        </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL BACKUP JADWAL -->
<div class="modal fade" id="modalBackup" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Catat Backup / Jadwal Kosong</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="" method="POST" id="formBackup" class="space-y-3 v2-validate" novalidate>
                    @csrf @method('PUT')
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Tipe Backup</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i></div>
                            <select name="backup_tipe" id="bk_tipe" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="host_lain">Dibackup Host Live Lain</option>
                            <option value="staff_kantor">Dibackup Staff Kantor (Picu 4 Poin Host Lain)</option>
                            <option value="freelancer">Dibackup Freelancer (Picu 4 Poin Host Lain)</option>
                        </select>
                        </div>
                    </div>
                    <div class="field-group" id="bk_pengganti_wrap">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1" id="bk_pengganti_label">Host Live Pengganti</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="backup_oleh_karyawan_id" id="bk_pengganti" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="">-- Pilih Pengganti --</option>
                        </select>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Slot</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i></div>
                            <select name="status" id="bk_status" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="terjadwal">Terjadwal (Ada Pengganti)</option>
                            <option value="kosong">Kosong</option>
                        </select>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Catatan</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="edit-3" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="catatan" id="bk_catatan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Backup</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- MODAL QUICK SLOT ROSTER -->
<div class="modal fade" id="modalRosterSlot" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div>
                    <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="rs_title">Atur Slot Roster</h5>
                    <p class="text-[11px] text-slate-500 mb-0" id="rs_sub">-</p>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white space-y-3">
                <input type="hidden" id="rs_id">
                <input type="hidden" id="rs_tanggal">
                <input type="hidden" id="rs_platform">
                <input type="hidden" id="rs_shift">
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Host Live Utama</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                        <select id="rs_karyawan" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="">-- Kosongkan Slot --</option>
                            @foreach($hosts as $h)
                                <option value="{{ $h->id }}">{{ $h->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="field-group">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Catatan</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="edit-3" class="w-3.5 h-3.5"></i></div>
                        <input type="text" id="rs_catatan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200" placeholder="Opsional...">
                    </div>
                </div>
                <div id="rs_backup_actions" class="hidden pt-2 flex flex-wrap items-center gap-2 border-t border-slate-100">
                    <button type="button" id="btnOpenBackupFromRoster" class="h-[32px] px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="repeat" class="w-3.5 h-3.5"></i><span>Catat / Ubah Backup</span>
                    </button>
                    <form id="rs_cancel_backup_form" action="" method="POST" class="hidden inline-flex m-0">
                        @csrf @method('DELETE')
                        <button type="submit" class="h-[32px] px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="undo-2" class="w-3.5 h-3.5"></i><span>Batalkan Backup</span>
                        </button>
                    </form>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" id="btnSaveRosterSlot" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Slot</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('myscript')
@php
    $kategoriMap = \App\Models\KategoriSop::pluck('nama_kategori', 'kode');
    $backupKaryawanPool = $allStaff->map(function ($st) use ($kategoriMap) {
        $katLabel = $kategoriMap[$st->kategori_kerja] ?? match (true) {
            $st->isHostLive() => 'Host Live',
            $st->isContentCreator() => 'Content Creator',
            default => 'Manajemen',
        };
        $jabatan = $st->jabatan?->nama_jabatan;
        $meta = $jabatan ? ($katLabel . ' / ' . $jabatan) : $katLabel;
        return [
            'id' => $st->id,
            'nama' => $st->nama_lengkap,
            'meta' => $meta,
            'is_host' => $st->isHostLive(),
        ];
    })->values();
@endphp
<script>
    const BACKUP_POOL = @json($backupKaryawanPool);
    let currentScheduleHostId = null;

    function syncBackupPengganti(selectedId = '') {
        const tipe = $('#bk_tipe').val();
        const $wrap = $('#bk_pengganti_wrap');
        const $select = $('#bk_pengganti');

        if (tipe === 'freelancer') {
            $wrap.hide();
            $select.removeAttr('data-required').prop('required', false).val('').trigger('change');
            return;
        }

        $wrap.show();
        const isHostMode = tipe === 'host_lain';
        $('#bk_pengganti_label').html(isHostMode
            ? 'Host Live Pengganti <span class="text-rose-500">*</span>'
            : 'Staff Kantor Pengganti <span class="text-rose-500">*</span>');

        const filtered = BACKUP_POOL.filter(k => isHostMode
            ? (k.is_host && Number(k.id) !== Number(currentScheduleHostId))
            : !k.is_host);

        $select.empty();
        $select.append(new Option(
            isHostMode ? '-- Pilih Host Live Pengganti --' : '-- Pilih Staff Kantor Pengganti --',
            ''
        ));
        filtered.forEach(k => {
            const label = k.nama + ' · ' + k.meta;
            $select.append(new Option(label, k.id, false, String(k.id) === String(selectedId)));
        });
        $select.attr('data-required', isHostMode ? 'Pilih Host Live pengganti' : 'Pilih Staff Kantor pengganti')
            .prop('required', true)
            .trigger('change');
    }

    $('#bk_tipe').on('change', function () {
        syncBackupPengganti('');
    });

    $('.btnBackup').on('click', function () {
        const d = $(this).data();
        currentScheduleHostId = d.karyawan || null;
        $('#formBackup').attr('action', '/operasional/host-live/jadwal/' + d.id + '/backup');
        $('#bk_tipe').val(d.backupTipe || 'host_lain').trigger('change.select2');
        syncBackupPengganti(d.backupOleh || '');
        $('#bk_status').val(d.status || 'terjadwal').trigger('change');
        $('#bk_catatan').val(d.catatan || '');
        window.TweelyForm?.clearAll('#formBackup');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalBackup')).show();
    });
    $('.cancel-backup-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Batalkan backup jadwal ini?', text: 'Slot akan kembali ke host terjadwal semula.', icon: 'question', showCancelButton: true, confirmButtonColor: '{{ $themeColor1 }}', confirmButtonText: 'Ya, Batalkan!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Hapus jadwal ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: 'Ya, Hapus!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });

    // ROSTER BOARD HANDLERS + QUICK PAINT MODE
    const ROSTER_PALETTES = [
        { bg: 'bg-pink-50 border-pink-200/80 text-pink-900', dot: 'bg-pink-500' },
        { bg: 'bg-sky-50 border-sky-200/80 text-sky-900', dot: 'bg-sky-500' },
        { bg: 'bg-violet-50 border-violet-200/80 text-violet-900', dot: 'bg-violet-500' },
        { bg: 'bg-emerald-50 border-emerald-200/80 text-emerald-900', dot: 'bg-emerald-500' },
        { bg: 'bg-amber-50 border-amber-200/80 text-amber-900', dot: 'bg-amber-500' },
        { bg: 'bg-indigo-50 border-indigo-200/80 text-indigo-900', dot: 'bg-indigo-500' },
    ];
    let activeBrush = ''; // '' = Normal (Modal), '__clear__' = Kosongkan, '<id>' = Host ID

    function refreshRosterCounts() {
        const counts = {};
        $('.btnRosterCell').each(function () {
            const kid = $(this).attr('data-karyawan');
            if (kid) counts[kid] = (counts[kid] || 0) + 1;
        });
        $('[data-host-count-id]').each(function () {
            const id = $(this).attr('data-host-count-id');
            $(this).text(counts[id] || 0);
        });
    }

    function setActiveBrush(val) {
        activeBrush = val || '';
        $('.btnBrush').each(function () {
            const b = String($(this).attr('data-brush') || '');
            const isActive = b === activeBrush;
            if (b === '') {
                $(this).toggleClass('bg-slate-900 text-white border-slate-900', isActive)
                       .toggleClass('bg-white text-slate-600 border-slate-200', !isActive);
            } else if (b === '__clear__') {
                $(this).toggleClass('bg-rose-600 text-white border-rose-600', isActive)
                       .toggleClass('bg-rose-50/60 text-rose-700 border-rose-200', !isActive);
            } else {
                const c = $(this).data('brushColor') || '{{ $themeColor1 }}';
                $(this).toggleClass('text-white border-transparent shadow-xs', isActive)
                       .toggleClass('bg-white text-slate-700 border-slate-200', !isActive)
                       .css('background-color', isActive ? c : '');
            }
        });
        if (activeBrush === '__clear__') {
            $('#brushHint').text('Mode Kosongkan aktif: klik sel untuk hapus jadwal.');
        } else if (activeBrush) {
            const name = $('.btnBrush[data-brush="' + activeBrush + '"]').data('brushName') || 'Host';
            $('#brushHint').text('Mode Klik Cepat (' + name + '): klik sel manapun untuk langsung tugaskan.');
        } else {
            $('#brushHint').text('Pilih host untuk langsung klik-klik slot tanpa modal.');
        }
    }

    $(document).on('click', '.btnBrush', function () {
        const val = String($(this).attr('data-brush') || '');
        setActiveBrush(val === activeBrush && val !== '' ? '' : val);
    });

    function renderRosterCell($btn, payload) {
        if (payload.cleared) {
            $btn.attr('class', 'w-full h-[50px] rounded-lg border border-dashed border-slate-200 hover:border-slate-400 hover:bg-slate-50 text-slate-400 hover:text-slate-600 text-[10.5px] font-semibold inline-flex items-center justify-center gap-1 cursor-pointer transition btnRosterCell')
                .removeAttr('style')
                .attr('data-id', '').data('id', '')
                .attr('data-karyawan', '').data('karyawan', '')
                .attr('data-status', 'terjadwal').data('status', 'terjadwal')
                .attr('data-backup-tipe', 'none').data('backupTipe', 'none')
                .attr('data-backup-oleh', '').data('backupOleh', '')
                .attr('data-catatan', '').data('catatan', '')
                .html('<i data-lucide="plus" class="w-3 h-3"></i><span>Kosong</span>');
        } else {
            const c = payload.karyawan_warna || '#EC4899';
            const subBadge = payload.backup_tipe && payload.backup_tipe !== 'none'
                ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9.5px] font-bold truncate">Backup' + (payload.backup_oleh_nama ? ': ' + payload.backup_oleh_nama : '') + '</span>'
                : '<span class="text-[10px] opacity-70">Terjadwal</span>';
            $btn.attr('class', 'w-full text-left rounded-lg border px-2.5 py-2 transition hover:shadow-xs cursor-pointer btnRosterCell text-slate-900')
                .attr('style', 'background-color: ' + c + '16; border-color: ' + c + '55;')
                .attr('data-id', payload.id).data('id', payload.id)
                .attr('data-karyawan', payload.karyawan_id).data('karyawan', payload.karyawan_id)
                .attr('data-status', payload.status || 'terjadwal').data('status', payload.status || 'terjadwal')
                .attr('data-backup-tipe', payload.backup_tipe || 'none').data('backupTipe', payload.backup_tipe || 'none')
                .attr('data-backup-oleh', payload.backup_oleh_id || '').data('backupOleh', payload.backup_oleh_id || '')
                .attr('data-catatan', payload.catatan || '').data('catatan', payload.catatan || '')
                .html('<div class="flex items-center gap-1.5 min-w-0"><span class="w-2 h-2 rounded-full shrink-0" style="background-color: ' + c + ';"></span><span class="font-bold text-[11px] truncate">' + $('<div>').text(payload.karyawan_nama || '-').html() + '</span></div><div class="mt-1 flex items-center justify-between gap-1">' + subBadge + '<i data-lucide="pencil" class="w-2.5 h-2.5 opacity-40 shrink-0"></i></div>');
        }
        if (window.lucide) lucide.createIcons({ nodes: [$btn[0]] });
        refreshRosterCounts();
    }

    let activeRosterCellData = null;
    $(document).on('click', '.btnRosterCell', async function () {
        const $btn = $(this);
        const d = $btn.data();

        // Mode Klik Cepat (tanpa modal)
        if (activeBrush !== '') {
            if ($btn.data('saving')) return;
            $btn.data('saving', true).addClass('opacity-60 pointer-events-none');
            const targetKaryawan = activeBrush === '__clear__' ? null : activeBrush;
            try {
                const res = await fetch('{{ route('host-live.jadwal.roster-assign') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        tanggal: $btn.attr('data-tanggal'),
                        platform: $btn.attr('data-platform'),
                        host_shift_id: $btn.attr('data-shift'),
                        karyawan_id: targetKaryawan,
                        catatan: $btn.attr('data-catatan') || null
                    })
                });
                const json = await res.json();
                if (!res.ok || !json.ok) throw new Error('Gagal menyimpan slot');
                renderRosterCell($btn, json);
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'Gagal', text: err.message || 'Gagal menyimpan slot.' });
            } finally {
                $btn.data('saving', false).removeClass('opacity-60 pointer-events-none');
            }
            return;
        }

        // Mode Normal (Buka Modal)
        activeRosterCellData = d;
        $('#rs_title').text(d.id ? 'Ubah Slot Roster' : 'Tugaskan Host Live');
        $('#rs_sub').text((d.platform || '').toUpperCase() + ' · ' + (d.tanggalLabel || d.tanggal) + ' · ' + (d.shiftLabel || ''));
        $('#rs_id').val(d.id || '');
        $('#rs_tanggal').val(d.tanggal);
        $('#rs_platform').val(d.platform);
        $('#rs_shift').val(d.shift);
        $('#rs_karyawan').val(d.karyawan || '').trigger('change');
        $('#rs_catatan').val(d.catatan || '');

        if (d.id) {
            $('#rs_backup_actions').removeClass('hidden');
            const hasBackup = d.backupTipe && d.backupTipe !== 'none';
            $('#rs_cancel_backup_form')
                .attr('action', '/operasional/host-live/jadwal/' + d.id + '/backup')
                .toggleClass('hidden', !hasBackup);
        } else {
            $('#rs_backup_actions').addClass('hidden');
            $('#rs_cancel_backup_form').addClass('hidden');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRosterSlot')).show();
    });

    $('#btnOpenBackupFromRoster').on('click', function () {
        const d = activeRosterCellData;
        if (!d || !d.id) return;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRosterSlot')).hide();
        currentScheduleHostId = d.karyawan || null;
        $('#formBackup').attr('action', '/operasional/host-live/jadwal/' + d.id + '/backup');
        $('#bk_tipe').val(d.backupTipe && d.backupTipe !== 'none' ? d.backupTipe : 'host_lain').trigger('change.select2');
        syncBackupPengganti(d.backupOleh || '');
        $('#bk_status').val(d.status || 'terjadwal').trigger('change');
        $('#bk_catatan').val(d.catatan || '');
        window.TweelyForm?.clearAll('#formBackup');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalBackup')).show();
    });

    $('#btnSaveRosterSlot').on('click', async function () {
        const $btn = $(this);
        if ($btn.prop('disabled')) return;
        $btn.prop('disabled', true).addClass('opacity-80 cursor-wait').html(
            '<svg class="w-3.5 h-3.5 animate-spin shrink-0" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg><span>Menyimpan...</span>'
        );
        try {
            const res = await fetch('{{ route('host-live.jadwal.roster-assign') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    tanggal: $('#rs_tanggal').val(),
                    platform: $('#rs_platform').val(),
                    host_shift_id: $('#rs_shift').val(),
                    karyawan_id: $('#rs_karyawan').val() || null,
                    catatan: $('#rs_catatan').val() || null
                })
            });
            if (!res.ok) throw new Error('Gagal menyimpan slot');
            window.location.reload();
        } catch (err) {
            $btn.prop('disabled', false).removeClass('opacity-80 cursor-wait').text('Simpan Slot');
            Swal.fire({ icon: 'error', title: 'Gagal', text: err.message || 'Terjadi kesalahan saat menyimpan.' });
        }
    });

    $('#formCopyWeek').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: 'Salin jadwal minggu lalu?',
            text: 'Slot yang masih kosong pada minggu ini akan diisi otomatis sesuai jadwal minggu sebelumnya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '{{ $themeColor1 }}',
            confirmButtonText: 'Ya, Salin!'
        }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
</script>
@endpush
