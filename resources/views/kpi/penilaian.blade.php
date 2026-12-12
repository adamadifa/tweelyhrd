@extends('layouts.app')
@section('titlepage', 'Penilaian KPI Bulanan')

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
                <i data-lucide="award" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Penilaian KPI Bulanan</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Tarik otomatis data absensi &amp; Host Live, lengkapi indikator manual, dan skor langsung tersinkron ke Slip Gaji
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">KPI</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Penilaian Bulanan</span>
            </nav>
            <div class="flex flex-wrap items-center gap-1.5">
                <form action="{{ route('kpi.penilaian.index') }}" method="GET" class="flex items-center gap-1.5">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="bulan" value="{{ $bulan }}" class="flatpickr-month h-[34px] pl-8 pr-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white cursor-pointer">
                    </div>
                    <button type="submit" class="h-[34px] px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold cursor-pointer">Filter</button>
                </form>
                <form action="{{ route('kpi.penilaian.generate') }}" method="POST" class="inline-flex m-0 p-0">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-xs hover:opacity-90 cursor-pointer" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="cpu" class="w-3.5 h-3.5"></i><span>Tarik &amp; Hitung KPI ({{ $bulan }})</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Karyawan Dinilai</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['total_dinilai'] }} Orang</span>
                    <span class="text-[10px] text-white/60 block">Periode {{ $bulan }}</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Rata-Rata Skor</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['rata_rata'] }}</span>
                    <span class="text-[10px] text-white/60 block">Skala nilai KPI</span>
                </div>
                <i data-lucide="bar-chart-3" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Grade A (≥ 90)</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['grade_a'] }} Orang</span>
                    <span class="text-[10px] text-white/60 block">Performa terbaik</span>
                </div>
                <i data-lucide="award" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Skor Tertinggi</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['tertinggi'] }}</span>
                    <span class="text-[10px] text-white/60 block">Top performer bulan ini</span>
                </div>
                <i data-lucide="trophy" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- INPUT PENJUALAN PERUSAHAAN BULANAN (F5) -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
        <form action="{{ route('kpi.omset.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
            @csrf
            <input type="hidden" name="periode_bulan" value="{{ $bulan }}">
            <div class="sm:col-span-4 text-xs font-bold text-slate-700 flex items-center gap-2">
                <i data-lucide="trending-up" class="w-4 h-4 shrink-0" style="color: {{ $themeColor1 }};"></i>
                <span>Penjualan Perusahaan ({{ $bulan }})</span>
            </div>
            <div class="sm:col-span-3 relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i></div>
                <input type="number" name="total_penjualan_pcs" value="{{ $omset->total_penjualan_pcs ?? 0 }}" min="0" placeholder="Realisasi (pcs)" title="Total Penjualan Realisasi (pcs)" class="w-full h-[34px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200">
            </div>
            <div class="sm:col-span-3 relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="target" class="w-3.5 h-3.5"></i></div>
                <input type="number" name="target_penjualan_pcs" value="{{ $omset->target_penjualan_pcs ?? 50000 }}" min="1" placeholder="Target (pcs)" title="Target Penjualan Perusahaan (pcs)" class="w-full h-[34px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full h-[34px] px-3 rounded-lg text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Omset</span>
                </button>
            </div>
        </form>
    </div>

    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Karyawan</th>
                        <th class="py-2 px-3">Jabatan</th>
                        <th class="py-2 px-3 text-center">Indikator</th>
                        <th class="py-2 px-3 text-right">Skor Akhir</th>
                        <th class="py-2 px-3 text-center">Grade</th>
                        <th class="py-2 px-3 text-center w-24">Input Realisasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($penilaianList as $p)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $p->karyawan->nama_lengkap ?? '-' }}</td>
                            <td class="py-1.5 px-3">{{ $p->karyawan->jabatan->nama_jabatan ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ $p->items->count() }} item</td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-extrabold text-slate-900">{{ number_format($p->skor_akhir, 2) }}</td>
                            <td class="py-1.5 px-3 text-center"><span class="px-2 py-0.5 rounded font-bold text-[10.5px] {{ $p->grade === 'A' ? 'bg-emerald-50 text-emerald-700' : ($p->grade === 'B' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700') }}">{{ $p->grade }}</span></td>
                            <td class="py-1.5 px-3 text-center">
                                <button type="button" class="h-[26px] px-2.5 rounded bg-amber-50 hover:bg-amber-100 text-amber-700 text-[11px] font-bold cursor-pointer" data-bs-toggle="modal" data-bs-target="#modalKpi{{ $p->id }}">Edit Skor</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada penilaian KPI periode {{ $bulan }}. Klik <strong>Tarik &amp; Hitung KPI</strong> di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach($penilaianList as $p)
        <div class="modal fade" id="modalKpi{{ $p->id }}" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
                    <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Realisasi KPI: {{ $p->karyawan->nama_lengkap ?? '-' }}</h5>
                        <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
                    </div>
                    <div class="modal-body p-5 bg-white">
                        <form action="{{ route('kpi.penilaian.update', $p) }}" method="POST" class="space-y-3">
                            @csrf @method('PUT')
                            @foreach($p->items as $it)
                                <div class="grid grid-cols-12 gap-2 items-center border-b border-slate-100 pb-2">
                                    <div class="col-span-5 text-xs font-semibold text-slate-800">{{ $it->nama_indikator }} <span class="text-[10.5px] text-slate-400">(Target {{ (int)$it->target }})</span></div>
                                    <div class="col-span-2">
                                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none text-slate-400 z-10 text-[10px] font-bold">%</div>
                                        <input type="number" step="0.5" min="0" max="100" name="bobot[{{ $it->id }}]" value="{{ $it->bobot }}" title="Bobot (%)" class="w-full h-[34px] pl-6 pr-2 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                                    </div>
                                    <div class="col-span-3">
                                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="edit-3" class="w-3.5 h-3.5"></i></div>
                                        <input type="number" step="0.01" name="realisasi[{{ $it->id }}]" value="{{ $it->realisasi }}" class="w-full h-[34px] pl-8 pr-2 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                                    </div>
                                    <div class="col-span-2 text-right font-mono-num text-xs font-bold text-slate-700">{{ $it->skor }} pts</div>
                                </div>
                            @endforeach
                            <div class="pt-3 flex justify-end gap-2">
                                <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan &amp; Sinkron Payroll</span></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
