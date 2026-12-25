@extends('layouts.mobile.modern')

@section('title', 'Presensi')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 text-white active:scale-95 transition">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@section('header_right')
    <a href="{{ route('mobile.histori') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 text-white active:scale-95 transition" title="Riwayat">
        <ion-icon name="time-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@section('content')
@php
    $isHostLive = $karyawan?->isHostLive() ?? false;
    $openSesi = $isHostLive ? $sesiHariIni->firstWhere('jam_checkout', null) : null;
    $defaultPlatform = $openSesi?->platform ?? ($platforms->first()?->kode ?? 'shopee');
    $defaultPlatformName = $platforms->firstWhere('kode', $defaultPlatform)?->nama ?? ucfirst($defaultPlatform);
    $defaultShiftLabel = $openSesi?->shift ? 'Shift ' . $openSesi->shift->shift_ke : '';
    $defaultShiftTime = $openSesi?->shift
        ? (substr($openSesi->shift->jam_mulai, 0, 5) . ' – ' . substr($openSesi->shift->jam_selesai, 0, 5) . ' WIB')
        : '';
@endphp
<div class="px-3 pt-3 pb-24 space-y-3"
     @if($isHostLive)
     x-data="{
        step: {{ $openSesi ? 3 : 1 }},
        selectedPlatform: @js($defaultPlatform),
        selectedPlatformName: @js($defaultPlatformName),
        selectedShiftId: {{ $openSesi?->host_shift_id ?? 'null' }},
        selectedScheduleId: @js((string) ($openSesi?->host_schedule_id ?? '')),
        selectedShiftLabel: @js($defaultShiftLabel),
        selectedShiftTime: @js($defaultShiftTime),
        activeSessionId: {{ $openSesi?->id ?? 'null' }},
        init() {
            if (this.step === 3) {
                setTimeout(() => { if (window.mMapInstance) window.mMapInstance.invalidateSize(); }, 250);
            }
        },
        selectPlatform(kode, nama) {
            this.selectedPlatform = kode;
            this.selectedPlatformName = nama;
            this.step = 2;
        },
        enterPresensi(shiftId, scheduleId, label, time, sessionId) {
            this.selectedShiftId = shiftId;
            this.selectedScheduleId = scheduleId || '';
            this.selectedShiftLabel = label;
            this.selectedShiftTime = time;
            this.activeSessionId = sessionId || null;
            this.step = 3;
            setTimeout(() => { if (window.mMapInstance) window.mMapInstance.invalidateSize(); }, 200);
        }
     }"
     @endif>
    @if(session('success'))
        <div class="px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
            <ion-icon name="checkmark-circle" class="text-base text-emerald-600 shrink-0"></ion-icon>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('info'))
        <div class="px-3.5 py-2.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs font-medium flex items-center gap-2">
            <ion-icon name="information-circle" class="text-base text-blue-600 shrink-0"></ion-icon>
            <span>{{ session('info') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center gap-2">
            <ion-icon name="alert-circle" class="text-base text-rose-600 shrink-0"></ion-icon>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($isHostLive)
        {{-- STEPPER INDIKATOR HOST LIVE --}}
        <div x-show="!activeSessionId" x-cloak class="bg-white rounded-2xl border border-slate-200/80 px-3 py-2.5 shadow-2xs flex items-center justify-between text-[11px] font-bold">
            <button type="button" @click="step = 1" class="flex items-center gap-1.5 cursor-pointer" :class="step >= 1 ? 'text-slate-900' : 'text-slate-400'">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] text-white" :style="step >= 1 ? 'background-color: {{ $t['primary'] }};' : 'background-color: #cbd5e1;'">1</span>
                <span>Platform</span>
            </button>
            <div class="flex-1 h-px bg-slate-200 mx-2"></div>
            <button type="button" @click="if(selectedPlatform) step = 2" class="flex items-center gap-1.5 cursor-pointer" :class="step >= 2 ? 'text-slate-900' : 'text-slate-400'">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] text-white" :style="step >= 2 ? 'background-color: {{ $t['primary'] }};' : 'background-color: #cbd5e1;'">2</span>
                <span>Jadwal Sesi</span>
            </button>
            <div class="flex-1 h-px bg-slate-200 mx-2"></div>
            <div class="flex items-center gap-1.5" :class="step === 3 ? 'text-slate-900' : 'text-slate-400'">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] text-white" :style="step === 3 ? 'background-color: {{ $t['primary'] }};' : 'background-color: #cbd5e1;'">3</span>
                <span>Presensi</span>
            </div>
        </div>

        {{-- SCREEN 1: PILIHAN PLATFORM --}}
        <div x-show="step === 1" x-cloak class="space-y-3">
            <div class="relative overflow-hidden rounded-2xl shadow-sm border border-black/5 p-4 text-white"
                 style="background: linear-gradient(135deg, {{ $t['primary'] }}, {{ $t['primary_light'] }});">
                <div class="text-[11px] uppercase tracking-wider text-white/75 font-bold">Langkah 1 dari 3</div>
                <div class="text-base font-extrabold mt-0.5">Pilih Platform Live</div>
                <div class="text-xs text-white/80 mt-0.5">Pilih platform tempat Anda bertugas hari ini sebelum memilih jadwal shift.</div>
            </div>

            <div class="space-y-2.5">
                @forelse($platforms as $pf)
                    @php
                        $schedCount = $jadwalHariIni->where('platform', $pf->kode)->count();
                        $liveCount = $sesiHariIni->where('platform', $pf->kode)->whereNull('jam_checkout')->count();
                        $doneCount = $sesiHariIni->where('platform', $pf->kode)->whereNotNull('jam_checkout')->count();
                    @endphp
                    <button type="button"
                            @click="selectPlatform('{{ $pf->kode }}', @js($pf->nama))"
                            class="w-full text-left bg-white hover:bg-slate-50 active:scale-[0.99] border border-slate-200/80 rounded-2xl p-3.5 shadow-2xs transition flex items-center justify-between gap-3 cursor-pointer">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 border"
                                 style="background-color: {{ $t['primary'] }}12; border-color: {{ $t['primary'] }}25; color: {{ $t['primary'] }};">
                                <ion-icon name="videocam-outline" class="text-xl"></ion-icon>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-slate-900 truncate">{{ $pf->nama }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                                    <span>{{ $schedCount }} jadwal hari ini</span>
                                    @if($liveCount > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px]">{{ $liveCount }} sedang live</span>
                                    @endif
                                    @if($doneCount > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold text-[10px]">{{ $doneCount }} selesai</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <ion-icon name="chevron-forward-outline" class="text-lg text-slate-400 shrink-0"></ion-icon>
                    </button>
                @empty
                    <div class="py-10 text-center bg-white rounded-2xl border border-slate-200/80 text-xs text-slate-500">
                        Belum ada platform live aktif di master data.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- SCREEN 2: PILIH JADWAL SESI --}}
        <div x-show="step === 2" x-cloak class="space-y-3">
            <div class="relative overflow-hidden rounded-2xl shadow-sm border border-black/5 p-4 text-white"
                 style="background: linear-gradient(135deg, {{ $t['primary'] }}, {{ $t['primary_light'] }});">
                <svg class="pointer-events-none absolute -right-8 -top-8 w-32 h-32 text-white/10" viewBox="0 0 120 120" fill="currentColor"><circle cx="60" cy="60" r="56" /></svg>
                <div class="relative z-10 flex items-center justify-between gap-2">
                    <button type="button" @click="step = 1" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-[11px] font-bold backdrop-blur-xs transition cursor-pointer">
                        <ion-icon name="arrow-back-outline" class="text-sm"></ion-icon>
                        <span>Ganti Platform</span>
                    </button>
                    <span class="px-2.5 py-1 rounded-xl bg-white text-slate-900 text-[11px] font-extrabold shadow-2xs flex items-center gap-1.5">
                        <ion-icon name="videocam" class="text-xs" style="color: {{ $t['primary'] }};"></ion-icon>
                        <span x-text="selectedPlatformName"></span>
                    </span>
                </div>
                <div class="relative z-10 mt-3 flex items-end justify-between gap-2">
                    <div>
                        <div class="text-[10.5px] uppercase tracking-wider text-white/75 font-bold">Langkah 2 dari 3</div>
                        <div class="text-base font-extrabold mt-0.5">Pilih Jadwal Sesi Live</div>
                    </div>
                    <div class="text-[11px] font-semibold text-white/85 tabular-nums">{{ now()->translatedFormat('D, d M Y') }}</div>
                </div>
            </div>

            @foreach($platforms as $pf)
                <div x-show="selectedPlatform === '{{ $pf->kode }}'" x-cloak class="space-y-1.5">
                    @foreach($shifts as $s)
                        @php
                            $sched = $jadwalHariIni->first(fn ($j) => $j->platform === $pf->kode && (int) $j->host_shift_id === (int) $s->id);
                            $schedAny = ($semuaJadwalHariIni ?? collect())->first(fn ($j) => $j->platform === $pf->kode && (int) $j->host_shift_id === (int) $s->id);
                            $isBackupSlot = $schedAny && $karyawan && (int) $schedAny->karyawan_id !== (int) $karyawan->id;
                            $sesi = $sesiHariIni->first(fn ($ss) => $ss->platform === $pf->kode && (int) $ss->host_shift_id === (int) $s->id);
                            $sesiOther = !$sesi ? ($semuaSesiHariIni ?? collect())->first(fn ($ss) => $ss->platform === $pf->kode && (int) $ss->host_shift_id === (int) $s->id && (!$karyawan || (int) $ss->karyawan_id !== (int) $karyawan->id)) : null;
                            $isSedangLive = $sesi && $sesi->jam_checkout === null;
                            $isSelesai = $sesi && $sesi->jam_checkout !== null;
                            $shiftTime = substr($s->jam_mulai, 0, 5) . '–' . substr($s->jam_selesai, 0, 5);
                            $checkinWin = $s->checkinWindowState();
                        @endphp
                        <div class="rounded-xl border px-3 py-2 shadow-2xs transition-all duration-150 {{ $isSedangLive ? 'border-emerald-300 bg-emerald-50/40' : ($sched ? 'border-pink-300/80 bg-white' : ($isBackupSlot ? 'border-amber-200/90 bg-white' : 'border-slate-200/80 bg-white')) }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-lg flex flex-col items-center justify-center shrink-0 font-black border {{ $isSedangLive ? 'bg-emerald-100 border-emerald-200 text-emerald-700' : ($isSelesai ? 'bg-slate-100 border-slate-200 text-slate-500' : ($sched ? 'border-pink-200' : ($isBackupSlot ? 'bg-amber-50 border-amber-200 text-amber-700' : 'bg-slate-50 border-slate-200/80 text-slate-700'))) }}"
                                         @if(!$isSedangLive && !$isSelesai && $sched) style="background-color: {{ $t['primary'] }}14; color: {{ $t['primary'] }};" @endif>
                                        <span class="text-[8px] font-bold uppercase leading-none opacity-65">S{{ $s->shift_ke }}</span>
                                        <span class="text-[10.5px] leading-tight tabular-nums">{{ $s->durasi_jam }}j</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-xs font-extrabold text-slate-900 truncate">{{ $s->nama_shift ?: ('Shift ' . $s->shift_ke) }}</span>
                                            @if($sched)
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-pink-100 text-pink-700 whitespace-nowrap shrink-0">Jadwal Saya</span>
                                            @elseif($isBackupSlot)
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-800 whitespace-nowrap shrink-0">
                                                    Jadwal: {{ \Illuminate\Support\Str::words($schedAny->karyawan->nama_lengkap ?? '-', 2, '') }}
                                                </span>
                                            @endif
                                            @if($isSedangLive)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-100 text-emerald-700 whitespace-nowrap shrink-0">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Live
                                                </span>
                                            @elseif($isSelesai)
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-slate-200 text-slate-700 whitespace-nowrap shrink-0">Selesai</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1 whitespace-nowrap tabular-nums">
                                            <ion-icon name="time-outline" class="text-[11px] text-slate-400 shrink-0"></ion-icon>
                                            <span>{{ $shiftTime }} WIB</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    @if(!$sesi && $sesiOther)
                                        <span class="h-8 px-2.5 rounded-lg bg-slate-100 text-slate-500 border border-slate-200 text-[10px] font-bold inline-flex items-center gap-1 whitespace-nowrap">
                                            <ion-icon name="person-outline" class="text-xs"></ion-icon>
                                            <span>{{ \Illuminate\Support\Str::words($sesiOther->karyawan->nama_lengkap ?? 'Terisi', 1, '') }}</span>
                                        </span>
                                    @elseif(!$sesi)
                                        @if(!$checkinWin['allowed'])
                                            <button type="button" disabled
                                                    class="h-8 px-2.5 rounded-lg bg-slate-100 text-slate-400 border border-slate-200 text-[10.5px] font-bold inline-flex items-center gap-1 whitespace-nowrap cursor-not-allowed"
                                                    title="{{ $checkinWin['message'] }}">
                                                <ion-icon name="lock-closed-outline" class="text-xs"></ion-icon>
                                                <span>{{ $checkinWin['label'] }}</span>
                                            </button>
                                        @elseif($isBackupSlot)
                                            <button type="button"
                                                    @click="enterPresensi({{ $s->id }}, '{{ $schedAny?->id ?? '' }}', 'Shift {{ $s->shift_ke }}', '{{ $shiftTime }} WIB (Backup {{ $schedAny->karyawan->nama_lengkap ?? '' }})', null)"
                                                    class="h-8 px-3 rounded-lg text-white text-[11px] font-bold shadow-2xs active:scale-95 transition inline-flex items-center gap-1 whitespace-nowrap cursor-pointer"
                                                    style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                                                <span>Backup</span>
                                                <ion-icon name="swap-horizontal-outline" class="text-xs"></ion-icon>
                                            </button>
                                        @else
                                            <button type="button"
                                                    @click="enterPresensi({{ $s->id }}, '{{ $schedAny?->id ?? '' }}', 'Shift {{ $s->shift_ke }}', '{{ $shiftTime }} WIB', null)"
                                                    class="h-8 px-3 rounded-lg text-white text-[11px] font-bold shadow-2xs active:scale-95 transition inline-flex items-center gap-1 whitespace-nowrap cursor-pointer"
                                                    style="background: linear-gradient(135deg, {{ $t['primary'] }}, {{ $t['primary_light'] }});">
                                                <span>Masuk</span>
                                                <ion-icon name="arrow-forward-outline" class="text-xs"></ion-icon>
                                            </button>
                                        @endif
                                    @elseif($isSedangLive)
                                        <button type="button"
                                                @click="enterPresensi({{ $s->id }}, '{{ $sched?->id ?? '' }}', 'Shift {{ $s->shift_ke }}', '{{ $shiftTime }} WIB', {{ $sesi->id }})"
                                                class="h-8 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold shadow-2xs active:scale-95 transition inline-flex items-center gap-1 whitespace-nowrap cursor-pointer">
                                            <span>Pulang</span>
                                            <ion-icon name="arrow-forward-outline" class="text-xs"></ion-icon>
                                        </button>
                                    @else
                                        <span class="text-[11px] font-extrabold text-emerald-700 tabular-nums whitespace-nowrap">
                                            Rp {{ number_format($sesi->upah_terhitung, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($isSedangLive)
                                <div class="mt-1.5 pt-1.5 border-t border-emerald-200/60 text-[10.5px] text-emerald-800 flex items-center justify-between">
                                    <span>Check-in: <strong class="tabular-nums">{{ $sesi->jam_checkin?->format('H:i') }} WIB</strong></span>
                                    @if($sesi->menit_telat > 0)
                                        <span class="text-amber-700 font-semibold">Telat {{ $sesi->menit_telat }}m</span>
                                    @endif
                                </div>
                            @elseif($isSelesai)
                                <div class="mt-1.5 pt-1.5 border-t border-slate-100 text-[10.5px] text-slate-500 flex items-center justify-between tabular-nums">
                                    <span>{{ $sesi->jam_checkin?->format('H:i') }} – {{ $sesi->jam_checkout?->format('H:i') }} WIB</span>
                                    <span>{{ $sesi->durasi_menit_aktual }} mnt</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif

    {{-- SCREEN 3 (HOST LIVE) / HALAMAN UTAMA (NON-HOST): KAMERA & PRESENSI --}}
    <div @if($isHostLive) x-show="step === 3" x-cloak @endif class="space-y-3">
        {{-- Camera Preview --}}
    <div class="relative w-full overflow-hidden rounded-2xl bg-slate-900 border border-slate-200/80 shadow-sm shrink-0"
         @if($isHostLive)
             :class="activeSessionId ? '!sticky top-[calc(3.75rem+env(safe-area-inset-top)+0.5rem)] z-10' : ''"
             :style="activeSessionId ? 'height: 36vh; min-height: 250px;' : 'height: 44vh; min-height: 280px;'"
         @else
             style="height: 44vh; min-height: 280px;"
         @endif>
        <video id="selfieVideo" autoplay playsinline webkit-playsinline muted class="w-full h-full object-cover" style="transform: scaleX(-1); -webkit-transform: scaleX(-1);"></video>
        <button type="button" id="camTapPlayBtn" class="hidden absolute inset-0 z-20 flex flex-col items-center justify-center bg-slate-900/70 text-white text-xs font-bold gap-1.5 cursor-pointer">
            <ion-icon name="videocam-outline" class="text-2xl text-pink-300"></ion-icon>
            <span>Ketuk untuk tampilkan kamera</span>
        </button>
        <canvas id="selfieCanvas" class="hidden"></canvas>
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/70 via-transparent to-slate-950/20"></div>

        <div class="absolute top-3 left-3 right-3 space-y-2 z-10">
            <div class="flex items-center justify-between gap-2 pointer-events-none">
                <span id="jarakBadge" class="px-2.5 py-1 rounded-lg bg-slate-900/60 backdrop-blur-sm text-white text-[10.5px] font-medium tabular-nums truncate">
                    {{ $cabang->nama_cabang ?? 'Kantor' }} ({{ $cabang->radius_cabang ?? 100 }}m)
                </span>
                <span id="gpsBadge" role="button" tabindex="0" class="pointer-events-auto cursor-pointer inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900/60 backdrop-blur-sm text-white/95 text-[10.5px] font-medium shrink-0 active:scale-95 transition">
                    <ion-icon name="location-outline" class="text-xs"></ion-icon>
                    <span>Mencari GPS...</span>
                </span>
            </div>

            @if($isHostLive)
                <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-slate-900/60 backdrop-blur-sm text-white text-[11px]">
                    <button type="button" x-show="!activeSessionId" @click="step = 2" class="inline-flex items-center gap-1 font-bold text-white/90 hover:text-white cursor-pointer shrink-0">
                        <ion-icon name="arrow-back-outline" class="text-sm"></ion-icon>
                        <span>Ganti</span>
                    </button>
                    <div class="flex items-center gap-1.5 min-w-0 ml-auto truncate">
                        <ion-icon name="videocam" class="text-xs text-pink-300 shrink-0"></ion-icon>
                        <span class="font-bold truncate" x-text="selectedPlatformName + ' · ' + selectedShiftLabel"></span>
                        <span class="text-white/75 tabular-nums shrink-0" x-text="'(' + selectedShiftTime + ')'"></span>
                    </div>
                </div>
            @endif
        </div>

        <div class="absolute bottom-3 left-3.5 pointer-events-none text-white z-10">
            <div id="liveClock" class="text-2xl font-semibold tracking-tight tabular-nums leading-none">{{ now()->format('H:i:s') }}</div>
            <div class="text-[11px] text-white/85 mt-1">{{ now()->translatedFormat('l, d M Y') }}</div>
        </div>

        {{-- Mini Map Semi-Transparan di Dalam Kamera --}}
        <div class="absolute bottom-3 right-3 w-24 h-20 rounded-xl overflow-hidden border border-white/30 shadow-lg opacity-85 z-10">
            <div id="mobileMap" class="w-full h-full"></div>
        </div>

        <div id="camFallback" class="hidden absolute inset-0 bg-slate-900 flex flex-col items-center justify-center text-white p-5 text-center z-20">
            <ion-icon name="camera-outline" class="text-3xl text-white/70 mb-2"></ion-icon>
            <div class="text-xs font-semibold mb-1">Kamera tidak dapat diakses</div>
            <div class="text-[11px] text-white/65 mb-3">Silakan ambil atau pilih foto selfie dari perangkat Anda.</div>
            <label class="px-4 py-2 rounded-lg bg-white text-slate-900 text-xs font-semibold cursor-pointer">
                Pilih Foto
                <input type="file" id="selfieFile" accept="image/*" capture="user" class="hidden">
            </label>
            <div id="fileSelectedInfo" class="text-[11px] text-emerald-400 font-medium mt-2 hidden">Foto siap dikirim</div>
        </div>
    </div>

    {{-- Action Card dengan Background Tema & Ornamen Elegan --}}
    <div id="checkoutActionCard" class="relative z-20 overflow-hidden rounded-2xl shadow-lg border border-black/5"
         style="background: linear-gradient(135deg, {{ $t['primary'] }}, {{ $t['primary_light'] }});">
        {{-- Ornamen Geometris Halus --}}
        <svg class="pointer-events-none absolute -right-8 -top-8 w-36 h-36 text-white/10" viewBox="0 0 120 120" fill="currentColor">
            <circle cx="60" cy="60" r="56" />
        </svg>
        <svg class="pointer-events-none absolute -left-10 bottom-10 w-28 h-28 text-white/10" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="10">
            <circle cx="60" cy="60" r="48" />
        </svg>

        {{-- Header Info Karyawan & Jadwal (Themed) --}}
        <div class="relative z-10 px-4 pt-3.5 pb-3 flex items-center justify-between text-white shrink-0">
            <div class="min-w-0 pr-2">
                <div class="font-semibold text-sm truncate">{{ $karyawan->nama_lengkap ?? auth()->user()->name }}</div>
                <div class="text-[11px] text-white/85 mt-0.5 truncate">
                    @if($hariLiburHariIni)
                        Libur: <span class="font-semibold text-amber-200">{{ $hariLiburHariIni->nama_libur }}</span>
                    @elseif($karyawan?->isHostLive())
                        @if($jadwalHariIni->isEmpty())
                            Jadwal hari ini: Belum dijadwalkan
                        @else
                            {{ $jadwalHariIni->map(fn($j) => 'Shift ' . ($j->shift->shift_ke ?? '-') . ' (' . substr($j->shift->jam_mulai ?? '', 0, 5) . '–' . substr($j->shift->jam_selesai ?? '', 0, 5) . ' ' . ucfirst($j->platform) . ')')->implode(', ') }}
                        @endif
                    @elseif(!empty($sched['is_libur']))
                        Jadwal hari ini: <span class="font-semibold text-amber-200">{{ $sched['nama'] ?? 'Libur' }}</span>
                    @elseif($karyawan?->isContentCreator())
                        Jadwal: {{ $sched['masuk'] ?? ($ccJamMasuk ?? '09:00') }} – {{ $sched['pulang'] ?? ($ccJamPulang ?? '17:00') }} WIB (Target {{ $ccTargetMinggu ?? 4 }} hr/mgg)
                    @else
                        Jadwal{{ ($sched['source'] ?? 'default') !== 'default' && !empty($sched['nama']) ? ' (' . $sched['nama'] . ')' : '' }}: {{ $sched['masuk'] ?? ($staffJamMasuk ?? '08:00') }} – {{ $sched['pulang'] ?? ($staffJamPulang ?? '17:00') }} WIB{{ !empty($sched['lintas_hari']) ? ' (+1)' : '' }}
                    @endif
                </div>
            </div>
            <a href="{{ route('mobile.histori') }}" class="px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white text-[11px] font-medium flex items-center gap-1 shrink-0 backdrop-blur-xs transition">
                <ion-icon name="time-outline"></ion-icon><span>Riwayat</span>
            </a>
        </div>

        {{-- Panel Aksi Putih Bersih di Dalam Card Tema --}}
        <div class="relative z-10 bg-white rounded-t-2xl p-3.5 space-y-3">
            @if(($cabangList ?? collect())->count() > 1)
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-2.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-700 shrink-0">
                        <ion-icon name="business-outline" class="text-sm" style="color: {{ $t['primary'] }};"></ion-icon>
                        <span>Lokasi Absen</span>
                    </div>
                    <select id="selectCabangAbsen"
                            class="flex-1 min-w-0 h-8 px-2.5 text-xs font-bold text-slate-800 rounded-lg border border-slate-200 bg-white focus:outline-none">
                        @foreach($cabangList as $cb)
                            <option value="{{ $cb->id }}" @selected(($cabang?->id ?? null) == $cb->id)>
                                {{ $cb->nama_cabang }} (maks {{ $cb->radius_cabang }}m)
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            @if($karyawan?->isHostLive())
                {{-- MODE CHECK-IN (BELUM ABSEN MASUK) --}}
                <div x-show="!activeSessionId" x-cloak class="space-y-3">
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 flex items-center justify-between">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Sesi Dipilih</div>
                            <div class="text-xs font-extrabold text-slate-900 mt-0.5" x-text="selectedPlatformName + ' — ' + selectedShiftLabel"></div>
                            <div class="text-[11px] text-slate-500 tabular-nums mt-0.5" x-text="selectedShiftTime"></div>
                        </div>
                        <span class="px-2 py-1 rounded-lg text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Absen Masuk</span>
                    </div>

                    <form action="{{ route('mobile.presensi.live.checkin') }}" method="POST" class="host-checkin-form m-0 space-y-2">
                        @csrf
                        <input type="hidden" name="platform" x-bind:value="selectedPlatform">
                        <input type="hidden" name="host_shift_id" x-bind:value="selectedShiftId">
                        <input type="hidden" name="host_schedule_id" x-bind:value="selectedScheduleId">
                        <input type="hidden" name="foto_selfie" class="host-selfie-input">
                        <input type="hidden" name="lokasi" class="host-lokasi-input">
                        <input type="hidden" name="cabang_id" value="{{ $cabang?->id }}" class="selected-cabang-input">
                        <div class="host-gps-warn hidden px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200/80 text-[11px] font-medium text-amber-800 flex items-center gap-1.5">
                            <ion-icon name="warning-outline" class="text-sm shrink-0"></ion-icon>
                            <span class="host-gps-warn-text">Menunggu sinyal GPS...</span>
                        </div>
                        <button type="submit"
                                class="host-submit-btn w-full h-11 rounded-xl text-white text-xs font-bold shadow-xs active:scale-[0.99] transition flex items-center justify-center gap-2 cursor-pointer"
                                style="background-color: {{ $t['primary'] }};">
                            <ion-icon name="camera-outline" class="text-base"></ion-icon>
                            <span>Absen Masuk Sekarang (Selfie &amp; GPS)</span>
                        </button>
                    </form>
                </div>

                {{-- MODE CHECK-OUT & LAPORAN (SEDANG LIVE) --}}
                @foreach($sesiHariIni->whereNull('jam_checkout') as $activeSesi)
                    @php
                        $durasiSekarang = max(1, (int) ($activeSesi->jam_checkin?->diffInMinutes(now()) ?? 1));
                        $targetMenit = max(1, (int) ($activeSesi->shift?->durasi_jam ?? 3) * 60);
                        $isDurasiPenuh = $durasiSekarang >= $targetMenit;
                        $platformLabel = $platforms->firstWhere('kode', $activeSesi->platform)?->nama ?? strtoupper($activeSesi->platform);
                    @endphp
                    <form x-show="activeSessionId === {{ $activeSesi->id }}"
                          x-cloak
                          action="{{ route('mobile.presensi.live.checkout', $activeSesi) }}"
                          method="POST"
                          enctype="multipart/form-data"
                          data-durasi-penuh="{{ $isDurasiPenuh ? '1' : '0' }}"
                          data-durasi-text="{{ $durasiSekarang }} / {{ $targetMenit }} menit"
                          data-checkin-ts="{{ $activeSesi->jam_checkin?->timestamp ?? now()->timestamp }}"
                          data-target-menit="{{ $targetMenit }}"
                          class="host-checkout-form space-y-2.5">
                        @csrf
                        <input type="hidden" name="foto_selfie" class="host-selfie-input">
                        <input type="hidden" name="lokasi" class="host-lokasi-input">
                        <input type="hidden" name="cabang_id" value="{{ $cabang?->id }}" class="selected-cabang-input">
                        <input type="hidden" name="alasan_sakit" value="0" class="host-alasan-sakit-input">
                        <input type="hidden" name="is_cohost" value="0" class="host-cohost-input">
                        <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                                    <span class="font-extrabold text-emerald-950 truncate">Sedang Live · Shift {{ $activeSesi->shift->shift_ke ?? '-' }} ({{ $platformLabel }})</span>
                                </div>
                                <span class="host-durasi-badge px-2 py-0.5 rounded-md {{ $isDurasiPenuh ? 'bg-emerald-600' : 'bg-amber-500' }} text-white text-[10px] font-bold whitespace-nowrap shrink-0">
                                    {{ $isDurasiPenuh ? 'Durasi Penuh' : 'Pulang Cepat' }}
                                </span>
                            </div>
                            <div class="mt-2 pt-2 border-t border-emerald-200/70 grid grid-cols-2 divide-x divide-emerald-200/70">
                                <div class="pr-2">
                                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700/75">Check-in</div>
                                    <div class="text-xs font-extrabold text-emerald-900 tabular-nums mt-0.5">{{ $activeSesi->jam_checkin?->format('H:i') }} WIB</div>
                                </div>
                                <div class="pl-3">
                                    <div class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700/75">Durasi Berjalan</div>
                                    <div class="host-live-timer text-xs font-extrabold text-emerald-900 tabular-nums mt-0.5">{{ $durasiSekarang }} / {{ $targetMenit }} mnt</div>
                                </div>
                            </div>
                        </div>

                        <div class="host-gps-warn hidden px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200/80 text-[11px] font-medium text-amber-800 flex items-center gap-1.5">
                            <ion-icon name="warning-outline" class="text-sm shrink-0"></ion-icon>
                            <span class="host-gps-warn-text">Menunggu sinyal GPS...</span>
                        </div>

                        <div class="px-2.5 py-2 rounded-lg bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 flex items-center gap-1.5">
                            <ion-icon name="information-circle-outline" class="text-sm text-slate-400 shrink-0"></ion-icon>
                            <span>Laporan penjualan bisa diisi nanti melalui menu <strong>Riwayat Presensi</strong>.</span>
                        </div>

                        <button type="submit" class="host-submit-btn w-full h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <ion-icon name="camera-outline" class="text-base"></ion-icon>
                            <span>Absen Pulang Sekarang (Selfie &amp; GPS)</span>
                        </button>
                    </form>
                @endforeach
            @else
                <div class="grid {{ $absen4xAktif ? 'grid-cols-4' : 'grid-cols-2' }} divide-x divide-slate-200 py-0.5 text-center sm:text-left">
                    <div class="pr-2">
                        <div class="text-[10.5px] text-slate-500">Masuk</div>
                        <div class="{{ $absen4xAktif ? 'text-sm' : 'text-lg' }} font-semibold text-slate-900 tabular-nums mt-0.5">{{ $presensiHariIni?->jam_masuk ? substr($presensiHariIni->jam_masuk, 0, 5) : '--:--' }}</div>
                    </div>
                    @if($absen4xAktif)
                        <div class="px-2">
                            <div class="text-[10.5px] text-slate-500">Ist. Keluar</div>
                            <div class="text-sm font-semibold text-slate-900 tabular-nums mt-0.5">{{ $presensiHariIni?->jam_istirahat_keluar ? substr($presensiHariIni->jam_istirahat_keluar, 0, 5) : '--:--' }}</div>
                        </div>
                        <div class="px-2">
                            <div class="text-[10.5px] text-slate-500">Ist. Masuk</div>
                            <div class="text-sm font-semibold text-slate-900 tabular-nums mt-0.5">{{ $presensiHariIni?->jam_istirahat_masuk ? substr($presensiHariIni->jam_istirahat_masuk, 0, 5) : '--:--' }}</div>
                        </div>
                    @endif
                    <div class="pl-2">
                        <div class="text-[10.5px] text-slate-500">Pulang</div>
                        <div class="{{ $absen4xAktif ? 'text-sm' : 'text-lg' }} font-semibold text-slate-900 tabular-nums mt-0.5">{{ $presensiHariIni?->jam_pulang ? substr($presensiHariIni->jam_pulang, 0, 5) : '--:--' }}</div>
                    </div>
                </div>

                <form action="{{ route('mobile.presensi.store') }}" method="POST" id="formMobilePresensi">
                    @csrf
                    <input type="hidden" name="foto_selfie" id="fotoSelfieInput">
                    <input type="hidden" name="lokasi" id="lokasiInput">
                    <input type="hidden" name="cabang_id" value="{{ $cabang?->id }}" class="selected-cabang-input">
                    @if(!$presensiHariIni)
                        @if(!($windowMasuk['allowed'] ?? true))
                            <button type="button" disabled class="w-full h-11 rounded-xl bg-slate-200 text-slate-500 text-sm font-semibold flex items-center justify-center gap-2 cursor-not-allowed">
                                <ion-icon name="lock-closed-outline" class="text-lg"></ion-icon>
                                <span>Check-In Ditutup ({{ $windowMasuk['label'] }} WIB)</span>
                            </button>
                        @else
                            <button type="submit" class="w-full h-11 rounded-xl text-white text-sm font-semibold shadow-xs active:scale-[0.99] transition flex items-center justify-center gap-2"
                                    style="background-color: {{ $t['primary'] }};">
                                <ion-icon name="camera-outline" class="text-lg"></ion-icon>
                                <span>Check-In Sekarang</span>
                            </button>
                        @endif
                    @elseif($absen4xAktif && !$presensiHariIni->jam_istirahat_keluar)
                        <button type="submit" class="w-full h-11 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold shadow-xs active:scale-[0.99] transition flex items-center justify-center gap-2">
                            <ion-icon name="cafe-outline" class="text-lg"></ion-icon>
                            <span>Absen Keluar Istirahat</span>
                        </button>
                    @elseif($absen4xAktif && !$presensiHariIni->jam_istirahat_masuk)
                        <button type="submit" class="w-full h-11 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold shadow-xs active:scale-[0.99] transition flex items-center justify-center gap-2">
                            <ion-icon name="return-down-back-outline" class="text-lg"></ion-icon>
                            <span>Absen Kembali Istirahat</span>
                        </button>
                    @elseif(!$presensiHariIni->jam_pulang)
                        @if(!($windowPulang['allowed'] ?? true))
                            <button type="button" disabled class="w-full h-11 rounded-xl bg-slate-200 text-slate-500 text-sm font-semibold flex items-center justify-center gap-2 cursor-not-allowed">
                                <ion-icon name="lock-closed-outline" class="text-lg"></ion-icon>
                                <span>Check-Out Ditutup ({{ $windowPulang['label'] }} WIB)</span>
                            </button>
                        @else
                            <button type="submit" class="w-full h-11 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-xs active:scale-[0.99] transition flex items-center justify-center gap-2">
                                <ion-icon name="camera-outline" class="text-lg"></ion-icon>
                                <span>Check-Out Pulang</span>
                            </button>
                        @endif
                    @else
                        <div class="py-2.5 px-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium text-center flex items-center justify-center gap-1.5">
                            <ion-icon name="checkmark-circle" class="text-base text-emerald-600"></ion-icon>
                            <span>Presensi hari ini sudah lengkap</span>
                        </div>
                    @endif
                </form>
            @endif
        </div>
    </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    setInterval(() => {
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        const el = document.getElementById('liveClock');
        if (el) el.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    }, 1000);

    const video = document.getElementById('selfieVideo');
    const canvas = document.getElementById('selfieCanvas');
    const fallback = document.getElementById('camFallback');
    const fotoInput = document.getElementById('fotoSelfieInput');
    const lokasiInput = document.getElementById('lokasiInput');
    const gpsBadge = document.getElementById('gpsBadge');
    const jarakBadge = document.getElementById('jarakBadge');
    let camReady = false;

    const cabangOptions = @js(($cabangList ?? collect())->mapWithKeys(fn ($cb) => [
        $cb->id => [
            'id' => $cb->id,
            'nama' => $cb->nama_cabang,
            'coord' => array_map('floatval', explode(',', $cb->lokasi_cabang ?: '-7.327400,108.220700')),
            'radius' => (int) ($cb->radius_cabang ?? 100),
        ],
    ]));
    let activeCabangId = {{ (int) ($cabang->id ?? 0) }};
    let cabangCoord = "{{ $cabang->lokasi_cabang ?? '-7.327400,108.220700' }}".split(',').map(Number);
    let cabangRadius = {{ (int) ($cabang->radius_cabang ?? 100) }};
    let mMap = null, userMarker = null, cabangMarker = null, cabangCircle = null;
    let currentUserLatLng = null;

    if (window.L && document.getElementById('mobileMap')) {
        mMap = L.map('mobileMap', { zoomControl: false, attributionControl: false }).setView(cabangCoord, 16);
        window.mMapInstance = mMap;
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(mMap);
        cabangMarker = L.marker(cabangCoord).addTo(mMap).bindPopup("{{ $cabang->nama_cabang ?? 'Kantor' }}");
        cabangCircle = L.circle(cabangCoord, {
            radius: cabangRadius,
            color: "{{ $t['primary'] }}",
            fillColor: "{{ $t['primary'] }}",
            fillOpacity: 0.16,
            weight: 2
        }).addTo(mMap);
    }

    function calcDistanceMeters(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) ** 2;
        return Math.round(2 * R * Math.asin(Math.sqrt(a)));
    }

    function refreshRadiusState() {
        if (!currentUserLatLng) return;
        const [uLat, uLng] = currentUserLatLng;
        const dist = calcDistanceMeters(uLat, uLng, cabangCoord[0], cabangCoord[1]);
        const inRadius = dist <= cabangRadius;
        if (jarakBadge) {
            const cbName = cabangOptions[activeCabangId]?.nama || 'Kantor';
            jarakBadge.textContent = `${cbName}: ${dist} m · ${inRadius ? 'Dalam Radius' : 'Luar Radius'} (${cabangRadius}m)`;
            jarakBadge.className = 'px-2.5 py-1 rounded-lg text-[10.5px] font-semibold tabular-nums truncate ' + (inRadius ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700');
        }
        const enforceRadius = {{ \App\Support\Policy::enabled('host_validasi_radius_aktif', true) ? 'true' : 'false' }};
        document.querySelectorAll('.host-gps-warn').forEach(w => {
            const txt = w.querySelector('.host-gps-warn-text');
            if (!inRadius) {
                w.classList.remove('hidden');
                if (txt) txt.textContent = `Posisi Anda ${dist}m dari cabang (luar radius ${cabangRadius}m).`;
            } else {
                w.classList.add('hidden');
            }
        });
        if (enforceRadius) {
            document.querySelectorAll('.host-submit-btn').forEach(btn => {
                btn.disabled = !inRadius;
                btn.classList.toggle('opacity-50', !inRadius);
                btn.classList.toggle('cursor-not-allowed', !inRadius);
            });
        }
    }

    function selectCabang(id) {
        const opt = cabangOptions[id];
        if (!opt) return;
        activeCabangId = Number(id);
        cabangCoord = opt.coord;
        cabangRadius = opt.radius;
        document.querySelectorAll('.selected-cabang-input').forEach(el => { el.value = activeCabangId; });
        const selEl = document.getElementById('selectCabangAbsen');
        if (selEl && Number(selEl.value) !== activeCabangId) selEl.value = String(activeCabangId);

        if (mMap && cabangMarker && cabangCircle) {
            cabangMarker.setLatLng(cabangCoord).bindPopup(opt.nama);
            cabangCircle.setLatLng(cabangCoord).setRadius(cabangRadius);
            if (currentUserLatLng) {
                mMap.fitBounds([cabangCoord, currentUserLatLng], { padding: [24, 24], maxZoom: 17 });
            } else {
                mMap.setView(cabangCoord, 16);
            }
        }
        refreshRadiusState();
    }

    document.getElementById('selectCabangAbsen')?.addEventListener('change', function () {
        selectCabang(Number(this.value));
    });

    const camTapPlayBtn = document.getElementById('camTapPlayBtn');
    let activeCamStream = null;

    function tryPlayCameraVideo() {
        if (!video) return;
        video.muted = true;
        video.playsInline = true;
        video.setAttribute('playsinline', '');
        video.setAttribute('webkit-playsinline', '');
        const p = video.play();
        if (p && typeof p.then === 'function') {
            p.then(() => {
                camTapPlayBtn?.classList.add('hidden');
            }).catch(() => {
                camTapPlayBtn?.classList.remove('hidden');
            });
        }
    }

    camTapPlayBtn?.addEventListener('click', function () {
        if (!activeCamStream && navigator.mediaDevices?.getUserMedia) {
            startCamera();
        } else {
            tryPlayCameraVideo();
        }
    });

    function startCamera() {
        if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) {
            fallback?.classList.remove('hidden');
            return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'user' } }, audio: false })
            .then(stream => {
                activeCamStream = stream;
                video.srcObject = stream;
                camReady = true;
                fallback?.classList.add('hidden');
                video.onloadedmetadata = () => tryPlayCameraVideo();
                tryPlayCameraVideo();
                setTimeout(() => {
                    if (video.paused || video.videoWidth === 0) {
                        camTapPlayBtn?.classList.remove('hidden');
                    }
                }, 1500);
            })
            .catch(() => fallback?.classList.remove('hidden'));
    }

    startCamera();
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && activeCamStream) {
            tryPlayCameraVideo();
        }
    });

    if (navigator.geolocation) {
        let autoPickedCabang = false;
        const handleGpsPos = pos => {
            const uLat = pos.coords.latitude, uLng = pos.coords.longitude;
            const acc = Math.round(pos.coords.accuracy || 0);
            currentUserLatLng = [uLat, uLng];
            const coord = uLat.toFixed(6) + ',' + uLng.toFixed(6);
            if (lokasiInput) lokasiInput.value = coord;
            document.querySelectorAll('.host-lokasi-input').forEach(el => { el.value = coord; });
            if (gpsBadge) {
                const accNote = acc > 0 ? ` ±${acc}m` : '';
                gpsBadge.innerHTML = `<ion-icon name="location" class="text-xs ${acc > 150 ? 'text-amber-300' : 'text-emerald-400'}"></ion-icon><span>GPS${accNote}</span>`;
            }

            if (!autoPickedCabang) {
                autoPickedCabang = true;
                const optionList = Object.values(cabangOptions);
                if (optionList.length > 1) {
                    let best = optionList[0], bestDist = Infinity;
                    optionList.forEach(o => {
                        const d = calcDistanceMeters(uLat, uLng, o.coord[0], o.coord[1]);
                        if (d < bestDist) { bestDist = d; best = o; }
                    });
                    if (best && best.id !== activeCabangId) {
                        selectCabang(best.id);
                    }
                }
            }

            if (mMap) {
                if (userMarker) {
                    userMarker.setLatLng([uLat, uLng]);
                } else {
                    userMarker = L.circleMarker([uLat, uLng], { radius: 7, color: '#2563eb', fillColor: '#3b82f6', fillOpacity: 1, weight: 2 }).addTo(mMap).bindPopup('Lokasi Anda');
                }
                mMap.fitBounds([cabangCoord, [uLat, uLng]], { padding: [24, 24], maxZoom: 17 });
            }
            refreshRadiusState();

            if (acc > 150) {
                document.querySelectorAll('.host-gps-warn').forEach(w => {
                    const txt = w.querySelector('.host-gps-warn-text');
                    if (txt && !w.classList.contains('hidden')) {
                        txt.textContent += ` (Akurasi ±${acc}m — di iPhone pastikan Lokasi Tepat / Precise Location aktif)`;
                    }
                });
            }
        };

        let lastGpsErrorCode = null;
        const gpsGeoOptions = {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        };

        const handleGpsErr = (err) => {
            if (currentUserLatLng) return;
            lastGpsErrorCode = err?.code ?? null;
            const isDenied = lastGpsErrorCode === 1;
            if (gpsBadge) {
                gpsBadge.innerHTML = isDenied
                    ? '<ion-icon name="location-outline" class="text-xs text-rose-300"></ion-icon><span>GPS Ditolak · Tap</span>'
                    : '<ion-icon name="location-outline" class="text-xs text-amber-300"></ion-icon><span>GPS Off · Tap Ulang</span>';
            }
            const enforceRadius = {{ \App\Support\Policy::enabled('host_validasi_radius_aktif', true) ? 'true' : 'false' }};
            const warnText = isDenied
                ? 'Izin lokasi ditolak browser. Buka Pengaturan Safari/iPhone lalu izinkan Lokasi & Lokasi Akurat.'
                : 'GPS tidak aktif atau sinyal lemah. Aktifkan GPS perangkat lalu tap GPS Off untuk coba ulang.';
            document.querySelectorAll('.host-gps-warn').forEach(w => {
                const txt = w.querySelector('.host-gps-warn-text');
                w.classList.remove('hidden');
                if (txt) txt.textContent = warnText;
            });
            if (enforceRadius) {
                document.querySelectorAll('.host-submit-btn').forEach(btn => {
                    btn.disabled = true;
                    btn.classList.add('opacity-50', 'cursor-not-allowed');
                });
            }
        };

        if (gpsBadge) {
            gpsBadge.addEventListener('click', () => {
                if (currentUserLatLng) return;
                if (lastGpsErrorCode === 1) {
                    alert('Izin lokasi ditolak di browser.\n\nDi iPhone Safari:\n1. Pengaturan iPhone → Privasi & Keamanan → Layanan Lokasi (ON) → Situs Web Safari (Saat Menggunakan App + Lokasi Akurat ON).\n2. Di Safari tap ikon di kiri URL → Pengaturan Situs Web → Lokasi: Izinkan, lalu muat ulang.');
                }
                gpsBadge.innerHTML = '<ion-icon name="location-outline" class="text-xs animate-pulse"></ion-icon><span>Mencari GPS...</span>';
                navigator.geolocation.getCurrentPosition(handleGpsPos, handleGpsErr, gpsGeoOptions);
            });
        }

        navigator.geolocation.watchPosition(handleGpsPos, handleGpsErr, gpsGeoOptions);
    }

    document.getElementById('selfieFile')?.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = ev => {
            if (fotoInput) fotoInput.value = ev.target.result;
            document.getElementById('fileSelectedInfo')?.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });

    function captureSelfieDataUrl() {
        if (camReady && video.videoWidth > 0) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0);
            return canvas.toDataURL('image/jpeg', 0.8);
        }
        return null;
    }

    document.getElementById('formMobilePresensi')?.addEventListener('submit', function () {
        const dataUrl = captureSelfieDataUrl();
        if (dataUrl && fotoInput) {
            fotoInput.value = dataUrl;
        }
    });

    function setHostSubmitLoading(form) {
        const btn = form.querySelector('.host-submit-btn');
        if (!btn) return;
        btn.disabled = true;
        btn.classList.add('opacity-75', 'cursor-not-allowed');
        btn.innerHTML = '<ion-icon name="hourglass-outline" class="text-base animate-spin"></ion-icon><span>Menyimpan...</span>';
    }

    document.querySelectorAll('.host-ss-input').forEach(input => {
        input.addEventListener('change', function () {
            const form = input.closest('form');
            const preview = form?.querySelector('.host-ss-preview');
            const thumb = preview?.querySelector('.host-ss-thumb');
            const nameEl = preview?.querySelector('.host-ss-name');
            const sizeEl = preview?.querySelector('.host-ss-size');
            const file = input.files?.[0];

            if (!file) {
                preview?.classList.add('hidden');
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                input.value = '';
                preview?.classList.add('hidden');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'File Terlalu Besar', text: 'Ukuran screenshot maksimal 2 MB.', confirmButtonColor: '{{ $t['primary'] }}' });
                } else {
                    alert('Ukuran screenshot maksimal 2 MB.');
                }
                return;
            }

            if (nameEl) nameEl.textContent = file.name;
            if (sizeEl) sizeEl.textContent = (file.size / 1024).toFixed(0) + ' KB';
            const reader = new FileReader();
            reader.onload = ev => {
                if (thumb) thumb.src = ev.target.result;
                preview?.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });
    });

    function refreshHostLiveTimers() {
        const nowSec = Math.floor(Date.now() / 1000);
        document.querySelectorAll('.host-checkout-form').forEach(form => {
            const checkinTs = parseInt(form.dataset.checkinTs || '0', 10);
            const targetMenit = parseInt(form.dataset.targetMenit || '180', 10);
            if (!checkinTs) return;

            const mins = Math.max(1, Math.floor((nowSec - checkinTs) / 60));
            const isPenuh = mins >= targetMenit;
            form.dataset.durasiPenuh = isPenuh ? '1' : '0';
            form.dataset.durasiText = `${mins} / ${targetMenit} menit`;

            const timerEl = form.querySelector('.host-live-timer');
            if (timerEl) timerEl.textContent = `${mins} / ${targetMenit} mnt`;

            const badgeEl = form.querySelector('.host-durasi-badge');
            if (badgeEl) {
                badgeEl.textContent = isPenuh ? 'Durasi Penuh' : 'Pulang Cepat';
                badgeEl.className = 'host-durasi-badge px-2 py-0.5 rounded-md text-white text-[10px] font-bold whitespace-nowrap shrink-0 ' + (isPenuh ? 'bg-emerald-600' : 'bg-amber-500');
            }
        });
    }
    setInterval(refreshHostLiveTimers, 15000);

    document.querySelectorAll('.host-checkin-form').forEach(form => {
        form.addEventListener('submit', function () {
            const targetInput = form.querySelector('.host-selfie-input');
            const dataUrl = captureSelfieDataUrl();
            if (targetInput && dataUrl) {
                targetInput.value = dataUrl;
            }
            setHostSubmitLoading(form);
        });
    });

    document.querySelectorAll('.host-checkout-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            const targetInput = form.querySelector('.host-selfie-input');
            const dataUrl = captureSelfieDataUrl();
            if (targetInput && dataUrl) {
                targetInput.value = dataUrl;
            }

            if (form.dataset.confirmed === '1') {
                return;
            }

            e.preventDefault();
            const isPenuh = form.dataset.durasiPenuh === '1';
            const durasiText = form.dataset.durasiText || '';
            const cohostLabel = "Live Berdua / Co-Host{{ \App\Support\Policy::enabled('host_cohost_bagi_dua') ? ' (Qty dibagi 2)' : '' }}";

            const cohostHtml = `
                <label class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/90 text-left cursor-pointer hover:bg-slate-100/70 transition">
                    <span class="inline-flex items-center gap-2 text-xs font-bold text-slate-700">
                        <span class="w-7 h-7 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-500 shrink-0">
                            <ion-icon name="people-outline" class="text-sm"></ion-icon>
                        </span>
                        <span>${cohostLabel}</span>
                    </span>
                    <input type="checkbox" id="swalCohostCb" class="w-4 h-4 accent-pink-700 rounded">
                </label>
            `;

            if (typeof Swal === 'undefined') {
                form.dataset.confirmed = '1';
                form.submit();
                return;
            }

            Swal.fire({
                width: 340,
                padding: 0,
                showCloseButton: false,
                showConfirmButton: false,
                html: `
                    <div style="border-radius: 22px; overflow: hidden; text-align: left; font-family: 'Inter', sans-serif;">
                        <div style="background: linear-gradient(135deg, {{ $t['primary'] }}, {{ $t['primary_light'] }}); padding: 18px 18px 16px; position: relative; color: #fff;">
                            <button type="button" onclick="Swal.close()" style="position: absolute; top: 12px; right: 12px; width: 28px; height: 28px; border-radius: 10px; background: rgba(255,255,255,0.18); color: #fff; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                                <ion-icon name="close" style="font-size: 16px;"></ion-icon>
                            </button>
                            <div style="display: flex; align-items: center; gap: 12px; padding-right: 28px;">
                                <div style="width: 44px; height: 44px; border-radius: 14px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <ion-icon name="${isPenuh ? 'checkmark-done-circle' : 'medkit'}" style="font-size: 24px; color: #fff;"></ion-icon>
                                </div>
                                <div>
                                    <div style="font-size: 15px; font-weight: 800; line-height: 1.2;">${isPenuh ? 'Selesai Live Nih!' : 'Eh, Pulang Cepat Nih?'}</div>
                                    <div style="font-size: 11px; color: rgba(255,255,255,0.85); margin-top: 3px; display: inline-flex; align-items: center; gap: 4px;">
                                        <ion-icon name="time-outline"></ion-icon>
                                        <span>${durasiText}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div style="padding: 16px 18px 18px; background: #fff;">
                            <div class="text-xs text-slate-600 leading-relaxed mb-3">
                                ${isPenuh
                                    ? 'Durasi live kamu sudah penuh. Pastikan data penjualan &amp; tap layar sudah benar sebelum dikirim.'
                                    : 'Durasi live belum penuh nih. Apakah kamu pulang lebih cepat karena <strong class="text-slate-900">sakit</strong>?'}
                            </div>
                            ${cohostHtml}
                            <div style="display: grid; grid-template-columns: ${isPenuh ? '1fr' : '1fr 1fr'}; gap: 8px; margin-top: 14px;">
                                ${isPenuh ? `
                                    <button type="button" id="swalBtnConfirm" class="h-10 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer transition active:scale-95 flex items-center justify-center gap-1.5">
                                        <ion-icon name="checkmark-done-outline" class="text-sm"></ion-icon>
                                        <span>Ya, Kirim Laporan</span>
                                    </button>
                                ` : `
                                    <button type="button" id="swalBtnSakit" class="h-10 px-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-xs cursor-pointer transition active:scale-95 flex items-center justify-center gap-1.5">
                                        <ion-icon name="medkit-outline" class="text-sm"></ion-icon>
                                        <span>Iya, Sakit</span>
                                    </button>
                                    <button type="button" id="swalBtnLain" class="h-10 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer transition active:scale-95 flex items-center justify-center gap-1.5">
                                        <ion-icon name="send-outline" class="text-sm"></ion-icon>
                                        <span>Alasan Lain</span>
                                    </button>
                                `}
                            </div>
                        </div>
                    </div>
                `,
                didOpen: () => {
                    const popup = Swal.getPopup();
                    if (popup) {
                        popup.style.borderRadius = '22px';
                        popup.style.padding = '0';
                        popup.style.overflow = 'hidden';
                        const htmlContainer = popup.querySelector('.swal2-html-container');
                        if (htmlContainer) {
                            htmlContainer.style.margin = '0';
                            htmlContainer.style.padding = '0';
                        }
                    }

                    const submitWith = (isSakit) => {
                        const sakitInput = form.querySelector('.host-alasan-sakit-input');
                        const cohostInput = form.querySelector('.host-cohost-input');
                        const cb = document.getElementById('swalCohostCb');
                        if (sakitInput) sakitInput.value = isSakit ? '1' : '0';
                        if (cohostInput) cohostInput.value = (cb && cb.checked) ? '1' : '0';
                        Swal.close();
                        form.dataset.confirmed = '1';
                        setHostSubmitLoading(form);
                        form.submit();
                    };

                    document.getElementById('swalBtnConfirm')?.addEventListener('click', () => submitWith(false));
                    document.getElementById('swalBtnSakit')?.addEventListener('click', () => submitWith(true));
                    document.getElementById('swalBtnLain')?.addEventListener('click', () => submitWith(false));
                },
            });
        });
    });

    (function () {
        const card = document.getElementById('checkoutActionCard');
        const hasCheckoutForm = !!document.querySelector('.host-checkout-form');
        if (!card || !hasCheckoutForm) return;

        let baseHeight = window.visualViewport ? window.visualViewport.height : window.innerHeight;
        let wasKbOpen = false;

        function scrollCardUp() {
            const header = document.querySelector('header');
            const headerH = header ? header.getBoundingClientRect().height : 60;
            const y = card.getBoundingClientRect().top + window.scrollY - headerH - 8;
            window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
        }

        function scrollBackTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', () => {
                const curH = window.visualViewport.height;
                if (curH > baseHeight) baseHeight = curH;
                const diff = baseHeight - curH;

                if (diff > 140 && !wasKbOpen) {
                    wasKbOpen = true;
                    scrollCardUp();
                } else if (diff < 100 && wasKbOpen) {
                    wasKbOpen = false;
                    scrollBackTop();
                }
            });
        }

        card.addEventListener('focusin', (e) => {
            if (e.target.matches('input[type="number"], input[type="text"], textarea, select')) {
                setTimeout(scrollCardUp, 120);
            }
        });

        card.addEventListener('focusout', () => {
            setTimeout(() => {
                const active = document.activeElement;
                if (!active || !card.contains(active) || !active.matches('input, textarea, select')) {
                    if (!wasKbOpen) scrollBackTop();
                }
            }, 150);
        });
    })();
</script>
@endpush
