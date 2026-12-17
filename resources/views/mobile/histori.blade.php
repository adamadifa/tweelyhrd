@extends('layouts.mobile.modern')

@section('title', 'Riwayat Presensi')

@section('header_left')
    <a href="{{ route('mobile.presensi') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 text-white active:scale-95 transition">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@php
    $primary = $t['primary'] ?? '#C2185B';
    $isHost = $karyawan?->isHostLive() ?? false;

    $monthCarbon = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
    $prevBulan = $monthCarbon->copy()->subMonth()->format('Y-m');
    $nextBulan = $monthCarbon->copy()->addMonth()->format('Y-m');
    $daysInMonth = $monthCarbon->daysInMonth;
    $startPad = $monthCarbon->dayOfWeek; // 0 = Sun .. 6 = Sat

    // Map tanggal (Y-m-d) -> status dot ('ok' | 'warn')
    $dayDots = [];
    if ($isHost) {
        foreach ($sesiList->groupBy(fn($s) => $s->tanggal->format('Y-m-d')) as $tgl => $rows) {
            $hasWarn = $rows->contains(fn($s) => $s->jam_checkout === null || !$s->report);
            $dayDots[$tgl] = $hasWarn ? 'warn' : 'ok';
        }
        $totalSesi = $sesiList->count();
        $totalUpah = (int) $sesiList->sum('upah_terhitung');
        $belumLapor = $sesiList->filter(fn($s) => !$s->report)->count();
    } else {
        foreach ($historiPresensi as $hp) {
            $tgl = $hp->tanggal->format('Y-m-d');
            $dayDots[$tgl] = ($hp->menit_telat > 0 || $hp->status === 'alpa') ? 'warn' : 'ok';
        }
        $totalHadir = $historiPresensi->whereIn('status', ['hadir', 'setengah_hari'])->count();
        $tepatWaktu = $historiPresensi->whereIn('status', ['hadir', 'setengah_hari'])->where('menit_telat', 0)->count();
        $totalTelat = $historiPresensi->where('menit_telat', '>', 0)->count();
    }
@endphp

@section('content')
<div class="px-3 pt-3 pb-24 space-y-3 min-h-[82vh]"
     x-data="{
        selectedDate: '',
        showLaporan: false,
        laporanAction: '',
        laporanTitle: '',
        laporanSub: '',
        qty: 0,
        tap: 0,
        isCohost: false,
        hasExistingSs: false,
        ssMode: 'idle',
        ssPreviewUrl: '',
        ssName: '',
        ssBase64: '',
        camStream: null,
        camError: '',
        toggleDate(d) {
            this.selectedDate = this.selectedDate === d ? '' : d;
        },
        openLaporan(payload) {
            this.stopCamera();
            this.laporanAction = payload.action;
            this.laporanTitle = payload.title;
            this.laporanSub = payload.sub;
            this.qty = payload.qty;
            this.tap = payload.tap;
            this.isCohost = !!payload.isCohost;
            this.hasExistingSs = !!payload.hasSs;
            this.ssMode = 'idle';
            this.ssPreviewUrl = '';
            this.ssName = '';
            this.ssBase64 = '';
            this.camError = '';
            if (this.$refs.ssFile) this.$refs.ssFile.value = '';
            this.showLaporan = true;
        },
        closeLaporan() {
            this.stopCamera();
            this.showLaporan = false;
        },
        async startCamera() {
            this.camError = '';
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.$refs.ssNativeCam?.click();
                return;
            }
            try {
                this.ssMode = 'camera';
                this.camStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' } },
                    audio: false
                });
                this.$nextTick(() => {
                    if (this.$refs.camVideo) {
                        this.$refs.camVideo.srcObject = this.camStream;
                    }
                });
            } catch (e) {
                this.stopCamera();
                this.ssMode = 'idle';
                this.camError = 'Kamera tidak dapat diakses. Gunakan Upload File atau izinkan kamera.';
            }
        },
        stopCamera() {
            if (this.camStream) {
                this.camStream.getTracks().forEach(t => t.stop());
                this.camStream = null;
            }
        },
        snapPhoto() {
            const video = this.$refs.camVideo;
            if (!video || !video.videoWidth) return;
            const canvas = document.createElement('canvas');
            const maxW = 1280;
            const scale = Math.min(1, maxW / video.videoWidth);
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            this.ssBase64 = dataUrl;
            this.ssPreviewUrl = dataUrl;
            this.ssName = 'Foto Kamera (' + canvas.width + 'x' + canvas.height + ')';
            if (this.$refs.ssFile) this.$refs.ssFile.value = '';
            this.stopCamera();
            this.ssMode = 'preview';
        },
        handleFilePick(e) {
            const file = e.target.files?.[0];
            if (!file) return;
            if (this.$refs.ssFile && e.target !== this.$refs.ssFile) {
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.ssFile.files = dt.files;
            }
            this.ssBase64 = '';
            this.ssName = file.name;
            this.ssPreviewUrl = URL.createObjectURL(file);
            this.stopCamera();
            this.ssMode = 'preview';
        },
        clearSs() {
            this.stopCamera();
            this.ssMode = 'idle';
            this.ssPreviewUrl = '';
            this.ssName = '';
            this.ssBase64 = '';
            this.camError = '';
            if (this.$refs.ssFile) this.$refs.ssFile.value = '';
            if (this.$refs.ssNativeCam) this.$refs.ssNativeCam.value = '';
        }
     }">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-2 rounded-xl text-xs font-semibold flex items-center gap-2">
            <ion-icon name="checkmark-circle-outline" class="text-base shrink-0"></ion-icon>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold flex items-center gap-2">
            <ion-icon name="alert-circle-outline" class="text-base shrink-0"></ion-icon>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Compact Gradient Summary Card -->
    <div class="rounded-2xl p-4 text-white shadow-md"
         style="background: linear-gradient(135deg, {{ $primary }} 0%, #9D174D 100%);">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-wider text-white/75 mb-0.5">{{ $isHost ? 'Host Live' : 'Presensi Bulanan' }}</p>
                <h5 class="text-sm font-extrabold text-white tracking-tight mb-0">{{ $monthCarbon->translatedFormat('F Y') }}</h5>
            </div>
            <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                <ion-icon name="{{ $isHost ? 'radio-outline' : 'calendar-outline' }}" class="text-lg text-white"></ion-icon>
            </div>
        </div>

        <div class="rounded-xl bg-white/15 border border-white/15 grid grid-cols-3 divide-x divide-white/20 text-center py-2">
            @if($isHost)
                <div class="px-1">
                    <span class="block text-base font-black text-white leading-tight">{{ $totalSesi }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Total Sesi</span>
                </div>
                <div class="px-1">
                    <span class="block text-sm font-black text-white leading-tight mt-0.5">Rp {{ number_format($totalUpah, 0, ',', '.') }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Total Upah</span>
                </div>
                <div class="px-1">
                    <span class="block text-base font-black text-white leading-tight">{{ $belumLapor }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Belum Lapor</span>
                </div>
            @else
                <div class="px-1">
                    <span class="block text-base font-black text-white leading-tight">{{ $totalHadir }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Hadir</span>
                </div>
                <div class="px-1">
                    <span class="block text-base font-black text-white leading-tight">{{ $tepatWaktu }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Tepat</span>
                </div>
                <div class="px-1">
                    <span class="block text-base font-black text-white leading-tight">{{ $totalTelat }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Telat</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Interactive Calendar Filter Card -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-2xs p-3.5 space-y-2.5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-1.5">
                <a href="{{ route('mobile.histori', ['bulan' => $prevBulan]) }}"
                   class="w-7 h-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center transition">
                    <ion-icon name="chevron-back-outline" class="text-sm"></ion-icon>
                </a>
                <span class="text-xs font-extrabold text-slate-800 px-1.5">{{ $monthCarbon->translatedFormat('F Y') }}</span>
                <a href="{{ route('mobile.histori', ['bulan' => $nextBulan]) }}"
                   class="w-7 h-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center transition">
                    <ion-icon name="chevron-forward-outline" class="text-sm"></ion-icon>
                </a>
            </div>
            <button type="button" x-show="selectedDate !== ''" x-cloak @click="selectedDate = ''"
                    class="px-2.5 py-1 rounded-lg text-[10.5px] font-bold bg-slate-100 text-slate-700 cursor-pointer">
                Semua Tanggal
            </button>
            <div x-show="selectedDate === ''" class="flex items-center gap-2 text-[10px] text-slate-400">
                <span class="inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Lengkap</span>
                <span class="inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Perlu Aksi</span>
            </div>
        </div>

        <!-- Weekday Headers -->
        <div class="grid grid-cols-7 text-center text-[10px] font-bold uppercase tracking-wider text-slate-400 pt-1">
            <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
        </div>

        <!-- Calendar Days Grid -->
        <div class="grid grid-cols-7 gap-1 text-center">
            @for($pad = 0; $pad < $startPad; $pad++)
                <div class="h-9"></div>
            @endfor

            @for($day = 1; $day <= $daysInMonth; $day++)
                @php
                    $dateStr = $monthCarbon->copy()->day($day)->format('Y-m-d');
                    $dot = $dayDots[$dateStr] ?? null;
                    $isToday = $dateStr === now()->toDateString();
                @endphp
                <button type="button" @click="toggleDate('{{ $dateStr }}')"
                        :style="selectedDate === '{{ $dateStr }}' ? 'background-color: {{ $primary }}; color: #fff;' : ''"
                        :class="selectedDate === '{{ $dateStr }}' ? 'shadow-xs font-extrabold' : '{{ $isToday ? 'bg-slate-100 font-extrabold text-slate-900' : ($dot ? 'font-bold text-slate-800 hover:bg-slate-50' : 'text-slate-400 font-medium') }}'"
                        class="h-9 rounded-lg flex flex-col items-center justify-center relative transition cursor-pointer">
                    <span class="text-[11.5px] leading-none">{{ $day }}</span>
                    @if($dot)
                        <span class="w-1.5 h-1.5 rounded-full mt-1"
                              :class="selectedDate === '{{ $dateStr }}' ? 'bg-white' : '{{ $dot === 'warn' ? 'bg-amber-500' : 'bg-emerald-500' }}'"></span>
                    @else
                        <span class="w-1.5 h-1.5 mt-1 opacity-0">.</span>
                    @endif
                </button>
            @endfor
        </div>
    </div>

    <!-- Section Label -->
    <div class="flex items-center justify-between px-0.5 pt-1">
        <span class="text-xs font-bold text-slate-800" x-text="selectedDate ? 'Tanggal ' + selectedDate.split('-').reverse().join('/') : 'Semua Riwayat'"></span>
        <span class="text-[10.5px] font-medium text-slate-400">{{ $isHost ? $sesiList->count() . ' sesi' : $historiPresensi->count() . ' hari' }}</span>
    </div>

    @if($isHost)
        @forelse($sesiList as $sl)
            @php
                $isLive = $sl->jam_checkout === null;
                $rep = $sl->report;
                $dateKey = $sl->tanggal->format('Y-m-d');
                $detailPayload = [
                    'tanggal' => $sl->tanggal->translatedFormat('l, d F Y'),
                    'title' => 'Shift ' . ($sl->shift->shift_ke ?? '-') . ' · ' . strtoupper($sl->platform),
                    'jam' => ($sl->jam_checkin?->format('H:i') ?? '--:--') . ' – ' . ($sl->jam_checkout?->format('H:i') ?? 'Live') . ' WIB',
                    'durasi' => ($isLive ? 'Berjalan' : $sl->durasi_menit_aktual . ' mnt') . ($sl->menit_telat > 0 ? ' · Telat ' . $sl->menit_telat . 'm' : ' · Tepat'),
                    'upah' => $isLive ? 'Menunggu Pulang' : 'Rp ' . number_format($sl->upah_terhitung, 0, ',', '.'),
                    'statusLabel' => $isLive ? 'Sedang Live' : str_replace('_', ' ', ucfirst($sl->status_selesai)),
                    'statusClass' => $isLive ? 'bg-emerald-100 text-emerald-700' : ($sl->status_selesai === 'penuh' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-700'),
                    'fotoIn' => $sl->foto_checkin ? asset('storage/' . $sl->foto_checkin) : null,
                    'fotoOut' => $sl->foto_checkout ? asset('storage/' . $sl->foto_checkout) : null,
                    'hasReport' => (bool) $rep,
                    'repStatus' => $rep ? ucfirst($rep->status) : null,
                    'repStatusClass' => $rep?->status === 'disetujui' ? 'bg-emerald-100 text-emerald-700' : ($rep?->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'),
                    'qty' => $rep ? number_format($rep->qty_terjual, 0) : '0',
                    'qtyEfektif' => $rep ? number_format($rep->qty_efektif, 1) : '0',
                    'tap' => $rep ? number_format($rep->tap_layar) : '0',
                    'isCohost' => (bool) $rep?->is_cohost,
                    'screenshot' => $rep?->screenshot ? asset('storage/' . $rep->screenshot) : null,
                ];
                $laporanPayload = [
                    'action' => route('mobile.presensi.live.laporan', $sl),
                    'title' => 'Shift ' . ($sl->shift->shift_ke ?? '-') . ' · ' . strtoupper($sl->platform),
                    'sub' => $sl->tanggal->translatedFormat('d M Y') . ' · ' . ($sl->jam_checkin?->format('H:i') ?? '--:--') . '–' . ($sl->jam_checkout?->format('H:i') ?? 'Live') . ' WIB',
                    'qty' => (int) ($rep->qty_terjual ?? 0),
                    'tap' => (int) ($rep->tap_layar ?? 0),
                    'isCohost' => (bool) ($rep->is_cohost ?? false),
                    'hasSs' => (bool) ($rep?->screenshot),
                ];
            @endphp
            <div x-show="selectedDate === '' || selectedDate === '{{ $dateKey }}'"
                 class="bg-white rounded-xl border border-slate-200/75 shadow-2xs overflow-hidden">
                <button type="button"
                        onclick='openHostSesiDetail(@json($detailPayload))'
                        class="w-full text-left hover:bg-slate-50/70 active:scale-[0.995] transition p-3.5 flex justify-between items-center gap-2.5 text-xs cursor-pointer">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($sl->foto_checkin)
                            <img src="{{ asset('storage/' . $sl->foto_checkin) }}" class="w-11 h-11 rounded-lg object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 shrink-0"><ion-icon name="radio-outline" class="text-lg"></ion-icon></div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-slate-900">{{ $sl->tanggal->format('d M Y') }} · Shift {{ $sl->shift->shift_ke ?? '-' }}</span>
                                <span class="px-1.5 py-0.2 rounded text-[9.5px] font-bold uppercase {{ $sl->platform === 'shopee' ? 'bg-orange-50 text-orange-700' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $sl->platform }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5 truncate tabular-nums">
                                {{ $sl->jam_checkin?->format('H:i') ?? '--:--' }}–{{ $sl->jam_checkout?->format('H:i') ?? 'Live' }}
                                · {{ $isLive ? 'Sedang Live' : $sl->durasi_menit_aktual . ' mnt' }}
                                @if($rep) · {{ number_format($rep->qty_terjual) }} qty @endif
                            </div>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="font-extrabold text-emerald-700 tabular-nums">{{ $isLive ? 'Live' : 'Rp ' . number_format($sl->upah_terhitung, 0, ',', '.') }}</div>
                        <span class="text-[10px] text-slate-400 inline-flex items-center gap-0.5 mt-0.5">Detail <ion-icon name="chevron-forward-outline" class="text-[10px]"></ion-icon></span>
                    </div>
                </button>

                <!-- Action Bar: Lapor Penjualan -->
                <div class="px-3.5 py-2 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between gap-2">
                    @if(!$rep)
                        <span class="text-[10.5px] font-semibold text-amber-700 flex items-center gap-1">
                            <ion-icon name="alert-circle-outline" class="text-xs"></ion-icon>
                            <span>Belum lapor penjualan</span>
                        </span>
                        <button type="button"
                                @click='openLaporan(@json($laporanPayload))'
                                class="h-7 px-3 rounded-lg text-white text-[11px] font-bold inline-flex items-center gap-1 active:scale-95 transition cursor-pointer"
                                style="background-color: {{ $primary }};">
                            <ion-icon name="bar-chart-outline" class="text-xs"></ion-icon>
                            <span>Lapor Penjualan</span>
                        </button>
                    @elseif($rep->status === 'disetujui')
                        <span class="text-[10.5px] font-semibold text-emerald-700 flex items-center gap-1">
                            <ion-icon name="checkmark-circle-outline" class="text-xs"></ion-icon>
                            <span>{{ number_format($rep->qty_terjual) }} qty · {{ number_format($rep->tap_layar) }} tap</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">Disetujui</span>
                    @else
                        <span class="text-[10.5px] font-medium {{ $rep->status === 'ditolak' ? 'text-rose-600' : 'text-slate-600' }}">
                            {{ ucfirst($rep->status) }} · {{ number_format($rep->qty_terjual) }} qty · {{ number_format($rep->tap_layar) }} tap
                        </span>
                        <button type="button"
                                @click='openLaporan(@json($laporanPayload))'
                                class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-[11px] font-bold inline-flex items-center gap-1 active:scale-95 transition cursor-pointer">
                            <ion-icon name="create-outline" class="text-xs"></ion-icon>
                            <span>Edit Laporan</span>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl p-8 text-center text-slate-400 text-xs border border-slate-200/75 shadow-2xs space-y-1.5">
                <div class="w-11 h-11 rounded-xl mx-auto flex items-center justify-center bg-slate-100 text-slate-400">
                    <ion-icon name="radio-outline" class="text-2xl"></ion-icon>
                </div>
                <h6 class="text-xs font-bold text-slate-800 mb-0">Belum ada sesi live</h6>
                <p class="text-[11px] text-slate-400 mb-0">Belum ada sesi tercatat pada {{ $monthCarbon->translatedFormat('F Y') }}.</p>
            </div>
        @endforelse
    @else
        @forelse($historiPresensi as $hp)
            @php $dateKey = $hp->tanggal->format('Y-m-d'); @endphp
            <div x-show="selectedDate === '' || selectedDate === '{{ $dateKey }}'"
                 class="bg-white rounded-xl p-3.5 border border-slate-200/75 shadow-2xs flex justify-between items-center text-xs">
                <div class="flex items-center gap-3">
                    @if($hp->foto_masuk)
                        <img src="{{ asset('storage/' . $hp->foto_masuk) }}" class="w-11 h-11 rounded-lg object-cover border border-slate-200">
                    @else
                        <div class="w-11 h-11 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400"><ion-icon name="person-outline" class="text-lg"></ion-icon></div>
                    @endif
                    <div>
                        <div class="font-bold text-slate-900">{{ $hp->tanggal->translatedFormat('d M Y') }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            Masuk {{ substr($hp->jam_masuk ?? '--:--', 0, 5) }} · Pulang {{ substr($hp->jam_pulang ?? '--:--', 0, 5) }}
                        </div>
                    </div>
                </div>
                <div class="text-right">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 font-bold text-[10.5px]">{{ ucfirst($hp->status) }}</span>
                    @if($hp->menit_telat > 0)
                        <div class="text-rose-600 font-semibold text-[10.5px] mt-1 tabular-nums">Telat {{ $hp->menit_telat }} mnt</div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl p-8 text-center text-slate-400 text-xs border border-slate-200/75 shadow-2xs space-y-1.5">
                <div class="w-11 h-11 rounded-xl mx-auto flex items-center justify-center bg-slate-100 text-slate-400">
                    <ion-icon name="calendar-outline" class="text-2xl"></ion-icon>
                </div>
                <h6 class="text-xs font-bold text-slate-800 mb-0">Belum ada histori presensi</h6>
                <p class="text-[11px] text-slate-400 mb-0">Belum ada catatan pada {{ $monthCarbon->translatedFormat('F Y') }}.</p>
            </div>
        @endforelse
    @endif

    <!-- Bottom Sheet: Form Lapor Penjualan -->
    <div x-show="showLaporan" x-cloak class="fixed inset-0 z-[1050] flex items-end justify-center">
        <div x-show="showLaporan"
             x-transition.opacity.duration.200ms
             @click="closeLaporan()"
             class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>

        <div x-show="showLaporan"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="translate-y-full"
             x-transition:enter-end="translate-y-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="translate-y-0"
             x-transition:leave-end="translate-y-full"
             class="relative z-10 w-full max-w-md bg-white rounded-t-2xl p-4 pb-8 shadow-2xl max-h-[85vh] overflow-y-auto">

            <div class="w-9 h-1 rounded-full bg-slate-200 mx-auto mb-3"></div>

            <div class="flex items-center justify-between mb-3">
                <div>
                    <h6 class="text-sm font-extrabold text-slate-900 mb-0" x-text="'Laporan Penjualan · ' + laporanTitle"></h6>
                    <p class="text-[11px] text-slate-400 mb-0" x-text="laporanSub"></p>
                </div>
                <button type="button" @click="closeLaporan()" class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center cursor-pointer">
                    <ion-icon name="close-outline" class="text-lg"></ion-icon>
                </button>
            </div>

            <form :action="laporanAction" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Qty Terjual <span class="text-rose-500">*</span></label>
                        <input type="number" inputmode="numeric" name="qty_terjual" x-model="qty" min="0" required
                               class="w-full h-10 px-3 text-xs font-bold text-slate-900 rounded-lg border border-slate-200 bg-white tabular-nums focus:outline-none focus:border-slate-400">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tap Layar <span class="text-rose-500">*</span></label>
                        <input type="number" inputmode="numeric" name="tap_layar" x-model="tap" min="0" required
                               class="w-full h-10 px-3 text-xs font-bold text-slate-900 rounded-lg border border-slate-200 bg-white tabular-nums focus:outline-none focus:border-slate-400">
                    </div>
                </div>

                <label class="flex items-center justify-between rounded-lg border border-slate-200/80 bg-slate-50/70 px-3 py-2.5 cursor-pointer">
                    <div>
                        <div class="text-xs font-semibold text-slate-800">Mode Co-Host</div>
                        <div class="text-[10px] text-slate-400">Aktifkan jika live berdua dengan co-host</div>
                    </div>
                    <input type="checkbox" name="is_cohost" value="1" x-model="isCohost" class="w-4 h-4 rounded border-slate-300">
                </label>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1.5">
                        Bukti / Screenshot Live <span class="text-[10px] font-normal text-slate-400">(Foto atau Upload)</span>
                    </label>

                    <input type="hidden" name="screenshot_base64" :value="ssBase64">
                    <input type="file" name="screenshot" accept="image/*" x-ref="ssFile" @change="handleFilePick($event)" class="hidden">
                    <input type="file" accept="image/*" capture="environment" x-ref="ssNativeCam" @change="handleFilePick($event)" class="hidden">

                    <!-- Mode Picker -->
                    <div x-show="ssMode === 'idle'" class="grid grid-cols-2 gap-2">
                        <button type="button" @click="startCamera()"
                                class="h-10 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                            <ion-icon name="camera-outline" class="text-base" style="color: {{ $primary }};"></ion-icon>
                            <span>Foto Kamera</span>
                        </button>
                        <button type="button" @click="$refs.ssFile.click()"
                                class="h-10 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                            <ion-icon name="image-outline" class="text-base" style="color: {{ $primary }};"></ion-icon>
                            <span>Upload Galeri</span>
                        </button>
                    </div>

                    <!-- Live Camera Preview -->
                    <div x-show="ssMode === 'camera'" x-cloak class="rounded-xl overflow-hidden border border-slate-200 bg-slate-900 space-y-2 p-2">
                        <video x-ref="camVideo" autoplay playsinline muted class="w-full h-48 object-cover rounded-lg bg-black"></video>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="clearSs()"
                                    class="h-9 rounded-lg bg-white/15 text-white text-xs font-semibold cursor-pointer">
                                Batal
                            </button>
                            <button type="button" @click="snapPhoto()"
                                    class="h-9 rounded-lg text-white text-xs font-bold flex items-center justify-center gap-1.5 cursor-pointer"
                                    style="background-color: {{ $primary }};">
                                <ion-icon name="camera" class="text-sm"></ion-icon>
                                <span>Ambil Foto</span>
                            </button>
                        </div>
                    </div>

                    <!-- Image Preview -->
                    <div x-show="ssMode === 'preview'" x-cloak
                         class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img :src="ssPreviewUrl" class="w-12 h-12 rounded-lg object-cover border border-slate-200 bg-white shrink-0">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate" x-text="ssName"></div>
                                <div class="text-[10px] text-emerald-600 font-semibold">Siap dikirim</div>
                            </div>
                        </div>
                        <button type="button" @click="clearSs()"
                                class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-rose-600 flex items-center justify-center shrink-0 cursor-pointer">
                            <ion-icon name="trash-outline" class="text-sm"></ion-icon>
                        </button>
                    </div>

                    <p x-show="camError" x-text="camError" class="text-[10.5px] font-medium text-rose-600 mt-1 mb-0"></p>
                    <p x-show="hasExistingSs && ssMode === 'idle'" class="text-[10px] text-emerald-600 font-medium mt-1 mb-0">Sudah ada screenshot tersimpan (foto/upload baru untuk mengganti).</p>
                </div>

                <button type="submit"
                        class="w-full h-11 rounded-lg text-white text-xs font-bold active:scale-[0.99] transition cursor-pointer"
                        style="background-color: {{ $primary }};">
                    Simpan Laporan Penjualan
                </button>
            </form>
        </div>
    </div>
</div>
@include('layouts.mobile.host-sesi-detail-modal')
@endsection
