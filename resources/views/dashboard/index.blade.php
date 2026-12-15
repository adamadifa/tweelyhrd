@extends('layouts.app')
@section('titlepage', 'Dashboard')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $bulanLabel = \Carbon\Carbon::parse($bulan . '-01')->translatedFormat('F Y');
    $pctStaff = $totalKaryawan > 0 ? round(($totalStaff / $totalKaryawan) * 100) : 0;
    $pctCc = $totalKaryawan > 0 ? round(($totalCc / $totalKaryawan) * 100) : 0;
    $pctHost = $totalKaryawan > 0 ? max(0, 100 - $pctStaff - $pctCc) : 0;
    $totalPendingAll = $pendingIzinCount + $pendingReportCount;
@endphp

@section('content')
<div class="w-full space-y-4">

    <!-- 1. GREETING HEADER + PERIOD PICKER + QUICK ACTIONS -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-1">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0"
                 style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="sparkles" class="w-5 h-5"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight mb-0">
                    Hai, {{ Auth::user()->name ?? 'Admin' }}!
                </h1>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">
                    {{ now()->translatedFormat('l, d F Y') }} · Ringkasan data real-time {{ $general_setting->nama_perusahaan ?? 'Tweely HRD' }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('dashboard') }}" method="GET" class="inline-flex items-center gap-1.5 m-0 p-0">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    </div>
                    <input type="text" name="bulan" value="{{ $bulan }}"
                           class="flatpickr-month w-[145px] h-[34px] pl-8 pr-2.5 text-xs font-bold rounded-xl border border-slate-200 bg-white text-slate-700 cursor-pointer">
                </div>
                <button type="submit" class="h-[34px] px-3 rounded-xl text-white text-xs font-bold cursor-pointer hover:opacity-90 transition"
                        style="background-color: {{ $themeColor1 }};">
                    Terapkan
                </button>
            </form>
            @can('operasional.izin')
                <a href="{{ route('izin.index') }}"
                   class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-xl bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
                    <i data-lucide="calendar-off" class="w-3.5 h-3.5 text-amber-500"></i>
                    <span>Izin</span>
                    @if($pendingIzinCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full bg-amber-400 text-slate-950 text-[10px] font-mono-num font-extrabold">{{ $pendingIzinCount }}</span>
                    @endif
                </a>
            @endcan
        </div>
    </div>

    <!-- 2. HERO STATISTIC STRIP (REAL DATA) -->
    <div class="relative overflow-hidden rounded-2xl text-white shadow-sm"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-4 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Karyawan Aktif</span>
                    <span class="text-xl sm:text-2xl font-black font-mono-num block leading-none">{{ $totalKaryawan }} Orang</span>
                    <span class="text-[10.5px] text-white/75 block">Staff {{ $totalStaff }} · CC {{ $totalCc }} · Host {{ $totalHostLive }}</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.16] group-hover:scale-110 transition-transform"></i>
            </div>

            <div class="p-4 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Presensi Hari Ini</span>
                    <span class="text-xl sm:text-2xl font-black font-mono-num block leading-none">{{ $hadirToday }} Hadir</span>
                    <span class="text-[10.5px] text-white/75 block">Telat: {{ $telatToday }} · Izin/Sakit/Cuti: {{ $izinToday }}</span>
                </div>
                <i data-lucide="fingerprint" class="w-9 h-9 text-white/[0.16] group-hover:scale-110 transition-transform"></i>
            </div>

            <div class="p-4 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Menunggu Approval</span>
                    <span class="text-xl sm:text-2xl font-black font-mono-num block leading-none">{{ $totalPendingAll }} Item</span>
                    <span class="text-[10.5px] text-white/75 block">Izin: {{ $pendingIzinCount }} · Laporan Live: {{ $pendingReportCount }}</span>
                </div>
                <i data-lucide="bell-ring" class="w-9 h-9 text-white/[0.16] group-hover:scale-110 transition-transform"></i>
            </div>

            <div class="p-4 flex items-center justify-between group">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Sisa Kasbon Aktif</span>
                    <span class="text-xl sm:text-2xl font-black font-mono-num block leading-none">Rp {{ number_format($totalSisaPinjaman, 0, ',', '.') }}</span>
                    <span class="text-[10.5px] text-white/75 block">{{ $pinjamanAktifCount }} pinjaman berjalan</span>
                </div>
                <i data-lucide="hand-coins" class="w-9 h-9 text-white/[0.16] group-hover:scale-110 transition-transform"></i>
            </div>
        </div>
    </div>

    <!-- 3. KOMPOSISI TIM + RINGKASAN BULAN INI -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">

        <!-- Left: Komposisi Tim & Struktur -->
        <div class="xl:col-span-5 rounded-2xl bg-white border border-slate-200/80 shadow-2xs p-4 space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-pink-50 border border-pink-200/70 text-pink-600 flex items-center justify-center">
                        <i data-lucide="pie-chart" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 mb-0">Komposisi Tim &amp; Struktur</h3>
                        <span class="text-[10.5px] text-slate-400">{{ $totalJabatan }} Jabatan · {{ $totalShifts }} Shift Host · {{ $totalRoles }} Role</span>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10.5px] font-mono-num font-bold">
                    {{ $totalKaryawan }} Aktif
                </span>
            </div>

            <!-- Stacked Pastel Progress Bar -->
            <div class="space-y-1.5">
                <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden flex gap-0.5 p-0.5">
                    <div class="h-full rounded-full bg-sky-500 transition-all" style="width: {{ $pctStaff }}%;" title="Manajemen / Staff: {{ $totalStaff }}"></div>
                    <div class="h-full rounded-full bg-violet-500 transition-all" style="width: {{ $pctCc }}%;" title="Content Creator: {{ $totalCc }}"></div>
                    <div class="h-full rounded-full bg-pink-500 transition-all" style="width: {{ $pctHost }}%;" title="Host Live: {{ $totalHostLive }}"></div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                <div class="rounded-xl bg-sky-50/70 border border-sky-200/60 p-3 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                        <span class="text-[10px] font-mono-num font-bold text-sky-600">{{ $pctStaff }}%</span>
                    </div>
                    <span class="text-lg font-black font-mono-num text-slate-900 block leading-none">{{ $totalStaff }}</span>
                    <span class="text-[10.5px] font-bold text-sky-800 block">Manajemen</span>
                </div>
                <div class="rounded-xl bg-violet-50/70 border border-violet-200/60 p-3 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="w-2 h-2 rounded-full bg-violet-500"></span>
                        <span class="text-[10px] font-mono-num font-bold text-violet-600">{{ $pctCc }}%</span>
                    </div>
                    <span class="text-lg font-black font-mono-num text-slate-900 block leading-none">{{ $totalCc }}</span>
                    <span class="text-[10.5px] font-bold text-violet-800 block">Content Creator</span>
                </div>
                <div class="rounded-xl bg-pink-50/70 border border-pink-200/60 p-3 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="w-2 h-2 rounded-full bg-pink-500"></span>
                        <span class="text-[10px] font-mono-num font-bold text-pink-600">{{ $pctHost }}%</span>
                    </div>
                    <span class="text-lg font-black font-mono-num text-slate-900 block leading-none">{{ $totalHostLive }}</span>
                    <span class="text-[10.5px] font-bold text-pink-800 block">Host Live</span>
                </div>
            </div>
        </div>

        <!-- Right: Ringkasan Operasional Bulan Dipilih -->
        <div class="xl:col-span-7 rounded-2xl bg-white border border-slate-200/80 shadow-2xs p-4 space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 mb-0">Ringkasan Periode {{ $bulanLabel }}</h3>
                        <span class="text-[10.5px] text-slate-400">Presensi, Bonus Konten, Poin Pelanggaran &amp; KPI</span>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold border bg-slate-50 text-slate-600 border-slate-200">
                    {{ $bulanLabel }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <a href="{{ route('laporan.presensi', ['bulan' => $bulan]) }}" class="group rounded-xl bg-slate-50/80 hover:bg-emerald-50/50 border border-slate-200/70 hover:border-emerald-200 p-3 transition flex items-center justify-between">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Presensi Periode Ini</span>
                        <span class="text-base font-black font-mono-num text-slate-900 block">{{ number_format($hadirBulanIni, 0, ',', '.') }} Hadir <span class="text-xs font-bold text-rose-600">· {{ $alphaBulanIni }} Alpha</span></span>
                        <span class="text-[10.5px] text-emerald-700 font-semibold group-hover:underline">Lihat laporan presensi →</span>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-emerald-100/80 text-emerald-700 flex items-center justify-center shrink-0">
                        <i data-lucide="calendar-check-2" class="w-4 h-4"></i>
                    </div>
                </a>

                <a href="{{ route('konten.index') }}" class="group rounded-xl bg-slate-50/80 hover:bg-pink-50/50 border border-slate-200/70 hover:border-pink-200 p-3 transition flex items-center justify-between">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Bonus Konten, FYP, Likes &amp; GA</span>
                        <span class="text-base font-black font-mono-num text-slate-900 block">Rp {{ number_format($bonusKontenBulanIni, 0, ',', '.') }}</span>
                        <span class="text-[10.5px] text-pink-700 font-semibold group-hover:underline">Kelola bonus video →</span>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-pink-100/80 text-pink-600 flex items-center justify-center shrink-0">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                    </div>
                </a>

                <a href="{{ route('poin.index', ['bulan' => $bulan]) }}" class="group rounded-xl bg-slate-50/80 hover:bg-rose-50/50 border border-slate-200/70 hover:border-rose-200 p-3 transition flex items-center justify-between">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Negative Point ({{ $poinBulanIni }} Poin)</span>
                        <span class="text-base font-black font-mono-num text-rose-600 block">-Rp {{ number_format($nominalPoinBulanIni, 0, ',', '.') }}</span>
                        <span class="text-[10.5px] text-rose-700 font-semibold group-hover:underline">Cek rincian poin →</span>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-rose-100/80 text-rose-600 flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                    </div>
                </a>

                <a href="{{ route('kpi.penilaian.index', ['bulan' => $bulan]) }}" class="group rounded-xl bg-slate-50/80 hover:bg-violet-50/50 border border-slate-200/70 hover:border-violet-200 p-3 transition flex items-center justify-between">
                    <div class="space-y-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Rata-rata KPI ({{ $kpiCount }} Dinilai)</span>
                        <span class="text-base font-black font-mono-num text-slate-900 block">{{ $kpiAvg }} <span class="text-xs font-bold text-slate-400">/ 100</span></span>
                        <span class="text-[10.5px] text-violet-700 font-semibold group-hover:underline">Buka penilaian KPI →</span>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-violet-100/80 text-violet-600 flex items-center justify-center shrink-0">
                        <i data-lucide="award" class="w-4 h-4"></i>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <!-- 4. AKTIVITAS TERBARU: PENGAJUAN IZIN PENDING & PRESENSI HARI INI -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">

        <!-- Left: Pengajuan Izin Pending -->
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-amber-50 border border-amber-200/70 text-amber-600 flex items-center justify-center">
                        <i data-lucide="inbox" class="w-3.5 h-3.5"></i>
                    </span>
                    <span class="text-xs font-extrabold text-slate-800">Ajuan Izin, Sakit &amp; Cuti Pending</span>
                </div>
                <a href="{{ route('izin.index') }}" class="text-[11px] font-bold hover:underline" style="color: {{ $themeColor1 }};">Lihat Semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($pendingIzinList as $iz)
                    @php
                        $kar = $iz->karyawan;
                        $nama = $kar->nama_lengkap ?? '-';
                        $ini = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'K';
                    @endphp
                    <div class="px-4 py-2.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if($kar?->foto)
                                <img src="{{ asset('storage/' . $kar->foto) }}" alt="{{ $nama }}" class="w-8 h-8 rounded-xl object-cover border border-slate-200 shrink-0">
                            @else
                                <div class="w-8 h-8 rounded-xl bg-amber-50 border border-amber-200/70 text-amber-700 font-extrabold text-[11px] flex items-center justify-center shrink-0">{{ $ini }}</div>
                            @endif
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate">{{ $nama }}</div>
                                <div class="text-[10.5px] text-slate-400 truncate">
                                    {{ $iz->tanggal_mulai?->format('d M Y') }}{{ $iz->tanggal_selesai && $iz->tanggal_selesai->ne($iz->tanggal_mulai) ? ' – ' . $iz->tanggal_selesai->format('d M Y') : '' }}
                                    · {{ $iz->alasan ? \Illuminate\Support\Str::limit($iz->alasan, 35) : '-' }}
                                </div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold uppercase shrink-0">
                            {{ str_replace('_', ' ', $iz->jenis) }}
                        </span>
                    </div>
                @empty
                    <div class="py-10 text-center space-y-1.5">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 mx-auto flex items-center justify-center">
                            <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                        </div>
                        <div class="text-xs font-bold text-slate-700">Semua ajuan sudah diproses!</div>
                        <div class="text-[11px] text-slate-400">Tidak ada pengajuan izin/sakit/cuti yang menunggu persetujuan.</div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right: Presensi Hari Ini -->
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-sky-50 border border-sky-200/70 text-sky-600 flex items-center justify-center">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                    </span>
                    <span class="text-xs font-extrabold text-slate-800">Aktivitas Presensi Hari Ini ({{ now()->format('d/m/Y') }})</span>
                </div>
                <a href="{{ route('laporan.presensi', ['bulan' => $bulan]) }}" class="text-[11px] font-bold hover:underline" style="color: {{ $themeColor1 }};">Laporan Presensi →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($presensiToday->take(5) as $pt)
                    @php
                        $kar = $pt->karyawan;
                        $nama = $kar->nama_lengkap ?? '-';
                        $ini = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'K';
                    @endphp
                    <div class="px-4 py-2.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if($kar?->foto)
                                <img src="{{ asset('storage/' . $kar->foto) }}" alt="{{ $nama }}" class="w-8 h-8 rounded-xl object-cover border border-slate-200 shrink-0">
                            @else
                                <div class="w-8 h-8 rounded-xl bg-sky-50 border border-sky-200/70 text-sky-700 font-extrabold text-[11px] flex items-center justify-center shrink-0">{{ $ini }}</div>
                            @endif
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate">{{ $nama }}</div>
                                <div class="text-[10.5px] text-slate-400 font-mono-num">
                                    Masuk: {{ $pt->jam_masuk ? substr((string) $pt->jam_masuk, 0, 5) : '--:--' }}
                                    · Pulang: {{ $pt->jam_pulang ? substr((string) $pt->jam_pulang, 0, 5) : '--:--' }}
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($pt->menit_telat > 0)
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[10px] font-mono-num font-bold">Telat {{ $pt->menit_telat }}m</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $pt->status === 'hadir' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ str_replace('_', ' ', $pt->status) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center space-y-1.5">
                        <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center">
                            <i data-lucide="calendar-clock" class="w-5 h-5"></i>
                        </div>
                        <div class="text-xs font-bold text-slate-700">Belum ada presensi hari ini</div>
                        <div class="text-[11px] text-slate-400">Data absen masuk karyawan hari ini akan tampil di sini.</div>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
