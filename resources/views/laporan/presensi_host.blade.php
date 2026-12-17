@extends('layouts.app')
@section('titlepage', 'Laporan Presensi Host Live')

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
                <i data-lucide="file-bar-chart" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Laporan Presensi Host Live</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Rekapitulasi kehadiran, keterlambatan, durasi live, rasio kehadiran, dan upah sesi per periode bulan
            </p>
        </div>

        <a href="{{ route('laporan.presensi-host.cetak', ['bulan' => $bulan, 'platform' => $platform, 'karyawan_id' => $karyawanId]) }}"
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
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Sesi Hadir</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ number_format($stats['total_sesi'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/70 block">Penuh: {{ $stats['penuh'] }} · Prorata: {{ $stats['prorata'] }}</span>
                </div>
                <i data-lucide="radio" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Durasi Live</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['durasi_jam'] }}j {{ $stats['durasi_sisa_menit'] }}m</span>
                    <span class="text-[10px] text-white/70 block">Periode {{ $start->translatedFormat('F Y') }}</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Telat &amp; Poin Pelanggaran</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ number_format($stats['total_menit_telat'], 0, ',', '.') }} mnt · {{ $stats['total_poin'] }} Poin</span>
                    <span class="text-[10px] text-white/70 block">{{ $stats['sesi_telat'] }}x telat · Potongan Rp {{ number_format($stats['total_potongan_poin'], 0, ',', '.') }}</span>
                </div>
                <i data-lucide="alarm-clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Upah Sesi</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_upah'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/70 block">Akumulasi upah terhitung</span>
                </div>
                <i data-lucide="banknote" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
        <form action="{{ route('laporan.presensi-host') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="bulan" value="{{ $bulan }}" class="flatpickr-month w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 cursor-pointer">
                </div>
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tv" class="w-3.5 h-3.5"></i></div>
                    <select name="platform" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Platform</option>
                        @foreach($platforms as $pf)
                            <option value="{{ $pf->kode }}" @selected($platform === $pf->kode)>{{ $pf->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                    <select name="karyawan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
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
                    @if($platform || $karyawanId || $bulan !== now()->format('Y-m'))
                        <a href="{{ route('laporan.presensi-host') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- 4. REKAP PER HOST -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="11" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="users" class="w-3.5 h-3.5 text-white/80"></i> Rekapitulasi Kehadiran Per Host ({{ $start->translatedFormat('F Y') }})</span>
                                <span class="text-[11px] font-mono-num text-white/80">{{ $rekapHost->count() }} Host</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Host Live</th>
                        <th class="py-2 px-3 text-center">Dijadwalkan</th>
                        <th class="py-2 px-3 text-center">Hadir</th>
                        <th class="py-2 px-3 text-center">Penuh</th>
                        <th class="py-2 px-3 text-center">Pulang Cepat</th>
                        <th class="py-2 px-3 text-center">Kosong</th>
                        <th class="py-2 px-3 text-center">Rasio</th>
                        <th class="py-2 px-3 text-center">Telat</th>
                        <th class="py-2 px-3 text-center">Poin Pelanggaran</th>
                        <th class="py-2 px-3 text-center">Total Durasi</th>
                        <th class="py-2 px-3 text-right">Total Upah Sesi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($rekapHost as $r)
                        @php
                            $kar = $r['karyawan'];
                            $c = $kar->badgeColor();
                            $jam = intdiv($r['total_durasi'], 60);
                            $mnt = $r['total_durasi'] % 60;
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-2 px-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $c }};"></span>
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $kar->nama_lengkap }}</div>
                                        <div class="text-[10.5px] font-mono-num text-slate-400">{{ $kar->nik }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-2 px-3 text-center font-mono-num font-semibold">
                                {{ $r['dijadwalkan'] }}
                                @if(($r['dibackup'] ?? 0) > 0)
                                    <div class="text-[9.5px] font-bold text-amber-600">Dibackup: {{ $r['dibackup'] }}</div>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-center font-mono-num font-bold text-slate-900">
                                {{ $r['hadir'] }}
                                @if(($r['backup_sesi'] ?? 0) > 0)
                                    <div class="text-[9.5px] font-bold text-sky-600">+{{ $r['backup_sesi'] }} Backup</div>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-center font-mono-num text-emerald-700 font-semibold">{{ $r['penuh'] }}</td>
                            <td class="py-2 px-3 text-center font-mono-num text-amber-700">
                                {{ $r['pulang_cepat_sakit'] + $r['pulang_cepat_lain'] }}
                                @if($r['pulang_cepat_sakit'] + $r['pulang_cepat_lain'] > 0)
                                    <span class="text-[10px] text-slate-400">({{ $r['pulang_cepat_sakit'] }}S / {{ $r['pulang_cepat_lain'] }}L)</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-center font-mono-num {{ $r['kosong'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">{{ $r['kosong'] }}</td>
                            <td class="py-2 px-3 text-center font-mono-num">
                                <span class="px-2 py-0.5 rounded font-bold {{ $r['rasio'] < 90 ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ number_format($r['rasio'], 1, ',', '.') }}%
                                </span>
                            </td>
                            <td class="py-2 px-3 text-center font-mono-num {{ $r['total_menit_telat'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                {{ $r['total_menit_telat'] }} mnt ({{ $r['sesi_telat'] }}x)
                            </td>
                            <td class="py-2 px-3 text-center font-mono-num">
                                @if($r['total_poin'] > 0)
                                    <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-bold">{{ $r['total_poin'] }} poin</span>
                                    <div class="text-[10px] text-rose-600 font-semibold mt-0.5">-Rp {{ number_format($r['total_potongan_poin'], 0, ',', '.') }}</div>
                                @else
                                    <span class="text-slate-400">0 poin</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-center font-mono-num font-semibold">{{ $jam }}j {{ $mnt }}m</td>
                            <td class="py-2 px-3 text-right font-mono-num font-bold text-emerald-700">Rp {{ number_format($r['total_upah'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="py-10 text-center text-slate-400 text-xs">Tidak ada data host live.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4B. RINCIAN POIN PELANGGARAN HOST -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="6" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="alert-triangle" class="w-3.5 h-3.5 text-white/80"></i> Rincian Poin Pelanggaran &amp; Keterlambatan Host ({{ $start->translatedFormat('F Y') }})</span>
                                <span class="text-[11px] font-mono-num text-white/80">{{ $poinList->count() }} Catatan · {{ $stats['total_poin'] }} Poin</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Host Live</th>
                        <th class="py-2 px-3">Sumber</th>
                        <th class="py-2 px-3">Pelanggaran / Keterangan</th>
                        <th class="py-2 px-3 text-center">Poin</th>
                        <th class="py-2 px-3 text-right">Nilai Potongan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($poinList as $pt)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num font-semibold">{{ $pt->tanggal?->format('d/m/Y') ?? '-' }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $pt->karyawan->nama_lengkap ?? '-' }}</td>
                            <td class="py-1.5 px-3">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold bg-slate-100 text-slate-700">{{ str_replace('_', ' ', ucfirst($pt->sumber)) }}</span>
                            </td>
                            <td class="py-1.5 px-3 text-slate-700">
                                {{ $pt->masterPelanggaran?->nama_pelanggaran ? $pt->masterPelanggaran->nama_pelanggaran . ' · ' : '' }}{{ $pt->keterangan ?? '-' }}
                            </td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold text-rose-700">{{ $pt->poin }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-rose-600">-Rp {{ number_format($pt->nilai_rupiah, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400 text-xs">
                                Tidak ada catatan poin pelanggaran pada bulan ini (jika belum dihitung, jalankan <strong>Generate Poin Bulanan</strong> di <a href="{{ route('poin.index', ['bulan' => $bulan]) }}" class="underline font-semibold" style="color: {{ $themeColor1 }};">Negative Point</a>).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. RINCIAN SESI PRESENSI -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="8" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="list-checks" class="w-3.5 h-3.5 text-white/80"></i> Rincian Sesi Presensi Host</span>
                                <span class="text-[11px] font-mono-num text-white/80">Total: {{ $sessions->count() }} Sesi</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Host Live</th>
                        <th class="py-2 px-3">Platform &amp; Shift</th>
                        <th class="py-2 px-3 text-center">Check-in / Out</th>
                        <th class="py-2 px-3 text-center">Durasi</th>
                        <th class="py-2 px-3 text-center">Telat</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-right">Upah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($sessions as $s)
                        @php
                            $isBackupSesi = $s->schedule && (int) $s->schedule->karyawan_id !== (int) $s->karyawan_id;
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num font-semibold">{{ $s->tanggal->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3">
                                <div class="font-semibold text-slate-800">{{ $s->karyawan->nama_lengkap ?? '-' }}</div>
                                @if($isBackupSesi)
                                    <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-700 text-[9.5px] font-bold">
                                        Backup: {{ $s->schedule->karyawan->nama_lengkap ?? '-' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 uppercase font-bold text-slate-700">{{ $s->platform }} · Shift {{ $s->shift->shift_ke ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ $s->jam_checkin?->format('H:i') ?? '--:--' }} – {{ $s->jam_checkout?->format('H:i') ?? 'Live' }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ $s->durasi_menit_aktual }} mnt</td>
                            <td class="py-1.5 px-3 text-center font-mono-num {{ $s->menit_telat > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">{{ $s->menit_telat }} mnt</td>
                            <td class="py-1.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold bg-slate-100 text-slate-700">
                                    {{ str_replace('_', ' ', ucfirst($s->status_selesai)) }}
                                </span>
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-emerald-700">Rp {{ number_format($s->upah_terhitung, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-400 text-xs">Belum ada sesi presensi host pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
