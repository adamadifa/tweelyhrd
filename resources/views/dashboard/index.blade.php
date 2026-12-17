@extends('layouts.app')
@section('titlepage', 'Dashboard')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $isToday = $tanggal === now()->toDateString();
@endphp

@section('content')
<div class="w-full space-y-4">

    <!-- 1. HEADER & TANGGAL AKTIF -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white shadow-xs shrink-0"
                 style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="sparkles" class="w-5 h-5"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight mb-0">
                    Hai, {{ Auth::user()->name ?? 'Admin' }}!
                </h1>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">
                    {{ $tanggalCarbon->translatedFormat('l, d F Y') }}
                    @if($isToday)
                        <span class="ml-1 px-1.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 font-bold text-[10px]">Hari Ini</span>
                    @endif
                    · {{ $totalAktifKaryawan }} Karyawan Aktif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('dashboard') }}" method="GET" class="inline-flex items-center gap-1.5 m-0 p-0">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    </div>
                    <input type="text" name="tanggal" value="{{ $tanggal }}"
                           class="flatpickr-date w-[140px] h-[34px] pl-8 pr-2.5 text-xs font-bold rounded-lg border border-slate-200 bg-white text-slate-700 cursor-pointer">
                </div>
                <button type="submit" class="h-[34px] px-3.5 rounded-lg text-white text-xs font-bold cursor-pointer hover:opacity-90 transition"
                        style="background-color: {{ $themeColor1 }};">
                    Tampilkan
                </button>
                @if(!$isToday)
                    <a href="{{ route('dashboard') }}" class="h-[34px] px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold inline-flex items-center">
                        Hari Ini
                    </a>
                @endif
            </form>

            @can('operasional.izin')
                @if($pendingIzinCount > 0)
                    <a href="{{ route('izin.index') }}"
                       class="inline-flex items-center gap-1.5 h-[34px] px-3 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-800 text-xs font-bold transition hover:bg-amber-100">
                        <i data-lucide="bell" class="w-3.5 h-3.5"></i>
                        <span>{{ $pendingIzinCount }} Ajuan Pending</span>
                    </a>
                @endif
            @endcan
        </div>
    </div>

    <!-- 2. HERO STATISTIC STRIP (HADIR, SAKIT, IZIN, CUTI) -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-sm"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-4 flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Hadir</span>
                    <span class="text-2xl font-black font-mono-num block leading-none">{{ $hadirTodayCount }}</span>
                    <span class="text-[10.5px] text-white/80 block">Reguler {{ $hadirRegulerCount }} · Host {{ $hadirHostCount }}</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                    <i data-lucide="user-check" class="w-4 h-4 text-white"></i>
                </div>
            </div>

            <div class="p-4 flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Sakit</span>
                    <span class="text-2xl font-black font-mono-num block leading-none">{{ $sakitList->count() }}</span>
                    <span class="text-[10.5px] text-white/80 block">Karyawan sakit</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                    <i data-lucide="thermometer" class="w-4 h-4 text-white"></i>
                </div>
            </div>

            <div class="p-4 flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Izin</span>
                    <span class="text-2xl font-black font-mono-num block leading-none">{{ $izinList->count() }}</span>
                    <span class="text-[10.5px] text-white/80 block">Izin / pulang cepat</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                    <i data-lucide="file-text" class="w-4 h-4 text-white"></i>
                </div>
            </div>

            <div class="p-4 flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Cuti</span>
                    <span class="text-2xl font-black font-mono-num block leading-none">{{ $cutiList->count() }}</span>
                    <span class="text-[10.5px] text-white/80 block">Karyawan cuti</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                    <i data-lucide="sun" class="w-4 h-4 text-white"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. JADWAL SHIFT LIVE + DAFTAR TELAT, SAKIT, IZIN, CUTI -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">

        <!-- Left: Jadwal Shift Host Live -->
        <div class="xl:col-span-6 rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 border"
                          style="background-color: {{ $themeColor1 }}12; color: {{ $themeColor1 }}; border-color: {{ $themeColor1 }}25;">
                        <i data-lucide="radio" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-900 mb-0">Jadwal Shift Host Live</h3>
                        <span class="text-[10.5px] text-slate-400">{{ $tanggalCarbon->translatedFormat('d M Y') }} · {{ $jadwalLiveToday->count() }} slot terjadwal</span>
                    </div>
                </div>
                @can('operasional.host_live')
                    <a href="{{ route('host-live.jadwal', ['tanggal' => $tanggal]) }}"
                       class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-[11px] font-bold hover:bg-slate-100 transition"
                       style="color: {{ $themeColor1 }};">
                        Kelola &rarr;
                    </a>
                @endcan
            </div>

            <div class="p-3.5 flex-1">
                @if($jadwalLiveToday->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($jadwalLiveToday as $sc)
                            @php
                                $sesi = $sesiByScheduleId->get($sc->id) ?? $sesiBySlotKey->get($sc->platform . '|' . $sc->host_shift_id);
                                $isLive = $sesi && $sesi->jam_checkout === null;
                                $isSelesai = $sesi && $sesi->jam_checkout !== null;
                                $shiftJam = $sc->shift ? substr($sc->shift->jam_mulai, 0, 5) . '–' . substr($sc->shift->jam_selesai, 0, 5) : '-';
                                $host = $sc->karyawan;
                                $hostColor = $host ? $host->badgeColor() : '#64748b';
                                $hostIni = $host ? collect(explode(' ', $host->nama_lengkap))->map(fn($w) => mb_substr($w, 0, 1))->take(2)->implode('') : '-';
                                $isShopee = $sc->platform === 'shopee';
                            @endphp
                            <div class="rounded-lg border p-2.5 transition hover:border-slate-300 {{ $isLive ? 'border-emerald-200 bg-emerald-50/35' : 'border-slate-200/80 bg-white' }}">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-slate-100 text-slate-700">
                                            Shift {{ $sc->shift->shift_ke ?? '-' }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold uppercase {{ $isShopee ? 'bg-orange-50 text-orange-700' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $sc->platform }}
                                        </span>
                                    </div>
                                    @if($isLive)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-700 text-[9.5px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Live
                                        </span>
                                    @elseif($isSelesai || $sc->status === 'selesai')
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[9.5px] font-bold">Selesai</span>
                                    @elseif($sc->status === 'kosong')
                                        <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200/70 text-[9.5px] font-bold">Kosong</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70 text-[9.5px] font-bold">Terjadwal</span>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if($host?->foto)
                                        <img src="{{ asset('storage/' . $host->foto) }}" class="w-7 h-7 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-7 h-7 rounded-lg text-[10px] font-extrabold flex items-center justify-center shrink-0 text-white"
                                             style="background-color: {{ $hostColor }};">{{ $hostIni }}</div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-bold text-slate-900 truncate">{{ $host->nama_lengkap ?? '-' }}</div>
                                        <div class="text-[10.5px] text-slate-400 font-mono-num">{{ $shiftJam }} WIB</div>
                                    </div>
                                </div>

                                @if($sc->backup_tipe !== 'none')
                                    <div class="mt-2 pt-1.5 border-t border-slate-100 text-[10px] font-semibold text-amber-700 flex items-center gap-1 truncate">
                                        <i data-lucide="repeat" class="w-3 h-3 shrink-0"></i>
                                        <span class="truncate">Backup: {{ $sc->backupOleh->nama_lengkap ?? str_replace('_', ' ', $sc->backup_tipe) }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="h-full min-h-[200px] flex flex-col items-center justify-center text-center py-8">
                        <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                            <i data-lucide="calendar-x" class="w-5 h-5"></i>
                        </div>
                        <div class="text-xs font-bold text-slate-700">Belum ada jadwal shift live</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Tidak ada jadwal host pada tanggal ini.</div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right: 4 Clean Semi-Formal Cards (Telat, Sakit, Izin, Cuti) -->
        <div class="xl:col-span-6 grid grid-cols-1 md:grid-cols-2 gap-4">

            <!-- Card: Telat -->
            <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-amber-50 border border-amber-200/70 text-amber-600 flex items-center justify-center">
                            <i data-lucide="clock-alert" class="w-3.5 h-3.5"></i>
                        </span>
                        <h4 class="text-xs font-extrabold text-slate-900 mb-0">Karyawan Telat</h4>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-mono-num font-bold">{{ $telatList->count() }}</span>
                </div>
                <div class="divide-y divide-slate-100 flex-1 max-h-[240px] overflow-y-auto">
                    @forelse($telatList as $t)
                        @php
                            $kar = $t['karyawan'];
                            $ini = collect(explode(' ', $kar->nama_lengkap))->map(fn($w) => mb_substr($w,0,1))->take(2)->implode('');
                        @endphp
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if($kar->foto)
                                    <img src="{{ asset('storage/' . $kar->foto) }}" class="w-7 h-7 rounded-lg object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-7 h-7 rounded-lg bg-amber-50 border border-amber-200/70 text-amber-700 text-[10px] font-extrabold flex items-center justify-center shrink-0">{{ $ini }}</div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 truncate">{{ $kar->nama_lengkap }}</div>
                                    <div class="text-[10.5px] text-slate-400 truncate">{{ $t['konteks'] }} · {{ $t['jam'] }}</div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200/70 font-mono-num font-bold text-[10px] shrink-0">
                                +{{ $t['menit_telat'] }} mnt
                            </span>
                        </div>
                    @empty
                        <div class="h-full min-h-[140px] flex flex-col items-center justify-center text-center p-4">
                            <div class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mb-1.5">
                                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                            </div>
                            <span class="text-[11px] font-medium text-slate-400">Tidak ada karyawan telat</span>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Card: Sakit -->
            <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-sky-50 border border-sky-200/70 text-sky-600 flex items-center justify-center">
                            <i data-lucide="thermometer" class="w-3.5 h-3.5"></i>
                        </span>
                        <h4 class="text-xs font-extrabold text-slate-900 mb-0">Karyawan Sakit</h4>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200/70 text-[10px] font-mono-num font-bold">{{ $sakitList->count() }}</span>
                </div>
                <div class="divide-y divide-slate-100 flex-1 max-h-[240px] overflow-y-auto">
                    @forelse($sakitList as $sk)
                        @php
                            $kar = $sk['karyawan'];
                            $ini = collect(explode(' ', $kar->nama_lengkap))->map(fn($w) => mb_substr($w,0,1))->take(2)->implode('');
                        @endphp
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if($kar->foto)
                                    <img src="{{ asset('storage/' . $kar->foto) }}" class="w-7 h-7 rounded-lg object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-7 h-7 rounded-lg bg-sky-50 border border-sky-200/70 text-sky-700 text-[10px] font-extrabold flex items-center justify-center shrink-0">{{ $ini }}</div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 truncate">{{ $kar->nama_lengkap }}</div>
                                    <div class="text-[10.5px] text-slate-400 truncate">{{ $kar->jabatan->nama_jabatan ?? '-' }} · {{ $sk['info'] }}</div>
                                </div>
                            </div>
                            @if($sk['badge'])
                                <span class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200/70 font-semibold text-[10px] shrink-0">{{ $sk['badge'] }}</span>
                            @endif
                        </div>
                    @empty
                        <div class="h-full min-h-[140px] flex flex-col items-center justify-center text-center p-4">
                            <div class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mb-1.5">
                                <i data-lucide="heart-handshake" class="w-4 h-4"></i>
                            </div>
                            <span class="text-[11px] font-medium text-slate-400">Tidak ada karyawan sakit</span>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Card: Izin -->
            <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-violet-50 border border-violet-200/70 text-violet-600 flex items-center justify-center">
                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                        </span>
                        <h4 class="text-xs font-extrabold text-slate-900 mb-0">Karyawan Izin</h4>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-violet-50 text-violet-700 border border-violet-200/70 text-[10px] font-mono-num font-bold">{{ $izinList->count() }}</span>
                </div>
                <div class="divide-y divide-slate-100 flex-1 max-h-[240px] overflow-y-auto">
                    @forelse($izinList as $iz)
                        @php
                            $kar = $iz['karyawan'];
                            $ini = collect(explode(' ', $kar->nama_lengkap))->map(fn($w) => mb_substr($w,0,1))->take(2)->implode('');
                        @endphp
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if($kar->foto)
                                    <img src="{{ asset('storage/' . $kar->foto) }}" class="w-7 h-7 rounded-lg object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-7 h-7 rounded-lg bg-violet-50 border border-violet-200/70 text-violet-700 text-[10px] font-extrabold flex items-center justify-center shrink-0">{{ $ini }}</div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 truncate">{{ $kar->nama_lengkap }}</div>
                                    <div class="text-[10.5px] text-slate-400 truncate">{{ $kar->jabatan->nama_jabatan ?? '-' }} · {{ $iz['info'] }}</div>
                                </div>
                            </div>
                            @if($iz['badge'])
                                <span class="px-2 py-0.5 rounded-md bg-violet-50 text-violet-700 border border-violet-200/70 font-semibold text-[10px] shrink-0">{{ $iz['badge'] }}</span>
                            @endif
                        </div>
                    @empty
                        <div class="h-full min-h-[140px] flex flex-col items-center justify-center text-center p-4">
                            <div class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mb-1.5">
                                <i data-lucide="file-check" class="w-4 h-4"></i>
                            </div>
                            <span class="text-[11px] font-medium text-slate-400">Tidak ada karyawan izin</span>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Card: Cuti -->
            <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center">
                            <i data-lucide="sun" class="w-3.5 h-3.5"></i>
                        </span>
                        <h4 class="text-xs font-extrabold text-slate-900 mb-0">Karyawan Cuti</h4>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-mono-num font-bold">{{ $cutiList->count() }}</span>
                </div>
                <div class="divide-y divide-slate-100 flex-1 max-h-[240px] overflow-y-auto">
                    @forelse($cutiList as $ct)
                        @php
                            $kar = $ct['karyawan'];
                            $ini = collect(explode(' ', $kar->nama_lengkap))->map(fn($w) => mb_substr($w,0,1))->take(2)->implode('');
                        @endphp
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if($kar->foto)
                                    <img src="{{ asset('storage/' . $kar->foto) }}" class="w-7 h-7 rounded-lg object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-7 h-7 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-700 text-[10px] font-extrabold flex items-center justify-center shrink-0">{{ $ini }}</div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 truncate">{{ $kar->nama_lengkap }}</div>
                                    <div class="text-[10.5px] text-slate-400 truncate">{{ $kar->jabatan->nama_jabatan ?? '-' }} · {{ $ct['info'] }}</div>
                                </div>
                            </div>
                            @if($ct['badge'])
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 font-semibold text-[10px] shrink-0">{{ $ct['badge'] }}</span>
                            @endif
                        </div>
                    @empty
                        <div class="h-full min-h-[140px] flex flex-col items-center justify-center text-center p-4">
                            <div class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mb-1.5">
                                <i data-lucide="calendar-check" class="w-4 h-4"></i>
                            </div>
                            <span class="text-[11px] font-medium text-slate-400">Tidak ada karyawan cuti</span>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
$(function () {
    if (typeof flatpickr !== 'undefined') {
        flatpickr('.flatpickr-date', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd M Y',
            allowInput: false
        });
    }
});
</script>
@endpush
