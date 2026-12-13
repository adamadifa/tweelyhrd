@extends('layouts.app')
@section('titlepage', 'Laporan Presensi Staff & Content Creator')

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
                <i data-lucide="clipboard-list" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Laporan Presensi Staff &amp; Content Creator</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Rekapitulasi kehadiran, keterlambatan, lembur, target mingguan CC, dan poin pelanggaran per bulan
            </p>
        </div>

        <a href="{{ route('laporan.presensi.cetak', ['bulan' => $bulan, 'kategori' => $kategori, 'karyawan_id' => $karyawanId]) }}"
           target="_blank"
           class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs self-start md:self-auto"
           style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i><span>Cetak Laporan</span>
        </a>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Kehadiran</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ number_format($stats['hadir'], 0, ',', '.') }} Hari</span>
                    <span class="text-[10px] text-white/70 block">½ Hari: {{ $stats['setengah_hari'] }} · {{ $start->translatedFormat('F Y') }}</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Ketidakhadiran</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['alpha'] + $stats['izin_sakit'] }} Hari</span>
                    <span class="text-[10px] text-white/70 block">Alpha: {{ $stats['alpha'] }} · Izin/Sakit/Cuti: {{ $stats['izin_sakit'] }}</span>
                </div>
                <i data-lucide="calendar-off" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Telat &amp; Lembur</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ number_format($stats['total_menit_telat'], 0, ',', '.') }} mnt</span>
                    <span class="text-[10px] text-white/70 block">Lembur: {{ number_format($stats['total_menit_lembur'], 0, ',', '.') }} mnt</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Poin Pelanggaran</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['total_poin'] }} Poin</span>
                    <span class="text-[10px] text-white/70 block">Potongan Rp {{ number_format($stats['total_potongan_poin'], 0, ',', '.') }}</span>
                </div>
                <i data-lucide="alert-triangle" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
        <form action="{{ route('laporan.presensi') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="bulan" value="{{ $bulan }}" class="flatpickr-month w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 cursor-pointer">
                </div>
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                    <select name="kategori" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Kategori (Staff &amp; CC)</option>
                        <option value="staff" @selected($kategori === 'staff')>Manajemen / Staff Kantor</option>
                        <option value="cc" @selected($kategori === 'cc')>Content Creator (CC)</option>
                    </select>
                </div>
                <div class="lg:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                    <select name="karyawan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Karyawan</option>
                        @foreach($allKaryawan as $k)
                            <option value="{{ $k->id }}" @selected((string) $karyawanId === (string) $k->id)>{{ $k->nama_lengkap }} ({{ $k->nik }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Tampilkan</span>
                    </button>
                    @if($kategori || $karyawanId || $bulan !== now()->format('Y-m'))
                        <a href="{{ route('laporan.presensi') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- 4. TABEL GABUNGAN: MATRIKS HARIAN (1 – AKHIR PERIODE) + REKAPITULASI PER KARYAWAN -->
    @php
        $statusShort = [
            'hadir' => ['kode' => 'H', 'cls' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'setengah_hari' => ['kode' => '½', 'cls' => 'bg-teal-100 text-teal-800 border-teal-200'],
            'izin' => ['kode' => 'I', 'cls' => 'bg-amber-100 text-amber-800 border-amber-200'],
            'sakit' => ['kode' => 'S', 'cls' => 'bg-sky-100 text-sky-800 border-sky-200'],
            'cuti' => ['kode' => 'C', 'cls' => 'bg-violet-100 text-violet-800 border-violet-200'],
            'alpha' => ['kode' => 'A', 'cls' => 'bg-rose-100 text-rose-800 border-rose-200'],
        ];
    @endphp
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-3.5 py-2 text-white flex flex-wrap items-center justify-between gap-2" style="background-color: {{ $themeColor1 }};">
            <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="calendar-days" class="w-3.5 h-3.5 text-white/80"></i> Rekap &amp; Matriks Presensi ({{ $start->format('d') }}–{{ $end->format('d M Y') }}) · {{ $rekapKaryawan->count() }} Karyawan</span>
            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                <span class="px-1.5 py-0.5 rounded bg-white/15">H: Hadir</span>
                <span class="px-1.5 py-0.5 rounded bg-white/15">½: ½ Hari</span>
                <span class="px-1.5 py-0.5 rounded bg-white/15">I: Izin</span>
                <span class="px-1.5 py-0.5 rounded bg-white/15">S: Sakit</span>
                <span class="px-1.5 py-0.5 rounded bg-white/15">C: Cuti</span>
                <span class="px-1.5 py-0.5 rounded bg-white/15">A: Alpha</span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-[10.5px] font-bold text-white/95" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 sticky left-0 z-10 min-w-[175px]" style="background-color: {{ $themeColor2 }};">Karyawan</th>
                        @foreach($days as $day)
                            @php $isSun = $day->isSunday(); @endphp
                            <th class="py-1.5 px-1 text-center border-l border-white/15 min-w-[30px] {{ $isSun ? 'bg-rose-900/40 text-rose-200' : '' }}" title="{{ $day->translatedFormat('l, d M Y') }}">
                                <div class="font-mono-num">{{ $day->format('d') }}</div>
                                <div class="text-[8.5px] font-normal opacity-80">{{ $day->translatedFormat('D') }}</div>
                            </th>
                        @endforeach
                        <th class="py-2 px-2 text-center border-l-2 border-white/30" title="Hadir">H</th>
                        <th class="py-2 px-2 text-center border-l border-white/15" title="Setengah Hari">½</th>
                        <th class="py-2 px-2 text-center border-l border-white/15" title="Izin">I</th>
                        <th class="py-2 px-2 text-center border-l border-white/15" title="Sakit">S</th>
                        <th class="py-2 px-2 text-center border-l border-white/15" title="Cuti">C</th>
                        <th class="py-2 px-2 text-center border-l border-white/15" title="Alpha">A</th>
                        <th class="py-2 px-2.5 text-center border-l border-white/15">Telat</th>
                        <th class="py-2 px-2.5 text-center border-l border-white/15">Lembur</th>
                        <th class="py-2 px-2.5 text-right border-l border-white/15">Poin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-[11px]">
                    @forelse($rekapKaryawan as $r)
                        @php $kar = $r['karyawan']; @endphp
                        <tr class="hover:bg-slate-50/80 divide-x divide-slate-100">
                            <td class="py-1.5 px-3 sticky left-0 z-10 bg-white border-r border-slate-200/80">
                                <div class="font-bold text-slate-900 truncate max-w-[165px]">{{ $kar->nama_lengkap }}</div>
                                <div class="text-[9.5px] text-slate-500 truncate max-w-[165px]">
                                    <span class="font-mono-num text-slate-400">{{ $kar->nik }}</span> · {{ $kar->isContentCreator() ? 'CC' : ($kar->jabatan?->nama_jabatan ?? 'Manajemen') }}
                                </div>
                            </td>
                            @foreach($days as $day)
                                @php
                                    $tglStr = $day->format('Y-m-d');
                                    $p = $presensiMatrix[$kar->id][$tglStr] ?? null;
                                    $st = $p ? ($statusShort[$p->status] ?? ['kode' => '?', 'cls' => 'bg-slate-100 text-slate-700 border-slate-200']) : null;
                                    $isSun = $day->isSunday();
                                    $tip = $p ? (strtoupper($p->status) . ' · Masuk: ' . ($p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '--:--') . ' · Pulang: ' . ($p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '--:--') . ($p->menit_telat > 0 ? " (Telat {$p->menit_telat}m)" : '')) : $day->translatedFormat('l, d M Y');
                                @endphp
                                <td class="p-1 text-center {{ $isSun ? 'bg-rose-50/40' : '' }}" title="{{ $tip }}">
                                    @if($p)
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded border font-bold text-[10.5px] {{ $st['cls'] }}">
                                            {{ $st['kode'] }}
                                        </span>
                                        @if($p->menit_telat > 0)
                                            <div class="text-[8.5px] font-mono-num text-rose-600 font-bold leading-none mt-0.5">{{ $p->menit_telat }}m</div>
                                        @endif
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="py-1.5 px-2 text-center font-mono-num font-bold text-emerald-700 border-l-2 border-slate-200 bg-slate-50/60">{{ $r['hadir'] }}</td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60">{{ $r['setengah_hari'] }}</td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60 {{ $r['izin'] > 0 ? 'text-amber-700 font-bold' : 'text-slate-400' }}">{{ $r['izin'] }}</td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60 {{ $r['sakit'] > 0 ? 'text-sky-700 font-bold' : 'text-slate-400' }}">{{ $r['sakit'] }}</td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60 {{ $r['cuti'] > 0 ? 'text-violet-700 font-bold' : 'text-slate-400' }}">{{ $r['cuti'] }}</td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60 {{ $r['alpha'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">{{ $r['alpha'] }}</td>
                            <td class="py-1.5 px-2.5 text-center font-mono-num bg-slate-50/60 {{ $r['total_menit_telat'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">{{ $r['total_menit_telat'] }}m</td>
                            <td class="py-1.5 px-2.5 text-center font-mono-num bg-slate-50/60 {{ $r['total_menit_lembur'] > 0 ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">{{ $r['total_menit_lembur'] }}m</td>
                            <td class="py-1.5 px-2.5 text-right font-mono-num bg-slate-50/60">
                                @if($r['total_poin'] > 0)
                                    <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-bold text-[10px]">{{ $r['total_poin'] }}p</span>
                                    <div class="text-[9px] text-rose-600 font-semibold">-Rp {{ number_format($r['total_potongan_poin'], 0, ',', '.') }}</div>
                                @else
                                    <span class="text-slate-400">0</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($days) + 10 }}" class="py-10 text-center text-slate-400 text-xs">Tidak ada data karyawan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4B. REKAP MINGGUAN CONTENT CREATOR -->
    @if($ccWeeklySummary->isNotEmpty())
        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse whitespace-nowrap">
                    <thead>
                        <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                            <th colspan="{{ count($ccEval['weeks']) + 3 }}" class="px-3.5 py-2">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="video" class="w-3.5 h-3.5"></i> Rekap Mingguan Content Creator (Target {{ $ccEval['target_minggu'] }} Hari/Minggu)</span>
                                    <span class="text-[11px] text-white/85">Senin–Minggu · {{ $ccEval['parsial_mode'] }} · {{ $ccEval['kompensasi_antar_minggu'] ? 'Kompensasi Aktif' : 'Hitung Terpisah' }}</span>
                                </div>
                            </th>
                        </tr>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                            <th class="py-2 px-3">Nama Content Creator</th>
                            @foreach($ccEval['weeks'] as $w)
                                <th class="py-2 px-3 text-center">{{ $w['label'] }}</th>
                            @endforeach
                            <th class="py-2 px-3 text-center">Kurang</th>
                            <th class="py-2 px-3 text-center">Lebih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($ccWeeklySummary as $row)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $row['karyawan']->nama_lengkap }}</td>
                                @foreach($row['mingguan'] as $m)
                                    <td class="py-1.5 px-3 text-center font-mono-num">
                                        @if($m['selisih'] === null)
                                            <span class="px-2 py-0.5 rounded font-semibold bg-slate-50 text-slate-400">{{ $m['hadir'] }} hr</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded font-bold {{ $m['selisih'] < 0 ? 'bg-rose-50 text-rose-700' : ($m['selisih'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">
                                                {{ $m['hadir'] }}/{{ $m['target'] }} hr
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="py-1.5 px-3 text-center font-mono-num font-bold {{ $row['total_kurang'] > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $row['total_kurang'] }} hr</td>
                                <td class="py-1.5 px-3 text-center font-mono-num font-bold {{ $row['total_lebih'] > 0 ? 'text-emerald-600' : 'text-slate-400' }}">+{{ $row['total_lebih'] }} hr</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
