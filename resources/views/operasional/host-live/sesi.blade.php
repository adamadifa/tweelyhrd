@extends('layouts.app')
@section('titlepage', 'Monitoring Presensi & Sesi Host Live')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ viewMode: 'card' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="radio" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Monitoring Presensi &amp; Sesi Host Live</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Monitoring harian sesi live per shift &amp; platform, check-in/out, keterlambatan, &amp; upah Host Live
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Presensi Host Live</span>
            </nav>
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalSesi"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Catat Sesi Live</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Sesi</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['total_sesi'] }}</span>
                    <span class="text-[10px] text-white/55 block">Tanggal {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y') }}</span>
                </div>
                <i data-lucide="radio" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Upah Sesi</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_upah'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/55 block">Sudah termasuk tarif khusus</span>
                </div>
                <i data-lucide="wallet" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Telat</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['total_telat_menit'] }} mnt</span>
                    <span class="text-[10px] text-white/55 block">Akumulasi hari ini</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Pulang Cepat</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['pulang_cepat'] }}</span>
                    <span class="text-[10px] text-white/55 block">Dihitung prorata</span>
                </div>
                <i data-lucide="thermometer" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR (BULANAN + PLATFORM + PENCARIAN) -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
        <form action="{{ route('host-live.sesi') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="tanggal" value="{{ $tanggal }}"
                           class="flatpickr-date w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 cursor-pointer focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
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
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau NIK Host..."
                           class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-3 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                    </button>
                    @if($platform || $q || $tanggal !== now()->toDateString())
                        <a href="{{ route('host-live.sesi') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- 4. HEADER LIST & SWITCH KARTU / TABEL -->
    <div class="flex items-center justify-between px-1">
        <span class="text-xs font-semibold text-slate-700 flex items-center gap-1.5">
            <i data-lucide="radio" class="w-4 h-4" style="color: {{ $themeColor1 }};"></i>
            <span>Catatan Sesi Live ({{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y') }})</span>
            <span class="text-slate-400 font-normal">&bull; {{ $sessions->total() }} sesi</span>
        </span>
        <div class="inline-flex items-center bg-white border border-slate-200/80 rounded-lg p-0.5 text-[11px] font-bold">
            <button type="button" @click="viewMode = 'card'"
                    :class="viewMode === 'card' ? 'text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                    :style="viewMode === 'card' ? 'background-color: {{ $themeColor1 }};' : ''"
                    class="px-2.5 py-1 rounded-md inline-flex items-center gap-1 transition cursor-pointer">
                <i data-lucide="layout-list" class="w-3 h-3"></i><span>Kartu</span>
            </button>
            <button type="button" @click="viewMode = 'table'"
                    :class="viewMode === 'table' ? 'text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                    :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''"
                    class="px-2.5 py-1 rounded-md inline-flex items-center gap-1 transition cursor-pointer">
                <i data-lucide="table-2" class="w-3 h-3"></i><span>Tabel</span>
            </button>
        </div>
    </div>

    <!-- 5A. FULL-WIDTH DETAIL CARDS (SEPERTI MONITORING ABSENSI KARYAWAN) -->
    <div x-show="viewMode === 'card'" class="space-y-2.5">
        @forelse($sessions as $s)
            @php
                $isSedangLive = $s->jam_checkout === null;
                $statusLabel = $isSedangLive ? 'Sedang Live' : str_replace('_', ' ', ucfirst($s->status_selesai));
                $statusClass = $isSedangLive
                    ? 'bg-amber-50 text-amber-700 border border-amber-200'
                    : ($s->status_selesai === 'penuh' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700');
                $durasiText = $isSedangLive
                    ? 'Berjalan'
                    : (floor($s->durasi_menit_aktual / 60) . 'j ' . ($s->durasi_menit_aktual % 60) . 'm');
                $telatBadge = $s->menit_telat === 0
                    ? 'Tepat waktu'
                    : "Telat {$s->menit_telat} mnt";
            @endphp
            <div class="w-full rounded-xl bg-white border border-slate-200/80 shadow-2xs hover:border-slate-300 transition p-4 space-y-3">
                {{-- Row 1: Identitas, Status, Tanggal & Aksi --}}
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2.5 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg overflow-hidden bg-slate-100 border border-slate-200/80 shrink-0 flex items-center justify-center">
                            @if($s->foto_checkin)
                                <a href="{{ asset('storage/' . $s->foto_checkin) }}" target="_blank" title="Lihat Selfie Check-in">
                                    <img src="{{ asset('storage/' . $s->foto_checkin) }}" class="w-9 h-9 object-cover">
                                </a>
                            @else
                                <i data-lucide="radio" class="w-4 h-4 text-slate-400"></i>
                            @endif
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-xs font-bold text-slate-900">{{ $s->karyawan->nama_lengkap ?? '-' }}</span>
                                <span class="text-[11px] font-mono-num text-slate-400">{{ $s->karyawan->nik ?? '-' }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md text-[10.5px] font-medium {{ $s->menit_telat > 0 ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $telatBadge }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                <span class="uppercase font-bold text-slate-700">{{ $s->platform }}</span>
                                · Shift {{ $s->shift->shift_ke ?? '-' }} ({{ $s->shift ? substr($s->shift->jam_mulai, 0, 5) . '–' . substr($s->shift->jam_selesai, 0, 5) : '-' }} WIB)
                                · {{ $s->karyawan->divisi->nama_divisi ?? 'Host Live' }}
                                @if($s->catatan) · {{ $s->catatan }} @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 self-end sm:self-center">
                        <span class="text-[11px] font-medium text-slate-600 bg-slate-50 px-2.5 py-1 rounded-md border border-slate-200/70">
                            {{ $s->tanggal->translatedFormat('D, d M Y') }}
                        </span>
                        <button type="button"
                                class="h-7 px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold inline-flex items-center gap-1 cursor-pointer transition btnDetailSesi"
                                data-nama="{{ $s->karyawan->nama_lengkap ?? '-' }}"
                                data-nik="{{ $s->karyawan->nik ?? '-' }}"
                                data-platform="{{ strtoupper($s->platform) }}"
                                data-shift="Shift {{ $s->shift->shift_ke ?? '-' }}"
                                data-tanggal="{{ $s->tanggal->translatedFormat('l, d F Y') }}"
                                data-checkin="{{ $s->jam_checkin?->format('H:i') ?? '--:--' }}"
                                data-checkout="{{ $s->jam_checkout?->format('H:i') ?? 'Sedang Live' }}"
                                data-durasi="{{ $durasiText }}"
                                data-telat="{{ $s->menit_telat }} mnt"
                                data-status="{{ $statusLabel }}"
                                data-upah="Rp {{ number_format($s->upah_terhitung, 0, ',', '.') }}"
                                data-foto="{{ $s->foto_checkin ? asset('storage/' . $s->foto_checkin) : '' }}"
                                data-foto-out="{{ $s->foto_checkout ? asset('storage/' . $s->foto_checkout) : '' }}"
                                data-has-report="{{ $s->report ? '1' : '0' }}"
                                data-qty="{{ $s->report ? number_format($s->report->qty_terjual, 0, ',', '.') : '-' }}"
                                data-qty-efektif="{{ $s->report ? number_format((float) $s->report->qty_efektif, 1, ',', '.') : '-' }}"
                                data-tap="{{ $s->report ? number_format($s->report->tap_layar, 0, ',', '.') : '-' }}"
                                data-cohost="{{ $s->report?->is_cohost ? '1' : '0' }}"
                                data-report-status="{{ $s->report?->status ?? '' }}"
                                data-report-catatan="{{ $s->report?->catatan ?? '' }}"
                                data-screenshot="{{ $s->report?->screenshot ? asset('storage/' . $s->report->screenshot) : '' }}">
                            <i data-lucide="eye" class="w-3 h-3"></i><span>Detail</span>
                        </button>
                        @can('operasional.koreksi_presensi')
                            <button type="button"
                                    class="w-7 h-7 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 inline-flex items-center justify-center cursor-pointer transition btnEditSesi"
                                    data-id="{{ $s->id }}"
                                    data-karyawan="{{ $s->karyawan_id }}"
                                    data-nama="{{ $s->karyawan->nama_lengkap ?? '-' }}"
                                    data-nik="{{ $s->karyawan->nik ?? '-' }}"
                                    data-tanggal="{{ $s->tanggal->format('Y-m-d') }}"
                                    data-platform="{{ $s->platform }}"
                                    data-shift="{{ $s->host_shift_id }}"
                                    data-checkin="{{ $s->jam_checkin?->format('H:i') ?? '05:00' }}"
                                    data-checkout="{{ $s->jam_checkout?->format('H:i') ?? now()->format('H:i') }}"
                                    data-status="{{ $s->status_selesai }}"
                                    title="Koreksi Sesi Live">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                        @endcan
                        <form action="{{ route('host-live.sesi.destroy', $s) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-7 h-7 rounded-md text-slate-400 hover:bg-rose-50 hover:text-rose-600 inline-flex items-center justify-center cursor-pointer transition" title="Hapus">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Row 2: Strip Data Lengkap dalam 1 Baris --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 sm:gap-0 sm:divide-x sm:divide-slate-100 text-xs">
                    <div class="sm:pr-3">
                        <div class="text-[11px] text-slate-400 font-medium">Jam Check-in</div>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-sm font-semibold text-slate-900 font-mono-num">{{ $s->jam_checkin?->format('H:i') ?? '—' }}</span>
                            @if($s->foto_checkin)
                                <a href="{{ asset('storage/' . $s->foto_checkin) }}" target="_blank" class="text-[11px] text-blue-600 hover:underline">Selfie ↗</a>
                            @endif
                        </div>
                    </div>

                    <div class="sm:px-3">
                        <div class="text-[11px] text-slate-400 font-medium">Jam Check-out</div>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-sm font-semibold font-mono-num {{ $isSedangLive ? 'text-amber-600' : 'text-slate-900' }}">
                                {{ $s->jam_checkout ? $s->jam_checkout->format('H:i') : 'Sedang Live' }}
                            </span>
                            @if($s->foto_checkout)
                                <a href="{{ asset('storage/' . $s->foto_checkout) }}" target="_blank" class="text-[11px] text-blue-600 hover:underline">Selfie ↗</a>
                            @endif
                        </div>
                    </div>

                    <div class="sm:px-3">
                        <div class="text-[11px] text-slate-400 font-medium">Durasi Sesi</div>
                        <div class="text-xs font-semibold text-slate-800 font-mono-num mt-1">
                            {{ $durasiText }}
                            @if(!$isSedangLive)
                                <span class="text-slate-400 font-normal">({{ $s->durasi_menit_aktual }}m)</span>
                            @endif
                        </div>
                    </div>

                    <div class="sm:px-3">
                        <div class="text-[11px] text-slate-400 font-medium">Tarif Berlaku</div>
                        <div class="text-xs font-semibold text-slate-700 font-mono-num mt-1">
                            Rp {{ number_format($s->tarif_shift_berlaku, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="sm:pl-3">
                        <div class="text-[11px] text-slate-400 font-medium">Upah Terhitung</div>
                        <div class="text-sm font-bold font-mono-num mt-0.5 {{ $isSedangLive ? 'text-slate-400' : 'text-emerald-700' }}">
                            {{ $isSedangLive ? 'Menunggu Pulang' : 'Rp ' . number_format($s->upah_terhitung, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="radio" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada sesi live pada {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y') }}</h4>
                <p class="text-xs text-slate-400 mt-0.5">Sesi akan muncul otomatis saat Host melakukan presensi atau dicatat admin.</p>
            </div>
        @endforelse
    </div>

    <!-- 5B. TABLE VIEW -->
    <div x-show="viewMode === 'table'" x-cloak class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="8" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="radio" class="w-3.5 h-3.5 text-white/80"></i> Log Sesi Live ({{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y') }})</span>
                                <span class="text-[11px] font-mono-num text-white/80">Total: {{ $sessions->total() }} Sesi</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Host Live</th>
                        <th class="py-2 px-3">Platform / Shift</th>
                        <th class="py-2 px-3 text-center">Check-in / Out</th>
                        <th class="py-2 px-3 text-center">Telat</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-right">Upah Terhitung</th>
                        <th class="py-2 px-3 text-center w-16">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($sessions as $s)
                        @php $isSedangLive = $s->jam_checkout === null; @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num font-bold">{{ $s->tanggal->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $s->karyawan->nama_lengkap ?? '-' }}</td>
                            <td class="py-1.5 px-3 uppercase font-bold">{{ $s->platform }} · Shift {{ $s->shift->shift_ke ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ $s->jam_checkin?->format('H:i') }} – {{ $s->jam_checkout?->format('H:i') ?? 'Live' }} ({{ $s->durasi_menit_aktual }}m)</td>
                            <td class="py-1.5 px-3 text-center font-mono-num {{ $s->menit_telat > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">{{ $s->menit_telat }} mnt</td>
                            <td class="py-1.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $isSedangLive ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $isSedangLive ? 'Sedang Live' : str_replace('_', ' ', ucfirst($s->status_selesai)) }}
                                </span>
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-emerald-700">Rp {{ number_format($s->upah_terhitung, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <div class="inline-flex items-center gap-1">
                                    @can('operasional.koreksi_presensi')
                                        <button type="button"
                                                class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 inline-flex items-center justify-center cursor-pointer btnEditSesi"
                                                data-id="{{ $s->id }}"
                                                data-karyawan="{{ $s->karyawan_id }}"
                                                data-nama="{{ $s->karyawan->nama_lengkap ?? '-' }}"
                                                data-nik="{{ $s->karyawan->nik ?? '-' }}"
                                                data-tanggal="{{ $s->tanggal->format('Y-m-d') }}"
                                                data-platform="{{ $s->platform }}"
                                                data-shift="{{ $s->host_shift_id }}"
                                                data-checkin="{{ $s->jam_checkin?->format('H:i') ?? '05:00' }}"
                                                data-checkout="{{ $s->jam_checkout?->format('H:i') ?? now()->format('H:i') }}"
                                                data-status="{{ $s->status_selesai }}"
                                                title="Koreksi Sesi Live">
                                            <i data-lucide="pencil" class="w-3 h-3"></i>
                                        </button>
                                    @endcan
                                    <form action="{{ route('host-live.sesi.destroy', $s) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-400 text-xs">Belum ada sesi live tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $sessions->links() }}</div>
</div>

<!-- MODAL DETAIL SESI -->
<div class="modal fade" id="modalDetailSesi" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 720px;">
        <div class="modal-content border border-slate-200 shadow-2xl rounded-xl bg-white overflow-hidden">
            {{-- Header --}}
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div id="ds_init" class="w-9 h-9 rounded-lg flex items-center justify-center text-white text-xs font-bold shrink-0" style="background-color: {{ $themeColor1 }};">HL</div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h5 class="text-sm font-bold text-slate-900 mb-0 truncate" id="ds_nama">-</h5>
                            <span class="text-[11px] font-mono-num text-slate-400" id="ds_nik">-</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mb-0 truncate" id="ds_sub">-</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer shrink-0" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>

            {{-- Body --}}
            <div class="p-5 bg-white text-xs">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                    {{-- Kiri: Tabel Key-Value Sesi & Laporan --}}
                    <div class="md:col-span-7 space-y-4">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Ringkasan Sesi</div>
                            <div class="divide-y divide-slate-100 border-t border-b border-slate-100">
                                <div class="py-2 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">Jam Live</span>
                                    <span class="font-semibold text-slate-900 font-mono-num" id="ds_jam">-</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">Durasi Live</span>
                                    <span class="font-semibold text-slate-900 font-mono-num" id="ds_durasi">-</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">Keterlambatan</span>
                                    <span class="font-semibold text-slate-900 font-mono-num" id="ds_telat">-</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">Status Sesi</span>
                                    <span class="font-semibold text-slate-900" id="ds_status">-</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">Upah Terhitung</span>
                                    <span class="font-bold text-emerald-700 font-mono-num" id="ds_upah">-</span>
                                </div>
                            </div>
                        </div>

                        <div id="ds_report_section" class="hidden">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Laporan Penjualan</span>
                                <div class="flex items-center gap-1.5">
                                    <span id="ds_rep_cohost" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600">Solo</span>
                                    <span id="ds_rep_status" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700">Pending</span>
                                </div>
                            </div>
                            <div class="divide-y divide-slate-100 border-t border-b border-slate-100">
                                <div class="py-2 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">Qty Terjual</span>
                                    <span class="font-semibold text-slate-900 font-mono-num" id="ds_rep_qty">0</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">Qty Efektif</span>
                                    <span class="font-semibold text-slate-900 font-mono-num" id="ds_rep_efektif">0</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-3">
                                    <span class="text-slate-500">Tap Layar</span>
                                    <span class="font-semibold text-slate-900 font-mono-num" id="ds_rep_tap">0</span>
                                </div>
                                <div id="ds_rep_catatan_wrap" class="hidden py-2 flex items-start justify-between gap-4">
                                    <span class="text-slate-500 shrink-0">Catatan</span>
                                    <span class="text-slate-700 text-right" id="ds_rep_catatan">-</span>
                                </div>
                            </div>
                        </div>

                        <div id="ds_report_empty" class="hidden py-3 border-t border-b border-slate-100 text-[11px] text-slate-400">
                            Belum ada laporan penjualan untuk sesi ini.
                        </div>
                    </div>

                    {{-- Kanan: Selfie & Screenshot --}}
                    <div class="md:col-span-5 md:border-l md:border-slate-200/80 md:pl-5 space-y-4">
                        <div id="ds_foto_grid" class="hidden">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Selfie Kehadiran</div>
                            <div class="grid grid-cols-2 gap-2">
                                <a id="ds_foto_in_wrap" href="#" target="_blank" class="hidden group block rounded-lg border border-slate-200 overflow-hidden bg-slate-50">
                                    <img id="ds_foto" src="" class="w-full h-24 object-cover">
                                    <div class="px-2 py-1 bg-white border-t border-slate-100 text-[10px] font-semibold text-slate-600 text-center">Masuk</div>
                                </a>
                                <a id="ds_foto_out_wrap" href="#" target="_blank" class="hidden group block rounded-lg border border-slate-200 overflow-hidden bg-slate-50">
                                    <img id="ds_foto_out" src="" class="w-full h-24 object-cover">
                                    <div class="px-2 py-1 bg-white border-t border-slate-100 text-[10px] font-semibold text-slate-600 text-center">Pulang</div>
                                </a>
                            </div>
                        </div>

                        <div id="ds_rep_ss_wrap" class="hidden">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Bukti Screenshot</span>
                                <a id="ds_rep_ss_link" href="#" target="_blank" class="text-[10.5px] font-semibold hover:underline" style="color: {{ $themeColor1 }};">Buka penuh</a>
                            </div>
                            <a id="ds_rep_ss_img_link" href="#" target="_blank" class="block rounded-lg border border-slate-200 overflow-hidden bg-slate-50">
                                <img id="ds_rep_ss" src="" class="w-full h-44 object-contain">
                            </a>
                        </div>

                        <div id="ds_media_empty" class="hidden py-8 text-center text-[11px] text-slate-400 border border-dashed border-slate-200 rounded-lg">
                            Tidak ada lampiran foto.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CATAT SESI -->
<div class="modal fade" id="modalSesi" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 660px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalSesiTitle">Catat Sesi Live Host</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form id="formSesi" action="{{ route('host-live.sesi.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="ses_method" value="POST">
                    <div id="ses_host_profile" class="hidden rounded-xl border border-slate-200/80 bg-slate-50/80 px-3.5 py-2.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div id="ses_prof_init" class="w-9 h-9 rounded-lg flex items-center justify-center text-white text-xs font-bold shrink-0" style="background-color: {{ $themeColor1 }};">HL</div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate" id="ses_prof_nama">-</div>
                                <div class="text-[11px] text-slate-500 font-mono-num" id="ses_prof_nik">NIK: -</div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white border border-slate-200 text-slate-600 shrink-0">Host Live</span>
                    </div>
                    <div class="field-group" id="ses_karyawan_wrap">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Host Live <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="karyawan_id" id="ses_karyawan" data-required="Pilih Host Live terlebih dahulu" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                                <option value="">-- Pilih Host Live --</option>
                                @foreach($hosts as $h)
                                    <option value="{{ $h->id }}">{{ $h->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal" id="ses_tanggal" value="{{ date('Y-m-d') }}" required class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Platform</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tv" class="w-3.5 h-3.5"></i></div>
                                <select name="platform" id="ses_platform" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                    @foreach($platforms as $pf)
                                        <option value="{{ $pf->kode }}">{{ $pf->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Shift</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="radio" class="w-3.5 h-3.5"></i></div>
                                <select name="host_shift_id" id="ses_shift" required class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                    @foreach($shifts as $s)
                                        <option value="{{ $s->id }}">Shift {{ $s->shift_ke }} ({{ substr($s->jam_mulai, 0, 5) }}–{{ substr($s->jam_selesai, 0, 5) }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Selesai</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i></div>
                                <select name="status_selesai" id="ses_status" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                    <option value="penuh">Penuh (100% Upah Shift)</option>
                                    <option value="pulang_cepat_sakit">Pulang Cepat Karena Sakit (Prorata)</option>
                                    <option value="pulang_cepat_lain">Pulang Cepat Alasan Lain (Prorata)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Check-in</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jam_checkin" id="ses_checkin" value="05:00" maxlength="5" inputmode="numeric" placeholder="00:00" required class="mask-time w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Check-out</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jam_checkout" id="ses_checkout" value="08:00" maxlength="5" inputmode="numeric" placeholder="00:00" required class="mask-time w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            </div>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Sesi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    function setFpVal(id, val) {
        const el = document.getElementById(id);
        if (el && el._flatpickr) {
            el._flatpickr.setDate(val || '', false);
        } else if (el) {
            el.value = val || '';
        }
    }

    $(document).on('click', '[data-bs-target="#modalSesi"]', function () {
        $('#modalSesiTitle').text('Catat Sesi Live Host');
        $('#formSesi').attr('action', '{{ route('host-live.sesi.store') }}');
        $('#ses_method').val('POST');
        $('#formSesi')[0].reset();
        $('#ses_host_profile').addClass('hidden');
        $('#ses_karyawan_wrap').show();
        $('#ses_karyawan').prop('disabled', false);
        setFpVal('ses_tanggal', '{{ date('Y-m-d') }}');
        setFpVal('ses_checkin', '05:00');
        setFpVal('ses_checkout', '08:00');
        $('#ses_karyawan, #ses_platform, #ses_shift, #ses_status').trigger('change');
        window.TweelyForm?.clearAll('#formSesi');
    });

    $(document).on('click', '.btnEditSesi', function () {
        const d = $(this).data();
        const nama = String(d.nama || '-');
        const initials = nama.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || 'HL';
        $('#modalSesiTitle').text('Koreksi Sesi Live Host');
        $('#formSesi').attr('action', '/operasional/host-live/sesi/' + d.id);
        $('#ses_method').val('PUT');
        $('#ses_prof_init').text(initials);
        $('#ses_prof_nama').text(nama);
        $('#ses_prof_nik').text('NIK: ' + (d.nik || '-'));
        $('#ses_host_profile').removeClass('hidden');
        $('#ses_karyawan').val(d.karyawan).prop('disabled', true).trigger('change');
        $('#ses_karyawan_wrap').hide();
        setFpVal('ses_tanggal', d.tanggal || '');
        $('#ses_platform').val(d.platform).trigger('change');
        $('#ses_shift').val(d.shift).trigger('change');
        setFpVal('ses_checkin', d.checkin || '');
        setFpVal('ses_checkout', d.checkout || '');
        $('#ses_status').val(d.status).trigger('change');
        window.TweelyForm?.clearAll('#formSesi');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSesi'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '.btnDetailSesi', function () {
        const d = $(this).data();
        const nama = String(d.nama || '-');
        const initials = nama.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || 'HL';
        $('#ds_init').text(initials);
        $('#ds_nama').text(nama);
        $('#ds_nik').text(d.nik || '');
        $('#ds_sub').text(d.tanggal + ' · ' + d.platform + ' · ' + d.shift);
        $('#ds_jam').text(d.checkin + ' – ' + d.checkout + ' WIB');
        $('#ds_durasi').text(d.durasi);
        $('#ds_telat').text(parseInt(d.telat, 10) > 0 ? 'Telat ' + d.telat : 'Tepat Waktu');
        $('#ds_status').text(d.status);
        $('#ds_upah').text(d.upah);

        const hasIn = Boolean(d.foto);
        const hasOut = Boolean(d.fotoOut);
        $('#ds_foto').attr('src', d.foto || '');
        $('#ds_foto_in_wrap').attr('href', d.foto || '#').toggleClass('hidden', !hasIn);
        $('#ds_foto_out').attr('src', d.fotoOut || '');
        $('#ds_foto_out_wrap').attr('href', d.fotoOut || '#').toggleClass('hidden', !hasOut);
        $('#ds_foto_grid').toggleClass('hidden', !hasIn && !hasOut);

        const hasReport = String(d.hasReport) === '1';
        const ss = hasReport ? String(d.screenshot || '') : '';
        $('#ds_report_section').toggleClass('hidden', !hasReport);
        $('#ds_report_empty').toggleClass('hidden', hasReport);
        $('#ds_rep_ss_wrap').toggleClass('hidden', !ss);
        $('#ds_media_empty').toggleClass('hidden', hasIn || hasOut || Boolean(ss));

        if (hasReport) {
            $('#ds_rep_qty').text(d.qty);
            $('#ds_rep_efektif').text(d.qtyEfektif);
            $('#ds_rep_tap').text(d.tap);
            $('#ds_rep_cohost').text(String(d.cohost) === '1' ? 'Co-Host (÷2)' : 'Solo');

            const st = String(d.reportStatus || 'pending');
            const stMap = {
                disetujui: ['Disetujui', 'bg-emerald-50 text-emerald-700'],
                ditolak: ['Ditolak', 'bg-rose-50 text-rose-700'],
                pending: ['Pending', 'bg-amber-50 text-amber-700']
            };
            const [stLabel, stCls] = stMap[st] || stMap.pending;
            $('#ds_rep_status').text(stLabel).attr('class', 'px-1.5 py-0.5 rounded text-[10px] font-bold ' + stCls);

            const cat = String(d.reportCatatan || '').trim();
            $('#ds_rep_catatan').text(cat);
            $('#ds_rep_catatan_wrap').toggleClass('hidden', !cat);

            $('#ds_rep_ss').attr('src', ss || '');
            $('#ds_rep_ss_link, #ds_rep_ss_img_link').attr('href', ss || '#');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailSesi'), { backdrop: 'static', keyboard: false }).show();
    });

    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Hapus data sesi?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: 'Ya, Hapus!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
</script>
@endpush
