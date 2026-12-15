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
        $rekapStaff = $rekapKaryawan->filter(fn ($r) => !$r['karyawan']->isContentCreator())->values();
        $rekapCc = $rekapKaryawan->filter(fn ($r) => $r['karyawan']->isContentCreator())->values();
        $matrixSections = collect([
            [
                'key' => 'staff',
                'title' => 'Matriks Presensi Staff / Manajemen',
                'icon' => 'briefcase',
                'rows' => $rekapStaff,
                'show' => $kategori === 'staff' || ($kategori !== 'cc' && ($rekapStaff->isNotEmpty() || $rekapCc->isEmpty())),
            ],
            [
                'key' => 'cc',
                'title' => 'Matriks Presensi Content Creator',
                'icon' => 'video',
                'rows' => $rekapCc,
                'show' => $kategori === 'cc' || ($kategori !== 'staff' && $rekapCc->isNotEmpty()),
            ],
        ])->filter(fn ($sec) => $sec['show']);
        $ccWeekGroups = [];
        $ccWeekStartDates = [];
        foreach ($days as $dIdx => $dObj) {
            $wMatch = collect($ccEval['weeks'] ?? [])->first(function ($w) use ($dObj) {
                return $dObj->betweenIncluded($w['start']->copy()->startOfDay(), $w['end']->copy()->endOfDay());
            });
            $wNum = $wMatch['index'] ?? (int) floor($dIdx / 7) + 1;
            $wKey = 'M' . $wNum;
            if (!isset($ccWeekGroups[$wKey])) {
                $ccWeekGroups[$wKey] = [
                    'index' => $wNum,
                    'label' => $wMatch['label'] ?? $wKey,
                    'colspan' => 0,
                ];
                $ccWeekStartDates[$dObj->format('Y-m-d')] = true;
            }
            $ccWeekGroups[$wKey]['colspan']++;
        }
    @endphp

    @foreach($matrixSections as $sec)
    @php $isCcSection = $sec['key'] === 'cc'; @endphp
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-3.5 py-2 text-white flex flex-wrap items-center justify-between gap-2" style="background-color: {{ $themeColor1 }};">
            <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="{{ $sec['icon'] }}" class="w-3.5 h-3.5 text-white/80"></i> {{ $sec['title'] }} ({{ $start->format('d') }}–{{ $end->format('d M Y') }}) · {{ $sec['rows']->count() }} Karyawan</span>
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
                    @if($isCcSection)
                        <tr class="text-[10px] font-bold uppercase tracking-wider text-white/95" style="background-color: {{ $themeColor2 }};">
                            <th rowspan="2" class="py-2 px-3 sticky left-0 z-10 min-w-[175px] border-r border-white/15" style="background-color: {{ $themeColor2 }};">Karyawan</th>
                            @foreach($ccWeekGroups as $wg)
                                <th colspan="{{ $wg['colspan'] }}"
                                    class="py-1 px-1.5 text-center border-l-2 border-white/35 border-b border-white/15 {{ $wg['index'] % 2 === 0 ? 'bg-black/15' : 'bg-white/10' }}"
                                    title="{{ $wg['label'] }}">
                                    {{ $wg['colspan'] >= 3 ? 'Minggu ke-' . $wg['index'] : 'M' . $wg['index'] }}
                                </th>
                            @endforeach
                            <th rowspan="2" class="py-2 px-2 text-center border-l-2 border-white/30" title="Hadir">H</th>
                            <th rowspan="2" class="py-2 px-2 text-center border-l border-white/15" title="Setengah Hari">½</th>
                            <th rowspan="2" class="py-2 px-2 text-center border-l border-white/15" title="Izin">I</th>
                            <th rowspan="2" class="py-2 px-2 text-center border-l border-white/15" title="Sakit">S</th>
                            <th rowspan="2" class="py-2 px-2 text-center border-l border-white/15" title="Cuti">C</th>
                            <th rowspan="2" class="py-2 px-2 text-center border-l border-white/15" title="Alpha">A</th>
                            <th rowspan="2" class="py-2 px-2.5 text-center border-l border-white/15">Telat</th>
                            <th rowspan="2" class="py-2 px-2.5 text-center border-l border-white/15">Lembur</th>
                            <th rowspan="2" class="py-2 px-2.5 text-right border-l border-white/15">Poin</th>
                        </tr>
                    @endif
                    <tr class="text-[10.5px] font-bold text-white/95" style="background-color: {{ $themeColor2 }};">
                        @if(!$isCcSection)
                            <th class="py-2 px-3 sticky left-0 z-10 min-w-[175px]" style="background-color: {{ $themeColor2 }};">Karyawan</th>
                        @endif
                        @foreach($days as $day)
                            @php
                                $isSun = $day->isSunday();
                                $isWeekStart = $isCcSection && isset($ccWeekStartDates[$day->format('Y-m-d')]);
                            @endphp
                            <th class="py-1.5 px-1 text-center {{ $isWeekStart ? 'border-l-2 border-white/35' : 'border-l border-white/15' }} min-w-[30px] {{ $isSun ? 'bg-rose-900/40 text-rose-200' : '' }}" title="{{ $day->translatedFormat('l, d M Y') }}">
                                <div class="font-mono-num">{{ $day->format('d') }}</div>
                                <div class="text-[8.5px] font-normal opacity-80">{{ $day->translatedFormat('D') }}</div>
                            </th>
                        @endforeach
                        @if(!$isCcSection)
                            <th class="py-2 px-2 text-center border-l-2 border-white/30" title="Hadir">H</th>
                            <th class="py-2 px-2 text-center border-l border-white/15" title="Setengah Hari">½</th>
                            <th class="py-2 px-2 text-center border-l border-white/15" title="Izin">I</th>
                            <th class="py-2 px-2 text-center border-l border-white/15" title="Sakit">S</th>
                            <th class="py-2 px-2 text-center border-l border-white/15" title="Cuti">C</th>
                            <th class="py-2 px-2 text-center border-l border-white/15" title="Alpha">A</th>
                            <th class="py-2 px-2.5 text-center border-l border-white/15">Telat</th>
                            <th class="py-2 px-2.5 text-center border-l border-white/15">Lembur</th>
                            <th class="py-2 px-2.5 text-right border-l border-white/15">Poin</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-[11px]">
                    @forelse($sec['rows'] as $r)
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
                                    $isWeekStart = $isCcSection && isset($ccWeekStartDates[$tglStr]);
                                    $tip = $p
                                        ? ($p->getAttribute('is_virtual_alpha')
                                            ? 'ALPHA (Belum Absen · Belum Generate Gaji) · ' . $day->translatedFormat('l, d M Y')
                                            : (strtoupper($p->status) . ' · Masuk: ' . ($p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '--:--') . ' · Pulang: ' . ($p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '--:--') . ($p->menit_telat > 0 ? " (Telat {$p->menit_telat}m)" : '')))
                                        : $day->translatedFormat('l, d M Y');
                                @endphp
                                <td class="p-1 text-center {{ $isSun ? 'bg-rose-50/40' : '' }} {{ $isWeekStart ? '!border-l-2 !border-l-slate-300' : '' }}" title="{{ $tip }}">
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
                            <td class="py-1.5 px-2 text-center font-mono-num font-bold text-emerald-700 border-l-2 border-slate-200 bg-slate-50/60">
                                @if($r['hadir'] > 0)
                                    <button type="button" class="btnDetailAngka hover:underline cursor-pointer" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="hadir">{{ $r['hadir'] }}</button>
                                @else 0 @endif
                            </td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60">
                                @if($r['setengah_hari'] > 0)
                                    <button type="button" class="btnDetailAngka font-bold text-cyan-700 hover:underline cursor-pointer" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="setengah_hari">{{ $r['setengah_hari'] }}</button>
                                @else 0 @endif
                            </td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60 {{ $r['izin'] > 0 ? 'text-amber-700 font-bold' : 'text-slate-400' }}">
                                @if($r['izin'] > 0)
                                    <button type="button" class="btnDetailAngka hover:underline cursor-pointer" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="izin">{{ $r['izin'] }}</button>
                                @else 0 @endif
                            </td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60 {{ $r['sakit'] > 0 ? 'text-sky-700 font-bold' : 'text-slate-400' }}">
                                @if($r['sakit'] > 0)
                                    <button type="button" class="btnDetailAngka hover:underline cursor-pointer" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="sakit">{{ $r['sakit'] }}</button>
                                @else 0 @endif
                            </td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60 {{ $r['cuti'] > 0 ? 'text-violet-700 font-bold' : 'text-slate-400' }}">
                                @if($r['cuti'] > 0)
                                    <button type="button" class="btnDetailAngka hover:underline cursor-pointer" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="cuti">{{ $r['cuti'] }}</button>
                                @else 0 @endif
                            </td>
                            <td class="py-1.5 px-2 text-center font-mono-num bg-slate-50/60 {{ $r['alpha'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                @if($r['alpha'] > 0)
                                    <button type="button" class="btnDetailAngka hover:underline cursor-pointer" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="alpha">{{ $r['alpha'] }}</button>
                                @else 0 @endif
                            </td>
                            <td class="py-1.5 px-2.5 text-center font-mono-num bg-slate-50/60 {{ $r['total_menit_telat'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                @if($r['total_menit_telat'] > 0)
                                    <button type="button" class="btnDetailAngka hover:underline cursor-pointer" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="telat">{{ $r['total_menit_telat'] }}m</button>
                                @else 0m @endif
                            </td>
                            <td class="py-1.5 px-2.5 text-center font-mono-num bg-slate-50/60 {{ $r['total_menit_lembur'] > 0 ? 'text-emerald-700 font-semibold' : 'text-slate-400' }}">
                                @if($r['total_menit_lembur'] > 0)
                                    <button type="button" class="btnDetailAngka hover:underline cursor-pointer" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="lembur">{{ $r['total_menit_lembur'] }}m</button>
                                @else 0m @endif
                            </td>
                            <td class="py-1.5 px-2.5 text-right font-mono-num bg-slate-50/60">
                                @if($r['total_poin'] > 0)
                                    <button type="button" class="btnDetailAngka text-right cursor-pointer group" data-kid="{{ $kar->id }}" data-nama="{{ $kar->nama_lengkap }}" data-metric="poin">
                                        <span class="px-1.5 py-0.5 rounded bg-rose-50 group-hover:bg-rose-100 text-rose-700 font-bold text-[10px]">{{ $r['total_poin'] }}p</span>
                                        <div class="text-[9px] text-rose-600 font-semibold group-hover:underline">-Rp {{ number_format($r['total_potongan_poin'], 0, ',', '.') }}</div>
                                    </button>
                                @else
                                    <span class="text-slate-400">0</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($days) + 10 }}" class="py-10 text-center text-slate-400 text-xs">Tidak ada data karyawan pada kategori ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endforeach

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
                                @foreach($row['mingguan'] as $wIdx => $m)
                                    <td class="py-1.5 px-3 text-center font-mono-num">
                                        @if($m['selisih'] === null)
                                            <button type="button" class="btnDetailCcWeek px-2 py-0.5 rounded font-semibold bg-slate-50 hover:bg-slate-100 text-slate-500 cursor-pointer"
                                                    data-kid="{{ $row['karyawan']->id }}" data-nama="{{ $row['karyawan']->nama_lengkap }}" data-type="week" data-widx="{{ $wIdx }}">
                                                {{ $m['hadir'] }} hr
                                            </button>
                                        @else
                                            <button type="button" class="btnDetailCcWeek px-2 py-0.5 rounded font-bold cursor-pointer hover:opacity-80 {{ $m['selisih'] < 0 ? 'bg-rose-50 text-rose-700' : ($m['selisih'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700') }}"
                                                    data-kid="{{ $row['karyawan']->id }}" data-nama="{{ $row['karyawan']->nama_lengkap }}" data-type="week" data-widx="{{ $wIdx }}">
                                                {{ $m['hadir'] }}/{{ $m['target'] }} hr
                                            </button>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="py-1.5 px-3 text-center font-mono-num font-bold {{ $row['total_kurang'] > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                    @if($row['total_kurang'] > 0)
                                        <button type="button" class="btnDetailCcWeek hover:underline cursor-pointer" data-kid="{{ $row['karyawan']->id }}" data-nama="{{ $row['karyawan']->nama_lengkap }}" data-type="kurang">{{ $row['total_kurang'] }} hr</button>
                                    @else 0 hr @endif
                                </td>
                                <td class="py-1.5 px-3 text-center font-mono-num font-bold {{ $row['total_lebih'] > 0 ? 'text-emerald-600' : 'text-slate-400' }}">
                                    @if($row['total_lebih'] > 0)
                                        <button type="button" class="btnDetailCcWeek hover:underline cursor-pointer" data-kid="{{ $row['karyawan']->id }}" data-nama="{{ $row['karyawan']->nama_lengkap }}" data-type="lebih">+{{ $row['total_lebih'] }} hr</button>
                                    @else +0 hr @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- MODAL DETAIL ANGKA PRESENSI / POIN / CC MINGGUAN -->
<div class="modal fade" id="modalDetailAngkaPresensi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 text-white flex items-center justify-between" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <div>
                    <h5 class="modal-title text-sm font-bold mb-0" id="detailAngkaTitle">Detail Presensi</h5>
                    <p class="text-[11px] text-white/80 mb-0" id="detailAngkaSubtitle"></p>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-white/80 hover:bg-white/20 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="modal-body p-4 bg-white max-h-[70vh] overflow-y-auto" id="detailAngkaBody"></div>
        </div>
    </div>
</div>
@endsection

@php
    $presensiDetailMap = $presensiList->groupBy('karyawan_id')->map(fn ($rows) => $rows->sortBy('tanggal')->map(fn ($p) => [
        'tanggal' => $p->tanggal?->format('Y-m-d'),
        'tanggal_label' => $p->tanggal?->translatedFormat('D, d M Y'),
        'status' => $p->status,
        'jam_masuk' => $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '-',
        'jam_pulang' => $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '-',
        'menit_telat' => (int) $p->menit_telat,
        'menit_lembur' => (int) $p->menit_lembur,
        'is_virtual' => (bool) $p->getAttribute('is_virtual_alpha'),
        'keterangan' => $p->keterangan,
    ])->values());

    $poinDetailMap = $poinList->groupBy('karyawan_id')->map(fn ($rows) => $rows->sortBy('tanggal')->map(fn ($pt) => [
        'tanggal_label' => $pt->tanggal?->translatedFormat('D, d M Y') ?? '-',
        'pelanggaran' => $pt->masterPelanggaran?->nama ?? $pt->sumber ?? '-',
        'poin' => (int) $pt->poin,
        'nilai_rupiah' => (int) $pt->nilai_rupiah,
        'keterangan' => $pt->keterangan ?? '-',
    ])->values());

    $ccWeeksDetail = collect($ccEval['weeks'] ?? [])->map(fn ($w) => [
        'index' => $w['index'],
        'label' => $w['label'],
        'start' => $w['start']->format('Y-m-d'),
        'end' => $w['end']->format('Y-m-d'),
    ])->values();

    $ccSummaryDetail = $ccWeeklySummary->mapWithKeys(fn ($row) => [
        $row['karyawan']->id => $row['mingguan'],
    ]);
@endphp

@push('myscript')
<script>
    (function () {
        const presensiMap = @json($presensiDetailMap);
        const poinMap = @json($poinDetailMap);
        const ccWeeks = @json($ccWeeksDetail);
        const ccSummary = @json($ccSummaryDetail);
        const modalEl = document.getElementById('modalDetailAngkaPresensi');

        const metricLabels = {
            hadir: 'Detail Kehadiran (Hadir)',
            setengah_hari: 'Detail Setengah Hari',
            izin: 'Detail Izin',
            sakit: 'Detail Sakit',
            cuti: 'Detail Cuti',
            alpha: 'Detail Alpha / Tidak Hadir',
            telat: 'Detail Keterlambatan',
            lembur: 'Detail Lembur',
            poin: 'Detail Poin Negatif',
        };

        function esc(s) {
            return $('<div>').text(s ?? '').html();
        }

        function renderPresensiRows(rows, emptyMsg) {
            if (!rows.length) {
                return '<div class="py-6 text-center text-xs text-slate-400">' + esc(emptyMsg) + '</div>';
            }
            let html = '<table class="w-full text-left border-collapse text-xs"><thead><tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase text-slate-500">'
                + '<th class="py-2 px-3">Tanggal</th><th class="py-2 px-3 text-center">Status</th><th class="py-2 px-3 text-center">Masuk - Pulang</th><th class="py-2 px-3 text-center">Telat / Lembur</th><th class="py-2 px-3">Keterangan</th>'
                + '</tr></thead><tbody class="divide-y divide-slate-100">';
            rows.forEach(function (r) {
                const stBadge = r.is_virtual
                    ? '<span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-bold text-[10px]">ALPHA (Belum Absen)</span>'
                    : '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">' + esc(r.status) + '</span>';
                const tl = [];
                if (r.menit_telat > 0) tl.push('<span class="text-rose-600 font-bold">Telat ' + r.menit_telat + 'm</span>');
                if (r.menit_lembur > 0) tl.push('<span class="text-emerald-700 font-bold">Lembur ' + r.menit_lembur + 'm</span>');
                html += '<tr class="hover:bg-slate-50/70">'
                    + '<td class="py-2 px-3 font-semibold text-slate-800">' + esc(r.tanggal_label) + '</td>'
                    + '<td class="py-2 px-3 text-center">' + stBadge + '</td>'
                    + '<td class="py-2 px-3 text-center font-mono-num text-slate-600">' + esc(r.jam_masuk) + ' - ' + esc(r.jam_pulang) + '</td>'
                    + '<td class="py-2 px-3 text-center font-mono-num">' + (tl.length ? tl.join(' · ') : '<span class="text-slate-300">-</span>') + '</td>'
                    + '<td class="py-2 px-3 text-slate-500">' + esc(r.keterangan || (r.is_virtual ? 'Belum generate gaji' : '-')) + '</td>'
                    + '</tr>';
            });
            html += '</tbody></table>';
            return html;
        }

        $(document).on('click', '.btnDetailAngka', function () {
            const kid = String($(this).data('kid'));
            const nama = $(this).data('nama');
            const metric = $(this).data('metric');

            $('#detailAngkaTitle').text(metricLabels[metric] || 'Detail');
            $('#detailAngkaSubtitle').text(nama);

            if (metric === 'poin') {
                const rows = poinMap[kid] || [];
                let html = '<table class="w-full text-left border-collapse text-xs"><thead><tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase text-slate-500">'
                    + '<th class="py-2 px-3">Tanggal</th><th class="py-2 px-3">Pelanggaran / Sumber</th><th class="py-2 px-3 text-center">Poin</th><th class="py-2 px-3 text-right">Potongan</th><th class="py-2 px-3">Keterangan</th>'
                    + '</tr></thead><tbody class="divide-y divide-slate-100">';
                rows.forEach(function (r) {
                    html += '<tr><td class="py-2 px-3 font-semibold text-slate-800">' + esc(r.tanggal_label) + '</td>'
                        + '<td class="py-2 px-3 text-slate-700">' + esc(r.pelanggaran) + '</td>'
                        + '<td class="py-2 px-3 text-center font-mono-num font-bold text-rose-600">' + r.poin + 'p</td>'
                        + '<td class="py-2 px-3 text-right font-mono-num font-bold text-rose-600">-Rp ' + Number(r.nilai_rupiah).toLocaleString('id-ID') + '</td>'
                        + '<td class="py-2 px-3 text-slate-500">' + esc(r.keterangan) + '</td></tr>';
                });
                html += '</tbody></table>';
                $('#detailAngkaBody').html(html);
            } else {
                const allRows = presensiMap[kid] || [];
                let filtered = allRows;
                if (metric === 'telat') {
                    filtered = allRows.filter(r => r.menit_telat > 0);
                } else if (metric === 'lembur') {
                    filtered = allRows.filter(r => r.menit_lembur > 0);
                } else {
                    filtered = allRows.filter(r => r.status === metric);
                }
                $('#detailAngkaBody').html(renderPresensiRows(filtered, 'Tidak ada rincian tanggal.'));
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        $(document).on('click', '.btnDetailCcWeek', function () {
            const kid = String($(this).data('kid'));
            const nama = $(this).data('nama');
            const type = $(this).data('type');
            const allRows = presensiMap[kid] || [];

            if (type === 'week') {
                const widx = Number($(this).data('widx'));
                const w = ccWeeks[widx];
                const m = (ccSummary[kid] || [])[widx] || {};
                $('#detailAngkaTitle').text('Detail Kehadiran ' + (w ? w.label : 'Mingguan'));
                $('#detailAngkaSubtitle').text(nama + (m.target ? (' · Hadir ' + m.hadir + '/' + m.target + ' hari') : ''));
                const rows = w ? allRows.filter(r => r.tanggal >= w.start && r.tanggal <= w.end && (r.status === 'hadir' || r.status === 'setengah_hari')) : [];
                $('#detailAngkaBody').html(renderPresensiRows(rows, 'Tidak ada kehadiran tercatat pada minggu ini.'));
            } else {
                const isKurang = type === 'kurang';
                $('#detailAngkaTitle').text(isKurang ? 'Rincian Minggu Kurang Hari CC' : 'Rincian Minggu Kelebihan Hari CC');
                $('#detailAngkaSubtitle').text(nama);
                const list = ccSummary[kid] || [];
                let html = '<table class="w-full text-left border-collapse text-xs"><thead><tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase text-slate-500">'
                    + '<th class="py-2 px-3">Minggu</th><th class="py-2 px-3 text-center">Hadir</th><th class="py-2 px-3 text-center">Target</th><th class="py-2 px-3 text-center">Selisih</th>'
                    + '</tr></thead><tbody class="divide-y divide-slate-100">';
                list.forEach(function (m, idx) {
                    if (m.selisih === null) return;
                    if (isKurang && m.selisih >= 0) return;
                    if (!isKurang && m.selisih <= 0) return;
                    const w = ccWeeks[idx];
                    html += '<tr><td class="py-2 px-3 font-semibold text-slate-800">' + esc(w ? w.label : ('Minggu ' + (idx + 1))) + '</td>'
                        + '<td class="py-2 px-3 text-center font-mono-num font-bold">' + m.hadir + ' hr</td>'
                        + '<td class="py-2 px-3 text-center font-mono-num">' + m.target + ' hr</td>'
                        + '<td class="py-2 px-3 text-center font-mono-num font-bold ' + (m.selisih < 0 ? 'text-rose-600' : 'text-emerald-600') + '">'
                        + (m.selisih > 0 ? '+' : '') + m.selisih + ' hr</td></tr>';
                });
                html += '</tbody></table>';
                $('#detailAngkaBody').html(html);
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    })();
</script>
@endpush
