<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="{{ $t['primary'] }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Dashboard Karyawan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: {{ $t['bg_body'] ?? '#fdf2f8' }};
            -webkit-tap-highlight-color: transparent;
        }
        .hero-bg {
            background-color: {{ $t['primary'] ?? '#C2185B' }};
            border-bottom-left-radius: 40px;
            border-bottom-right-radius: 40px;
            position: relative;
            padding-bottom: 80px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .glass-icon {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-radius: 12px;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .glass-icon:active { transform: scale(0.92); background: rgba(255, 255, 255, 0.2); }
        #jam { text-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); }
        .fade-in { animation: fadeIn 0.4s ease-out forwards; opacity: 0; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .avatar-wrapper {
            position: relative;
            width: 84px;
            height: 84px;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .avatar-wrapper:active { transform: scale(0.9); }
        .avatar-inner {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 3px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            overflow: hidden;
            position: relative;
            z-index: 2;
        }
        .avatar-pulse {
            position: absolute;
            top: -4px; left: -4px; right: -4px; bottom: -4px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.15);
            z-index: 1;
            animation: avatar-pulse 3s infinite;
        }
        @keyframes avatar-pulse {
            0% { transform: scale(1); opacity: 0.2; }
            50% { transform: scale(1.1); opacity: 0.1; }
            100% { transform: scale(1); opacity: 0.2; }
        }
    </style>
</head>
<body>
    <div class="max-w-lg mx-auto min-h-screen pb-24">
        {{-- ===== HERO SECTION (IDENTIK PRESENSIGPSV2) ===== --}}
        <div class="hero-bg px-5 pt-6 pb-14 text-white overflow-hidden relative">
            {{-- Top Icons --}}
            <div class="flex justify-between items-center mb-3 relative z-10">
                <a href="{{ route('mobile.slip') }}" class="glass-icon relative text-white">
                    <ion-icon name="notifications-outline" style="font-size:24px;"></ion-icon>
                    @if($poinBulanIni > 0)
                        <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] bg-red-500 rounded-full text-[9px] font-bold flex items-center justify-center px-1 shadow-sm">{{ $poinBulanIni }}</span>
                    @endif
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <a href="#" onclick="event.preventDefault(); this.closest('form').submit();" class="glass-icon text-white">
                        <ion-icon name="exit-outline" style="font-size:24px;"></ion-icon>
                    </a>
                </form>
            </div>

            {{-- User Row --}}
            <div class="flex justify-between items-start mb-0 relative z-10">
                <div class="fade-in" style="animation-delay:.05s">
                    <h3 style="font-size:20px; font-weight:800; line-height:1.15;">{{ $karyawan->nama_lengkap ?? auth()->user()->name }}</h3>
                    <span style="font-size:13px; font-weight:400; opacity:.85; display:block; margin-top:3px;">
                        {{ $karyawan->jabatan->nama_jabatan ?? 'Karyawan' }} ({{ $karyawan->divisi->nama_divisi ?? '-' }})
                    </span>
                </div>
                <a href="{{ route('mobile.profil') }}" class="fade-in group" style="animation-delay:.1s">
                    <div class="avatar-wrapper">
                        <div class="avatar-pulse"></div>
                        <div class="avatar-inner">
                            @if(!empty($karyawan?->foto))
                                <img src="{{ asset('storage/' . $karyawan->foto) }}" style="width:100%; height:100%; object-fit:cover;">
                            @else
                                <img src="{{ asset('assets/template/img/sample/avatar/avatar1.jpg') }}" style="width:100%; height:100%; object-fit:cover;">
                            @endif
                        </div>
                    </div>
                </a>
            </div>

            {{-- Clock --}}
            <div class="text-center mt-0 mb-4 fade-in relative z-10" style="animation-delay:.15s">
                <h2 id="jam" style="font-size:44px; font-weight:900; letter-spacing:-2px; line-height:1; margin-bottom:6px;">{{ now()->format('H:i:s') }}</h2>
                <span style="font-size:14px; font-weight:400; opacity:.85;">Hari ini : {{ now()->translatedFormat('l, d F Y') }}</span>
            </div>
        </div>

        {{-- ===== FLOATING STATUS CARD ===== --}}
        <div style="margin-top:-60px; padding:0 20px; position:relative; z-index:10;">
            <div class="rounded-[15px] p-4 shadow-md" style="background-color:#e3f2fd; border:1px solid #b8daff;">
                <div class="flex items-center gap-3">
                    <div class="shrink-0 w-[36px] h-[36px] rounded-full flex items-center justify-center" style="background:rgba(12,84,96,.12);">
                        <ion-icon name="megaphone-outline" style="font-size:20px; color:#0c5460;"></ion-icon>
                    </div>
                    <div class="min-w-0">
                        <h4 style="font-size:13px; font-weight:700; color:#0c5460;">{{ $general_setting->nama_perusahaan ?? 'CV Tweely Jaya Group' }}</h4>
                        <p style="font-size:11.5px; color:#0c5460;">
                            @if($karyawan?->isHostLive())
                                @if($sesiTerbaruHariIni && !$sesiTerbaruHariIni->jam_checkout)
                                    Sedang Live · Shift {{ $sesiTerbaruHariIni->shift->shift_ke ?? '-' }} ({{ strtoupper($sesiTerbaruHariIni->platform) }})
                                @elseif($sesiTerbaruHariIni)
                                    Sesi hari ini · Shift {{ $sesiTerbaruHariIni->shift->shift_ke ?? '-' }} ({{ strtoupper($sesiTerbaruHariIni->platform) }})
                                @else
                                    Mode Host Live · {{ $jadwalHariIni->count() }} jadwal hari ini
                                @endif
                            @else
                                Jam Baku Masuk: {{ $karyawan?->isContentCreator() ? '09:00' : '08:00' }} WIB
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== JAM MASUK & PULANG CARD (IDENTIK PRESENSIGPSV2) ===== --}}
        @php
            $fotoMasukDash = $karyawan?->isHostLive() ? $sesiTerbaruHariIni?->foto_checkin : $presensiHariIni?->foto_masuk;
            $fotoPulangDash = $karyawan?->isHostLive() ? $sesiTerbaruHariIni?->foto_checkout : $presensiHariIni?->foto_pulang;
            $jamMasukDash = $karyawan?->isHostLive()
                ? ($sesiTerbaruHariIni?->jam_checkin?->format('H:i') ?? '-- : --')
                : ($presensiHariIni?->jam_masuk ? substr($presensiHariIni->jam_masuk, 0, 5) : '-- : --');
            $jamPulangDash = $karyawan?->isHostLive()
                ? ($sesiTerbaruHariIni?->jam_checkout?->format('H:i') ?? '-- : --')
                : ($presensiHariIni?->jam_pulang ? substr($presensiHariIni->jam_pulang, 0, 5) : '-- : --');
        @endphp
        <div class="px-5 mt-3 fade-in" style="animation-delay:.2s">
            <div class="bg-white rounded-[15px] py-6 px-5 shadow-sm border border-gray-100 flex items-center">
                <div class="flex-1 flex items-center gap-3">
                    <div class="flex items-center justify-center w-[40px] h-[40px] rounded-full overflow-hidden bg-gray-50 border border-gray-100">
                        @if(!empty($fotoMasukDash))
                            <img src="{{ asset('storage/' . $fotoMasukDash) }}" style="width:100%; height:100%; object-fit:cover;">
                        @else
                            <ion-icon name="camera-outline" style="font-size:26px; color: {{ $t['primary'] }};"></ion-icon>
                        @endif
                    </div>
                    <div>
                        <span class="block text-[14px] font-bold text-gray-800" style="letter-spacing:-0.2px; line-height: 1.2;">Jam Masuk</span>
                        <span class="block text-[16px] font-bold {{ $jamMasukDash !== '-- : --' ? 'text-gray-800' : 'text-gray-400' }} mt-1 tabular-nums" style="letter-spacing: 1px;">
                            {{ $jamMasukDash }}
                        </span>
                    </div>
                </div>

                <div class="w-[1.5px] h-[35px] bg-gray-100 mx-2"></div>

                <div class="flex-1 flex items-center gap-3 pl-4">
                    <div class="flex items-center justify-center w-[40px] h-[40px] rounded-full overflow-hidden bg-gray-50 border border-gray-100">
                        @if(!empty($fotoPulangDash))
                            <img src="{{ asset('storage/' . $fotoPulangDash) }}" style="width:100%; height:100%; object-fit:cover;">
                        @else
                            <ion-icon name="camera-outline" style="font-size:26px; color: {{ $t['primary'] }};"></ion-icon>
                        @endif
                    </div>
                    <div>
                        <span class="block text-[14px] font-bold text-gray-800" style="letter-spacing:-0.2px; line-height: 1.2;">Jam Pulang</span>
                        <span class="block text-[16px] font-bold {{ $jamPulangDash !== '-- : --' ? 'text-gray-800' : 'text-gray-400' }} mt-1 tabular-nums" style="letter-spacing: 1px;">
                            {{ $jamPulangDash }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== REKAP PRESENSI BULAN INI (IDENTIK PRESENSIGPSV2) ===== --}}
        <div class="px-5 mt-3 fade-in" style="animation-delay:.25s">
            <div class="bg-white rounded-[15px] py-3 shadow-sm border border-gray-100 text-center">
                <h4 style="font-size:15px; font-weight:700; color:#444; margin-bottom:2px; letter-spacing:-0.2px;">Rekap Bulan {{ now()->translatedFormat('F Y') }}</h4>
                <span style="font-size:12px; font-weight:400; color:#999; display:block; margin-bottom:8px;">Update Terakhir: {{ now()->format('H:i') }} WIB</span>

                <div class="flex items-center">
                    <div class="flex-1">
                        <span class="block text-[26px] font-bold" style="color: {{ $t['primary'] }}; line-height: 1.1;">{{ $karyawan?->isHostLive() ? $sesiBulanIni : $hadirBulanIni }}</span>
                        <span class="block text-[12px] font-normal text-gray-400 mt-1">{{ $karyawan?->isHostLive() ? 'Sesi' : 'Hadir' }}</span>
                    </div>
                    <div class="w-[1px] h-[40px] bg-gray-100"></div>
                    <div class="flex-1">
                        <span class="block text-[26px] font-bold" style="color: #f59e0b; line-height: 1.1;">{{ $izinBulanIni }}</span>
                        <span class="block text-[12px] font-normal text-gray-400 mt-1">Izin</span>
                    </div>
                    <div class="w-[1px] h-[40px] bg-gray-100"></div>
                    <div class="flex-1">
                        <span class="block text-[26px] font-bold" style="color: #3b82f6; line-height: 1.1;">{{ $telatBulanIni }}</span>
                        <span class="block text-[12px] font-normal text-gray-400 mt-1">Telat</span>
                    </div>
                    <div class="w-[1px] h-[40px] bg-gray-100"></div>
                    <div class="flex-1">
                        <span class="block text-[26px] font-bold" style="color: #ef4444; line-height: 1.1;">{{ $alpaBulanIni }}</span>
                        <span class="block text-[12px] font-normal text-gray-400 mt-1">Alpa</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== MENU GRID 3x2 (DEDICATED MENUS) ===== --}}
        <div class="px-4 mt-4 fade-in" style="animation-delay:.3s">
            <div class="grid grid-cols-3 gap-2.5">
                <a href="{{ route('mobile.presensi') }}" class="bg-white rounded-[15px] py-3 px-1 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center active:scale-95 transition">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-1.5" style="background: {{ $t['primary'] }}15; color: {{ $t['primary'] }};">
                        <ion-icon name="finger-print-outline" style="font-size:22px;"></ion-icon>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-700 leading-tight">Presensi</span>
                </a>
                <a href="{{ route('mobile.izin') }}" class="bg-white rounded-[15px] py-3 px-1 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center active:scale-95 transition">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-1.5" style="background: #fff3e0; color: #f57c00;">
                        <ion-icon name="calendar-outline" style="font-size:22px;"></ion-icon>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-700 leading-tight">Ajuan Izin</span>
                </a>
                <a href="{{ route('mobile.slip') }}" class="bg-white rounded-[15px] py-3 px-1 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center active:scale-95 transition">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-1.5" style="background: #e8f5e9; color: #2e7d32;">
                        <ion-icon name="document-text-outline" style="font-size:22px;"></ion-icon>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-700 leading-tight">Slip Gaji</span>
                </a>
                <a href="{{ route('mobile.poin') }}" class="bg-white rounded-[15px] py-3 px-1 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center active:scale-95 transition">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-1.5" style="background: #ffebee; color: #d32f2f;">
                        <ion-icon name="alert-circle-outline" style="font-size:22px;"></ion-icon>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-700 leading-tight">Poin Negatif</span>
                </a>
                <a href="{{ route('mobile.pinjaman') }}" class="bg-white rounded-[15px] py-3 px-1 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center active:scale-95 transition">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-1.5" style="background: #f3e5f5; color: #7b1fa2;">
                        <ion-icon name="wallet-outline" style="font-size:22px;"></ion-icon>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-700 leading-tight">Pinjaman</span>
                </a>
                @if($karyawan?->isContentCreator())
                    <a href="{{ route('mobile.konten') }}" class="bg-white rounded-[15px] py-3 px-1 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center active:scale-95 transition">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-1.5" style="background: #fce4ec; color: #c2185b;">
                            <ion-icon name="videocam-outline" style="font-size:22px;"></ion-icon>
                        </div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Laporan Video</span>
                    </a>
                @endif
                <a href="{{ route('mobile.profil') }}" class="bg-white rounded-[15px] py-3 px-1 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center active:scale-95 transition">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-1.5" style="background: #e3f2fd; color: #1976d2;">
                        <ion-icon name="person-outline" style="font-size:22px;"></ion-icon>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-700 leading-tight">Profil</span>
                </a>
            </div>
        </div>

        {{-- ===== HISTORI ABSENSI 30 HARI TERAKHIR (CARD FULL WIDTH) ===== --}}
        <div class="px-4 mt-4 fade-in" style="animation-delay:.35s">
            @if($karyawan?->isHostLive())
                @php
                    $belumLaporCnt = $histori30Hari->filter(fn($h) => $h->jam_checkout !== null && !$h->report)->count();
                @endphp
                @if($belumLaporCnt > 0)
                    <a href="{{ route('mobile.histori') }}"
                       class="mb-3 rounded-[14px] px-3.5 py-2.5 bg-amber-50 border border-amber-200 flex items-center justify-between gap-2.5 active:scale-[0.99] transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center shrink-0">
                                <ion-icon name="bar-chart-outline" class="text-base"></ion-icon>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-amber-950">{{ $belumLaporCnt }} Sesi Belum Lapor Penjualan</div>
                                <div class="text-[10.5px] text-amber-700 truncate">Ketuk untuk isi Qty Terjual &amp; Tap Layar</div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-500 text-white text-[10.5px] font-bold shrink-0">Lapor</span>
                    </a>
                @endif
            @endif

            <div class="flex items-center justify-between px-1 mb-2">
                <span class="text-xs font-extrabold text-gray-800">Histori 30 Hari Terakhir</span>
                <a href="{{ route('mobile.histori') }}" class="text-[11px] font-bold" style="color: {{ $t['primary'] }};">Lihat Semua &rarr;</a>
            </div>

            <div class="space-y-2">
                @if($karyawan?->isHostLive())
                    @forelse($histori30Hari as $h)
                        @php
                            $isLive = $h->jam_checkout === null;
                            $rep = $h->report;
                            $detailPayload = [
                                'tanggal' => $h->tanggal->translatedFormat('l, d F Y'),
                                'title' => 'Shift ' . ($h->shift->shift_ke ?? '-') . ' · ' . strtoupper($h->platform),
                                'jam' => ($h->jam_checkin?->format('H:i') ?? '--:--') . ' – ' . ($h->jam_checkout?->format('H:i') ?? 'Live') . ' WIB',
                                'durasi' => ($isLive ? 'Berjalan' : $h->durasi_menit_aktual . ' mnt') . ($h->menit_telat > 0 ? ' · Telat ' . $h->menit_telat . 'm' : ' · Tepat'),
                                'upah' => $isLive ? 'Menunggu Pulang' : 'Rp ' . number_format($h->upah_terhitung, 0, ',', '.'),
                                'statusLabel' => $isLive ? 'Sedang Live' : str_replace('_', ' ', ucfirst($h->status_selesai)),
                                'statusClass' => $isLive ? 'bg-emerald-100 text-emerald-700' : ($h->status_selesai === 'penuh' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-700'),
                                'fotoIn' => $h->foto_checkin ? asset('storage/' . $h->foto_checkin) : null,
                                'fotoOut' => $h->foto_checkout ? asset('storage/' . $h->foto_checkout) : null,
                                'hasReport' => (bool) $rep,
                                'repStatus' => $rep ? ucfirst($rep->status) : null,
                                'repStatusClass' => $rep?->status === 'disetujui' ? 'bg-emerald-100 text-emerald-700' : ($rep?->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'),
                                'qty' => $rep ? number_format($rep->qty_terjual, 0) : '0',
                                'qtyEfektif' => $rep ? number_format($rep->qty_efektif, 1) : '0',
                                'tap' => $rep ? number_format($rep->tap_layar) : '0',
                                'isCohost' => (bool) $rep?->is_cohost,
                                'screenshot' => $rep?->screenshot ? asset('storage/' . $rep->screenshot) : null,
                            ];
                        @endphp
                        <button type="button"
                                onclick='openHostSesiDetail(@json($detailPayload))'
                                class="w-full text-left bg-white hover:bg-slate-50 active:scale-[0.99] transition rounded-[14px] px-3.5 py-2.5 shadow-sm border border-gray-100 flex items-center justify-between gap-2.5 cursor-pointer">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-xl flex flex-col items-center justify-center shrink-0 border"
                                     style="background-color: {{ $t['primary'] }}10; border-color: {{ $t['primary'] }}25; color: {{ $t['primary'] }};">
                                    <span class="text-xs font-black leading-none tabular-nums">{{ $h->tanggal->format('d') }}</span>
                                    <span class="text-[9px] font-bold uppercase leading-tight">{{ $h->tanggal->translatedFormat('M') }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-extrabold text-gray-900 truncate">Shift {{ $h->shift->shift_ke ?? '-' }} · {{ strtoupper($h->platform) }}</span>
                                        <span class="px-1.5 py-0.2 rounded text-[9.5px] font-bold whitespace-nowrap {{ $isLive ? 'bg-emerald-100 text-emerald-700' : ($h->status_selesai === 'penuh' ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-700') }}">
                                            {{ $isLive ? 'Live' : ($h->status_selesai === 'penuh' ? 'Penuh' : 'Pulang Cepat') }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5 tabular-nums whitespace-nowrap">
                                        {{ $h->jam_checkin?->format('H:i') ?? '--:--' }} – {{ $h->jam_checkout?->format('H:i') ?? 'Live' }} WIB
                                        @if(!$isLive) &bull; {{ $h->durasi_menit_aktual }}m @endif
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <div class="text-right">
                                    <div class="text-xs font-extrabold tabular-nums {{ $isLive ? 'text-gray-400' : 'text-emerald-700' }}">
                                        {{ $isLive ? '-' : 'Rp ' . number_format($h->upah_terhitung, 0, ',', '.') }}
                                    </div>
                                    @if($h->menit_telat > 0)
                                        <div class="text-[10px] font-semibold text-rose-600 tabular-nums">Telat {{ $h->menit_telat }}m</div>
                                    @else
                                        <div class="text-[10px] text-gray-400">Tepat</div>
                                    @endif
                                </div>
                                <ion-icon name="chevron-forward-outline" class="text-sm text-gray-300"></ion-icon>
                            </div>
                        </button>
                    @empty
                        <div class="w-full bg-white rounded-[14px] p-5 text-center border border-gray-100 text-xs text-gray-400">
                            Belum ada histori sesi live dalam 30 hari terakhir.
                        </div>
                    @endforelse
                @else
                    @forelse($histori30Hari as $h)
                        <div class="w-full bg-white rounded-[14px] px-3.5 py-2.5 shadow-sm border border-gray-100 flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-xl flex flex-col items-center justify-center shrink-0 border"
                                     style="background-color: {{ $t['primary'] }}10; border-color: {{ $t['primary'] }}25; color: {{ $t['primary'] }};">
                                    <span class="text-xs font-black leading-none tabular-nums">{{ $h->tanggal->format('d') }}</span>
                                    <span class="text-[9px] font-bold uppercase leading-tight">{{ $h->tanggal->translatedFormat('M') }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-extrabold text-gray-900">{{ str_replace('_', ' ', ucfirst($h->status)) }}</span>
                                        @if($h->menit_telat > 0)
                                            <span class="px-1.5 py-0.2 rounded text-[9.5px] font-bold bg-rose-100 text-rose-700">Telat {{ $h->menit_telat }}m</span>
                                        @elseif(in_array($h->status, ['hadir', 'setengah_hari'], true))
                                            <span class="px-1.5 py-0.2 rounded text-[9.5px] font-bold bg-emerald-100 text-emerald-700">Tepat</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5 tabular-nums whitespace-nowrap">
                                        {{ $h->jam_masuk ? substr($h->jam_masuk, 0, 5) : '--:--' }} – {{ $h->jam_pulang ? substr($h->jam_pulang, 0, 5) : '--:--' }} WIB
                                    </div>
                                </div>
                            </div>
                            <span class="text-[10.5px] font-semibold text-gray-400 shrink-0">{{ $h->tanggal->translatedFormat('D') }}</span>
                        </div>
                    @empty
                        <div class="w-full bg-white rounded-[14px] p-5 text-center border border-gray-100 text-xs text-gray-400">
                            Belum ada histori presensi dalam 30 hari terakhir.
                        </div>
                    @endforelse
                @endif
            </div>
        </div>

        @can('dashboard.view')
            <div class="px-5 mt-4">
                <a href="{{ route('dashboard') }}" class="block w-full text-center py-2.5 rounded-[12px] bg-white border border-gray-200 text-xs font-bold text-gray-700 shadow-sm">
                    Kembali ke Panel Admin Desktop
                </a>
            </div>
        @endcan
    </div>

    @include('layouts.mobile.host-sesi-detail-modal')
    @include('layouts.mobile.flash-toast')
    @include('layouts.mobile.bottomNav')

    <script>
        function updateJam() {
            const now = new Date();
            const pad = n => String(n).padStart(2, '0');
            const el = document.getElementById('jam');
            if (el) el.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
        }
        setInterval(updateJam, 1000);
        updateJam();
    </script>
</body>
</html>
