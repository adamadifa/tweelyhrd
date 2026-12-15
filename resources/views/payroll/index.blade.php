@extends('layouts.app')
@section('titlepage', 'Payroll & Slip Gaji')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ activeTab: '{{ $tab }}', viewMode: 'table' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="file-spreadsheet" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Payroll &amp; Slip Gaji</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Penggajian <strong>Bulanan</strong> (Staff Kantor &amp; CC) dan <strong>Per Shift</strong> (Host Live) · Pembagi harian mengikuti <a href="{{ route('aturan.index', ['tab' => 'kebijakan']) }}" class="font-bold hover:underline" style="color: {{ $themeColor1 }};">Kebijakan Sistem</a>
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Payroll &amp; Slip Gaji</span>
            </nav>
            <div class="flex flex-wrap items-center gap-1.5">
                @if($slips->isNotEmpty())
                    <a href="{{ route('payroll.cetak', ['bulan' => $bulan, 'mode' => $mode]) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition cursor-pointer">
                        <i data-lucide="printer" class="w-3.5 h-3.5 text-rose-600"></i><span>Cetak Rekap</span>
                    </a>
                    <a href="{{ route('payroll.cetak-slip-massal', ['bulan' => $bulan, 'mode' => $mode]) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition cursor-pointer"
                       title="Cetak semua slip gaji sekaligus (4 slip per 1 lembar A4)">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5 text-pink-600"></i><span>Cetak 4 Slip / A4</span>
                    </a>
                @endif
                @if($period && $period->status === 'draft')
                    <form action="{{ route('payroll.finalize', $period) }}" method="POST" class="inline-flex m-0 p-0">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-xs shadow-2xs transition active:scale-95 cursor-pointer">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i><span>Finalisasi Periode</span>
                        </button>
                    </form>
                @elseif($period && $period->status === 'final')
                    <span class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold rounded-lg text-xs">
                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i><span>Periode FINAL</span>
                    </span>
                    <form action="{{ route('payroll.reopen', $period) }}" method="POST" class="inline-flex m-0 p-0">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 h-[34px] px-3 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs transition cursor-pointer" title="Batalkan finalisasi & kembalikan ke Draft">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i><span>Batal Final</span>
                        </button>
                    </form>
                @endif
                <form action="{{ route('payroll.generate') }}" method="POST" class="inline-flex m-0 p-0">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                            style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="cpu" class="w-3.5 h-3.5"></i>
                        <span>Generate Payroll ({{ $bulan }})</span>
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
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Take Home Pay</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_bersih'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">{{ $stats['total_slip'] }} Slip ({{ $bulan }})</span>
                </div>
                <i data-lucide="wallet" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Pendapatan</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_pendapatan'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">Pokok + Tunjangan + Shift + Bonus</span>
                </div>
                <i data-lucide="trending-up" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Potongan</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_potongan'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">Absen, Poin, WH, Kasbon</span>
                </div>
                <i data-lucide="trending-down" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Master Gaji Terisi</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $gajiMaster->count() }} / {{ $karyawanList->count() }}</span>
                    <span class="text-[10px] text-white/60 block">Pembagi: {{ $modePembagi === 'dinamis_tanpa_minggu' ? 'Dinamis (Riil)' : 'Tetap 26 hr' }}</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. TAB SWITCHER + FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80 gap-0.5">
                <button type="button" @click="activeTab = 'slip'"
                        :class="activeTab === 'slip' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                        :style="activeTab === 'slip' ? 'background-color: {{ $themeColor1 }};' : ''"
                        class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer inline-flex items-center gap-1.5">
                    <i data-lucide="receipt" class="w-3.5 h-3.5"></i><span>Daftar Slip Gaji ({{ $bulan }})</span>
                </button>
                <button type="button" @click="activeTab = 'master'"
                        :class="activeTab === 'master' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                        :style="activeTab === 'master' ? 'background-color: {{ $themeColor1 }};' : ''"
                        class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer inline-flex items-center gap-1.5">
                    <i data-lucide="sliders" class="w-3.5 h-3.5"></i><span>Master Gaji Pokok &amp; Tunjangan</span>
                </button>
            </div>

            <div x-show="activeTab === 'slip'" class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
            <button x-show="activeTab === 'master'" type="button" id="btnManageJenisTunjangan"
                    class="h-[32px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs inline-flex items-center gap-1.5 cursor-pointer" style="display: none;">
                <i data-lucide="tags" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i><span>Kelola Jenis Tunjangan</span>
            </button>
        </div>

        <form action="{{ route('payroll.index') }}" method="GET" x-show="activeTab === 'slip'" class="pt-2.5 border-t border-slate-100">
            <input type="hidden" name="tab" value="slip">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                <div class="sm:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="bulan" value="{{ $bulan }}" class="flatpickr-month w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 cursor-pointer focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="sm:col-span-6 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="filter" class="w-3.5 h-3.5"></i></div>
                    <select name="mode" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Mode Penggajian</option>
                        <option value="bulanan" @selected($mode === 'bulanan')>Bulanan (Staff Kantor &amp; Content Creator)</option>
                        <option value="per_shift_host" @selected($mode === 'per_shift_host')>Per Shift (Host Live)</option>
                    </select>
                </div>
                <div class="sm:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-3 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Tampilkan</span>
                    </button>
                    @if($mode || $bulan !== now()->format('Y-m'))
                        <a href="{{ route('payroll.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- TAB 1: SLIP GAJI (CARD LIST VIEW) -->
    <div x-show="activeTab === 'slip' && viewMode === 'list'" class="space-y-2.5">
        @forelse($slips as $s)
            @php
                $nama = $s->karyawan->nama_lengkap ?? '-';
                $initials = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
                $pendapatanItems = $s->items->where('tipe', 'pendapatan')->values();
                $potonganItems = $s->items->where('tipe', 'potongan')->values();
                $pendapatanKotor = $s->gaji_pokok + $s->tunjangan + $s->total_pendapatan_lain;
            @endphp
            <div x-data="{ openDetail: false }" class="bg-white border border-slate-200/80 rounded-xl shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150 overflow-hidden">
                <div class="px-4 py-3 grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Identitas & Mode + Ringkasan Item Chips -->
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex flex-col justify-center gap-1.5 min-w-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-xs border border-slate-200/80 bg-slate-50"
                                 style="color: {{ $themeColor1 }};">
                                {{ $initials ?: 'S' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $nama }}</h3>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $s->mode_gaji === 'per_shift_host' ? 'bg-sky-50 text-sky-700 border border-sky-200/70' : 'bg-slate-100 text-slate-700 border border-slate-200/70' }}">
                                        {{ $s->mode_gaji === 'per_shift_host' ? 'Per Shift' : 'Bulanan' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5 mb-0">
                                    {{ $s->karyawan->jabatan->nama_jabatan ?? '-' }} &bull; {{ $s->karyawan->divisi->nama_divisi ?? '-' }}
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-1">
                            @foreach($pendapatanItems as $pi)
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/60 text-[9.5px] font-semibold" title="{{ $pi->keterangan ?? $pi->nama_item }}">
                                    +{{ $pi->nama_item }}
                                </span>
                            @endforeach
                            @foreach($potonganItems as $pti)
                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200/60 text-[9.5px] font-semibold" title="{{ $pti->keterangan ?? $pti->nama_item }}">
                                    -{{ $pti->nama_item }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Rincian Pendapatan & Potongan -->
                    <div class="lg:col-span-4 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-1 min-w-0">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-500">Pendapatan Kotor ({{ $pendapatanItems->count() }} item)</span>
                            <span class="font-mono-num font-bold text-emerald-600">+Rp {{ number_format($pendapatanKotor, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-500">Total Potongan ({{ $potonganItems->count() }} item)</span>
                            <span class="font-mono-num font-bold text-rose-600">-Rp {{ number_format($s->total_potongan, 0, ',', '.') }}</span>
                        </div>
                        @if($s->penyesuaian_nominal != 0)
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="text-slate-500">Penyesuaian</span>
                                <span class="font-mono-num font-bold {{ $s->penyesuaian_nominal > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $s->penyesuaian_nominal > 0 ? '+' : '' }}Rp {{ number_format($s->penyesuaian_nominal, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Gaji Bersih & KPI -->
                    <div class="lg:col-span-2 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Gaji Bersih</span>
                        <span class="text-sm font-black font-mono-num text-slate-900">Rp {{ number_format($s->gaji_bersih, 0, ',', '.') }}</span>
                        <span class="text-[10.5px] text-slate-500 font-mono-num">KPI: <strong>{{ $s->nilai_kpi ?? '-' }}</strong></span>
                    </div>

                    <!-- Aksi -->
                    <div class="lg:col-span-2 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-between lg:justify-end gap-1.5">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $s->status === 'final' ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-amber-50 text-amber-700 border-amber-200/70' }}">
                            {{ strtoupper($s->status) }}
                        </span>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="openDetail = !openDetail"
                                    class="h-7 px-2 rounded-lg border text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer transition"
                                    :class="openDetail ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200/80'"
                                    title="Lihat Rincian Pendapatan & Potongan">
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-150" :class="openDetail ? 'rotate-180' : ''"></i>
                                <span>Rincian</span>
                            </button>
                            @if($s->status === 'draft')
                                <button type="button" class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditSlip"
                                        data-id="{{ $s->id }}" data-nama="{{ $nama }}"
                                        data-peny="{{ $s->penyesuaian_nominal }}" data-alasan="{{ $s->penyesuaian_alasan }}"
                                        data-kpi="{{ $s->nilai_kpi }}" data-catatan="{{ $s->catatan_evaluasi }}" title="Evaluasi & Penyesuaian">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </button>
                            @endif
                            <a href="{{ route('payroll.pdf', $s) }}" target="_blank" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition" title="Cetak Slip PDF">
                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- EXPANDABLE ITEMIZED BREAKDOWN -->
                <div x-show="openDetail" style="display: none;" class="border-t border-slate-200/80 bg-slate-50/70 px-4 py-3 space-y-3">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                        <!-- Rincian Pendapatan -->
                        <div class="rounded-xl bg-white border border-emerald-200/70 overflow-hidden">
                            <div class="px-3 py-2 bg-emerald-50/80 border-b border-emerald-100 flex items-center justify-between">
                                <span class="text-[11px] font-bold text-emerald-800 flex items-center gap-1.5">
                                    <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                                    <span>Rincian Pendapatan ({{ $pendapatanItems->count() }})</span>
                                </span>
                                <span class="text-xs font-black font-mono-num text-emerald-700">+Rp {{ number_format($pendapatanKotor, 0, ',', '.') }}</span>
                            </div>
                            <div class="divide-y divide-slate-100">
                                @forelse($pendapatanItems as $pi)
                                    <div class="px-3 py-2 flex items-start justify-between gap-3 text-xs">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-slate-800">{{ $pi->nama_item }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono-num text-[9.5px] font-bold">{{ $pi->kode }}</span>
                                            </div>
                                            <div class="text-[10.5px] text-slate-500 mt-0.5">
                                                @if((float)$pi->qty != 1.0)
                                                    <span class="font-mono-num">{{ rtrim(rtrim(number_format((float)$pi->qty, 2, '.', ''), '0'), '.') }} &times; Rp {{ number_format($pi->nominal_satuan, 0, ',', '.') }}</span>
                                                @endif
                                                @if($pi->keterangan)
                                                    <span class="{{ (float)$pi->qty != 1.0 ? 'ml-1.5 text-slate-400' : '' }}">{{ $pi->keterangan }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <span class="font-mono-num font-bold text-emerald-700 shrink-0">+Rp {{ number_format($pi->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <div class="px-3 py-3 text-[11px] text-slate-400 text-center">Tidak ada item pendapatan.</div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Rincian Potongan -->
                        <div class="rounded-xl bg-white border border-rose-200/70 overflow-hidden">
                            <div class="px-3 py-2 bg-rose-50/80 border-b border-rose-100 flex items-center justify-between">
                                <span class="text-[11px] font-bold text-rose-800 flex items-center gap-1.5">
                                    <i data-lucide="trending-down" class="w-3.5 h-3.5"></i>
                                    <span>Rincian Potongan ({{ $potonganItems->count() }})</span>
                                </span>
                                <span class="text-xs font-black font-mono-num text-rose-700">-Rp {{ number_format($s->total_potongan, 0, ',', '.') }}</span>
                            </div>
                            <div class="divide-y divide-slate-100">
                                @forelse($potonganItems as $pti)
                                    <div class="px-3 py-2 flex items-start justify-between gap-3 text-xs">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-slate-800">{{ $pti->nama_item }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-600 font-mono-num text-[9.5px] font-bold">{{ $pti->kode }}</span>
                                            </div>
                                            <div class="text-[10.5px] text-slate-500 mt-0.5">
                                                @if((float)$pti->qty != 1.0)
                                                    <span class="font-mono-num">{{ rtrim(rtrim(number_format((float)$pti->qty, 2, '.', ''), '0'), '.') }} &times; Rp {{ number_format($pti->nominal_satuan, 0, ',', '.') }}</span>
                                                @endif
                                                @if($pti->keterangan)
                                                    <span class="{{ (float)$pti->qty != 1.0 ? 'ml-1.5 text-slate-400' : '' }}">{{ $pti->keterangan }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <span class="font-mono-num font-bold text-rose-600 shrink-0">-Rp {{ number_format($pti->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                @empty
                                    <div class="px-3 py-3 text-[11px] text-slate-400 text-center">Tidak ada potongan pada periode ini.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Kalkulasi & Catatan -->
                    <div class="rounded-xl bg-white border border-slate-200/80 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <div class="flex flex-wrap items-center gap-2 text-slate-600">
                            <span>Pendapatan: <strong class="font-mono-num text-emerald-700">Rp {{ number_format($pendapatanKotor, 0, ',', '.') }}</strong></span>
                            <span class="text-slate-300">|</span>
                            <span>Potongan: <strong class="font-mono-num text-rose-600">-Rp {{ number_format($s->total_potongan, 0, ',', '.') }}</strong></span>
                            @if($s->penyesuaian_nominal != 0)
                                <span class="text-slate-300">|</span>
                                <span>Penyesuaian{{ $s->penyesuaian_alasan ? ' (' . $s->penyesuaian_alasan . ')' : '' }}:
                                    <strong class="font-mono-num {{ $s->penyesuaian_nominal > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ $s->penyesuaian_nominal > 0 ? '+' : '' }}Rp {{ number_format($s->penyesuaian_nominal, 0, ',', '.') }}
                                    </strong>
                                </span>
                            @endif
                            @if($s->catatan_evaluasi)
                                <span class="text-slate-300">|</span>
                                <span class="text-slate-500">Catatan: <em>{{ $s->catatan_evaluasi }}</em></span>
                            @endif
                        </div>
                        <div class="font-bold text-slate-900">
                            Gaji Bersih: <span class="font-mono-num text-sm font-black">Rp {{ number_format($s->gaji_bersih, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="receipt" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada slip gaji periode {{ $bulan }}</h4>
                <p class="text-xs text-slate-400 mt-0.5">Klik <strong>Generate Payroll</strong> di kanan atas untuk menghitung gaji.</p>
            </div>
        @endforelse
    </div>

    <!-- TAB 1: SLIP GAJI (TABLE VIEW PER KATEGORI + KOMPONEN) -->
    <div x-show="activeTab === 'slip' && viewMode === 'table'" class="space-y-4">
        @php
            $hasAnyCategorySlip = $categoryTables->contains(fn ($ct) => $ct['slips']->isNotEmpty());
        @endphp

        @if(!$hasAnyCategorySlip)
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="receipt" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada slip gaji periode {{ $bulan }}</h4>
                <p class="text-xs text-slate-400 mt-0.5">Klik <strong>Generate Payroll</strong> di kanan atas untuk menghitung gaji.</p>
            </div>
        @else
            @foreach($categoryTables as $ct)
                @if($ct['slips']->isNotEmpty())
                    @php
                        $pendCols = $ct['pendapatan_cols'];
                        $potCols = $ct['potongan_cols'];
                        $totalCols = 1 + ($ct['include_gp'] ? 1 : 0) + count($pendCols) + 1 + count($potCols) + 1 + 4;
                        $sumGp = $ct['slips']->sum('gaji_pokok');
                        $sumPendTotal = $ct['slips']->sum(fn ($s) => $s->gaji_pokok + $s->tunjangan + $s->total_pendapatan_lain);
                        $sumPotTotal = $ct['slips']->sum('total_potongan');
                        $sumPeny = $ct['slips']->sum('penyesuaian_nominal');
                        $sumBersih = $ct['slips']->sum('gaji_bersih');
                        $sumByPendKode = [];
                        $sumByPotKode = [];
                        foreach ($ct['slips'] as $sl) {
                            foreach ($sl->items as $it) {
                                $k = $it->kode ?: $it->nama_item;
                                if ($it->tipe === 'pendapatan') {
                                    $sumByPendKode[$k] = ($sumByPendKode[$k] ?? 0) + (int) $it->subtotal;
                                } elseif ($it->tipe === 'potongan') {
                                    $sumByPotKode[$k] = ($sumByPotKode[$k] ?? 0) + (int) $it->subtotal;
                                }
                            }
                        }
                    @endphp
                    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse whitespace-nowrap">
                                <thead>
                                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                                        <th colspan="{{ $totalCols }}" class="px-3.5 py-2.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2">
                                                    <i data-lucide="layers" class="w-3.5 h-3.5 text-white/85"></i>
                                                    <span class="text-xs font-bold">{{ $ct['title'] }}</span>
                                                    <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] font-bold">{{ $ct['badge'] }}</span>
                                                </div>
                                                <div class="flex items-center gap-3 text-[11px] font-mono-num">
                                                    <span class="text-white/85">{{ $ct['slips']->count() }} Karyawan</span>
                                                    <span class="px-2 py-0.5 rounded bg-white/20 font-bold">Total Bersih: Rp {{ number_format($sumBersih, 0, ',', '.') }}</span>
                                                </div>
                                            </div>
                                        </th>
                                    </tr>
                                    <tr class="text-[10.5px] font-bold uppercase tracking-wider text-white/95" style="background-color: {{ $themeColor2 }};">
                                        <th class="py-2 px-3 sticky left-0 z-10 border-r border-white/15" style="background-color: {{ $themeColor2 }};">Karyawan</th>
                                        @if($ct['include_gp'])
                                            <th class="py-2 px-3 text-right bg-emerald-900/20">Gaji Pokok</th>
                                        @endif
                                        @foreach($pendCols as $pKode => $pNama)
                                            <th class="py-2 px-3 text-right bg-emerald-900/20">+ {{ $pNama }}</th>
                                        @endforeach
                                        <th class="py-2 px-3 text-right bg-emerald-900/35 border-r border-white/15">Total Pendapatan</th>
                                        @foreach($potCols as $ptKode => $ptNama)
                                            <th class="py-2 px-3 text-right bg-rose-950/25">- {{ $ptNama }}</th>
                                        @endforeach
                                        <th class="py-2 px-3 text-right bg-rose-950/40 border-r border-white/15">Total Potongan</th>
                                        <th class="py-2 px-3 text-right">Penyesuaian</th>
                                        <th class="py-2 px-3 text-right">Gaji Bersih</th>
                                        <th class="py-2 px-3 text-center">KPI</th>
                                        <th class="py-2 px-3 text-center w-24">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs">
                                    @foreach($ct['slips'] as $s)
                                        @php
                                            $pendMap = $s->items->where('tipe', 'pendapatan')->groupBy(fn ($it) => $it->kode ?: $it->nama_item);
                                            $potMap = $s->items->where('tipe', 'potongan')->groupBy(fn ($it) => $it->kode ?: $it->nama_item);
                                            $pendapatanKotor = $s->gaji_pokok + $s->tunjangan + $s->total_pendapatan_lain;
                                            $detailItemsJson = $s->items->map(fn ($it) => [
                                                'tipe' => $it->tipe,
                                                'kode' => $it->kode,
                                                'nama_item' => $it->nama_item,
                                                'qty' => (float) $it->qty,
                                                'nominal_satuan' => (int) $it->nominal_satuan,
                                                'subtotal' => (int) $it->subtotal,
                                                'keterangan' => $it->keterangan,
                                            ])->values();
                                        @endphp
                                        <tr class="hover:bg-slate-50/80 transition">
                                            <td class="py-2 px-3 font-semibold text-slate-800 sticky left-0 z-10 bg-white border-r border-slate-100">
                                                <div class="flex items-center gap-1.5">
                                                    <span>{{ $s->karyawan->nama_lengkap ?? '-' }}</span>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $s->status === 'final' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                                        {{ strtoupper($s->status) }}
                                                    </span>
                                                </div>
                                                <span class="text-[10px] text-slate-400 block">{{ $s->karyawan->jabatan->nama_jabatan ?? '-' }} · {{ $s->karyawan->divisi->nama_divisi ?? '-' }}</span>
                                            </td>

                                            @if($ct['include_gp'])
                                                <td class="py-2 px-3 text-right font-mono-num text-slate-800">
                                                    @if($s->gaji_pokok > 0)
                                                        <button type="button" class="btnKomponenDetail hover:underline cursor-pointer text-right"
                                                                data-url="{{ route('payroll.slip.komponen-detail', $s) }}" data-kode="GAJI-POKOK">
                                                            Rp {{ number_format($s->gaji_pokok, 0, ',', '.') }}
                                                        </button>
                                                    @else
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </td>
                                            @endif

                                            @foreach($pendCols as $pKode => $pNama)
                                                @php
                                                    $rows = $pendMap->get($pKode, collect());
                                                    $val = (int) $rows->sum('subtotal');
                                                    $ket = $rows->pluck('keterangan')->filter()->implode(', ');
                                                @endphp
                                                <td class="py-2 px-3 text-right font-mono-num {{ $val > 0 ? 'text-emerald-700 font-semibold' : 'text-slate-300' }}" title="{{ $ket }}">
                                                    @if($val > 0)
                                                        <button type="button" class="btnKomponenDetail hover:underline cursor-pointer text-right block ml-auto"
                                                                data-url="{{ route('payroll.slip.komponen-detail', $s) }}" data-kode="{{ $pKode }}">
                                                            <div>Rp {{ number_format($val, 0, ',', '.') }}</div>
                                                            @if($ket)
                                                                <div class="text-[9.5px] font-sans font-normal text-slate-400 truncate max-w-[140px] ml-auto">{{ $ket }}</div>
                                                            @endif
                                                        </button>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            @endforeach

                                            <td class="py-2 px-3 text-right font-mono-num font-bold text-emerald-700 bg-emerald-50/40 border-r border-slate-100">
                                                Rp {{ number_format($pendapatanKotor, 0, ',', '.') }}
                                            </td>

                                            @foreach($potCols as $ptKode => $ptNama)
                                                @php
                                                    $rows = $potMap->get($ptKode, collect());
                                                    $val = (int) $rows->sum('subtotal');
                                                    $ket = $rows->pluck('keterangan')->filter()->implode(', ');
                                                @endphp
                                                <td class="py-2 px-3 text-right font-mono-num {{ $val > 0 ? 'text-rose-600 font-semibold' : 'text-slate-300' }}" title="{{ $ket }}">
                                                    @if($val > 0)
                                                        <button type="button" class="btnKomponenDetail hover:underline cursor-pointer text-right block ml-auto"
                                                                data-url="{{ route('payroll.slip.komponen-detail', $s) }}" data-kode="{{ $ptKode }}">
                                                            <div>-Rp {{ number_format($val, 0, ',', '.') }}</div>
                                                            @if($ket)
                                                                <div class="text-[9.5px] font-sans font-normal text-rose-400 truncate max-w-[160px] ml-auto">{{ $ket }}</div>
                                                            @endif
                                                        </button>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            @endforeach

                                            <td class="py-2 px-3 text-right font-mono-num font-bold text-rose-600 bg-rose-50/40 border-r border-slate-100">
                                                -Rp {{ number_format($s->total_potongan, 0, ',', '.') }}
                                            </td>

                                            <td class="py-2 px-3 text-right font-mono-num {{ $s->penyesuaian_nominal < 0 ? 'text-rose-600' : ($s->penyesuaian_nominal > 0 ? 'text-emerald-600' : 'text-slate-400') }}" title="{{ $s->penyesuaian_alasan }}">
                                                {{ $s->penyesuaian_nominal >= 0 ? '+' : '' }}Rp {{ number_format($s->penyesuaian_nominal, 0, ',', '.') }}
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono-num font-black text-slate-900">
                                                Rp {{ number_format($s->gaji_bersih, 0, ',', '.') }}
                                            </td>
                                            <td class="py-2 px-3 text-center font-mono-num font-bold">{{ $s->nilai_kpi ?? '-' }}</td>
                                            <td class="py-2 px-3">
                                                <div class="flex items-center justify-center gap-1">
                                                    <button type="button" class="w-6 h-6 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-600 flex items-center justify-center cursor-pointer btnDetailSlip"
                                                            title="Detail Rincian Gaji & Potongan"
                                                            data-nama="{{ $s->karyawan->nama_lengkap ?? '-' }}"
                                                            data-jabatan="{{ ($s->karyawan->jabatan->nama_jabatan ?? '-') . ' · ' . ($s->karyawan->divisi->nama_divisi ?? '-') }}"
                                                            data-mode="{{ $s->mode_gaji === 'per_shift_host' ? 'Per Shift' : 'Bulanan' }}"
                                                            data-pendapatan-kotor="{{ $pendapatanKotor }}"
                                                            data-potongan-total="{{ $s->total_potongan }}"
                                                            data-peny="{{ $s->penyesuaian_nominal }}"
                                                            data-alasan="{{ $s->penyesuaian_alasan }}"
                                                            data-bersih="{{ $s->gaji_bersih }}"
                                                            data-catatan="{{ $s->catatan_evaluasi }}"
                                                            data-pdf="{{ route('payroll.pdf', $s) }}"
                                                            data-items='@json($detailItemsJson)'>
                                                        <i data-lucide="eye" class="w-3 h-3"></i>
                                                    </button>
                                                    @if($s->status === 'draft')
                                                        <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditSlip"
                                                                data-id="{{ $s->id }}" data-nama="{{ $s->karyawan->nama_lengkap ?? '-' }}"
                                                                data-peny="{{ $s->penyesuaian_nominal }}" data-alasan="{{ $s->penyesuaian_alasan }}"
                                                                data-kpi="{{ $s->nilai_kpi }}" data-catatan="{{ $s->catatan_evaluasi }}" title="Evaluasi & Penyesuaian">
                                                            <i data-lucide="pencil" class="w-3 h-3"></i>
                                                        </button>
                                                    @endif
                                                    <a href="{{ route('payroll.pdf', $s) }}" target="_blank" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center" title="Cetak Slip PDF">
                                                        <i data-lucide="printer" class="w-3 h-3"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="bg-slate-50 border-t border-slate-200/80 text-xs font-bold">
                                        <td class="py-2.5 px-3 sticky left-0 z-10 bg-slate-50 border-r border-slate-200/80 text-slate-700 uppercase text-[10.5px]">
                                            Total {{ $ct['title'] }}
                                        </td>
                                        @if($ct['include_gp'])
                                            <td class="py-2.5 px-3 text-right font-mono-num text-slate-900">Rp {{ number_format($sumGp, 0, ',', '.') }}</td>
                                        @endif
                                        @foreach($pendCols as $pKode => $pNama)
                                            <td class="py-2.5 px-3 text-right font-mono-num text-emerald-700">Rp {{ number_format($sumByPendKode[$pKode] ?? 0, 0, ',', '.') }}</td>
                                        @endforeach
                                        <td class="py-2.5 px-3 text-right font-mono-num text-emerald-800 bg-emerald-50/70 border-r border-slate-200/70">Rp {{ number_format($sumPendTotal, 0, ',', '.') }}</td>
                                        @foreach($potCols as $ptKode => $ptNama)
                                            <td class="py-2.5 px-3 text-right font-mono-num text-rose-600">-Rp {{ number_format($sumByPotKode[$ptKode] ?? 0, 0, ',', '.') }}</td>
                                        @endforeach
                                        <td class="py-2.5 px-3 text-right font-mono-num text-rose-700 bg-rose-50/70 border-r border-slate-200/70">-Rp {{ number_format($sumPotTotal, 0, ',', '.') }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono-num text-slate-700">{{ $sumPeny >= 0 ? '+' : '' }}Rp {{ number_format($sumPeny, 0, ',', '.') }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono-num font-black text-slate-900">Rp {{ number_format($sumBersih, 0, ',', '.') }}</td>
                                        <td colspan="2" class="py-2.5 px-3"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                @endif
            @endforeach
        @endif
    </div>

    <!-- TAB 2: MASTER GAJI POKOK & TUNJANGAN -->
    <div x-show="activeTab === 'master'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="6" class="px-3.5 py-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="sliders" class="w-3.5 h-3.5"></i> Komponen Gaji Bulanan Karyawan</span>
                                <span class="text-[11px] text-white/80">Pembagi harian &amp; basis potongan diatur terpusat di Pengaturan Kebijakan Sistem</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Karyawan</th>
                        <th class="py-2 px-3">Kategori Kerja</th>
                        <th class="py-2 px-3 text-right">Gaji Pokok</th>
                        <th class="py-2 px-3">Rincian Tunjangan</th>
                        <th class="py-2 px-3 text-right">Total Tunjangan</th>
                        <th class="py-2 px-3 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($karyawanList as $k)
                        @php
                            $gk = $gajiMaster->get($k->id);
                            $katItem = $kategoriMap->get($k->kategori_kerja);
                            $tunjItems = ($gajiTunjanganMap->get($k->id) ?? collect())->filter(fn ($it) => $it->masterTunjangan?->is_aktif && $it->nominal > 0);
                            $tunjMapJson = ($gajiTunjanganMap->get($k->id) ?? collect())->pluck('nominal', 'master_tunjangan_id');
                            $totalTunj = $tunjItems->isNotEmpty() ? $tunjItems->sum('nominal') : (($gk->tunjangan_jabatan ?? 0) + ($gk->tunjangan_lain ?? 0));
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $k->nama_lengkap }} <span class="text-[10.5px] font-mono-num text-slate-400">({{ $k->nik }})</span></td>
                            <td class="py-1.5 px-3">
                                <span class="px-2 py-0.5 rounded-md border text-[10.5px] font-bold {{ $katItem?->badgeClasses() ?? 'bg-slate-100 text-slate-700 border-slate-200/70' }}">
                                    {{ $katItem?->nama_kategori ?? str_replace('_', ' ', ucfirst($k->kategori_kerja)) }}
                                </span>
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-slate-900">Rp {{ number_format($gk->gaji_pokok ?? 0, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 whitespace-normal max-w-xs">
                                @forelse($tunjItems as $ti)
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10.5px] font-semibold mr-1 mb-0.5">
                                        {{ $ti->masterTunjangan->nama_tunjangan }}: <strong class="font-mono-num">{{ number_format($ti->nominal, 0, ',', '.') }}</strong>
                                    </span>
                                @empty
                                    <span class="text-slate-400 text-[11px]">-</span>
                                @endforelse
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-emerald-700">Rp {{ number_format($totalTunj, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <button type="button" class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 inline-flex items-center justify-center cursor-pointer btnEditGaji"
                                        data-kid="{{ $k->id }}" data-nama="{{ $k->nama_lengkap }}"
                                        data-gp="{{ $gk->gaji_pokok ?? 0 }}"
                                        data-tunj='@json($tunjMapJson)' title="Atur Gaji">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL EDIT SLIP (EVALUASI & PENYESUAIAN) -->
<div class="modal fade" id="modalEditSlip" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="receipt" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalSlipTitle">Evaluasi &amp; Penyesuaian Slip</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Atur penyesuaian nominal, nilai KPI, dan catatan evaluasi</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="" method="POST" id="formEditSlip" class="space-y-3 v2-validate" novalidate>
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Penyesuaian (+/- Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="penyesuaian_nominal" id="sl_peny" data-allow-negative="1" data-required="Wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nilai KPI</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i></div>
                            <input type="number" step="0.01" name="nilai_kpi" id="sl_kpi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Alasan Penyesuaian (Wajib jika nominal ≠ 0)</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="penyesuaian_alasan" id="sl_alasan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200" placeholder="Misal: koreksi lembur / bonus khusus"></div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Catatan Evaluasi</label>
                        <div class="relative"><div class="absolute top-2.5 left-0 pl-2.5 flex items-start pointer-events-none text-slate-400 z-10"><i data-lucide="message-square" class="w-3.5 h-3.5"></i></div>
                        <textarea name="catatan_evaluasi" id="sl_catatan" rows="3" class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-200" placeholder="Catatan evaluasi kinerja periode ini..."></textarea></div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL MASTER GAJI KARYAWAN -->
<div class="modal fade" id="modalMasterGaji" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="banknote" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalGajiTitle">Atur Komponen Gaji</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Gaji pokok &amp; tunjangan bulanan karyawan</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('payroll.gaji.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="karyawan_id" id="gk_kid">
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Gaji Pokok (Rp) <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="gaji_pokok" id="gk_gp" data-required="Wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($masterTunjangan->where('is_aktif', true) as $mt)
                            <div class="field-group">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ $mt->nama_tunjangan }} (Rp)</label>
                                <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="award" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tunjangan[{{ $mt->id }}]" data-mt-id="{{ $mt->id }}" data-default="{{ $mt->nominal_default }}" value="0" class="money gk-tunj-input w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- MODAL KELOLA JENIS TUNJANGAN -->
<div class="modal fade" id="modalJenisTunjangan" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="tags" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Kelola Jenis Tunjangan</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Tambah, edit, atau nonaktifkan komponen tunjangan gaji</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white space-y-4">
                <form action="{{ route('payroll.tunjangan.store') }}" method="POST" id="formJenisTunjangan" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="mtMethod" value="POST">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="kode" id="mt_kode" data-required="Kode wajib diisi" placeholder="TUNJ-TRANS" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num uppercase font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nominal Default (Rp)</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nominal_default" id="mt_nominal" value="0" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Tunjangan <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tag" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_tunjangan" id="mt_nama" data-required="Nama wajib diisi" placeholder="Contoh: Tunjangan Transportasi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" id="btnResetMt" class="hidden h-[34px] px-3.5 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer">Batal Edit</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span id="btnMtLabel">Tambah Tunjangan</span>
                        </button>
                    </div>
                </form>

                <div class="border-t border-slate-100 pt-3 divide-y divide-slate-100 max-h-60 overflow-y-auto">
                    @foreach($masterTunjangan as $mtItem)
                        <div class="py-2 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-slate-800">{{ $mtItem->nama_tunjangan }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono-num text-[10px]">{{ $mtItem->kode }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400 font-mono-num">Default: Rp {{ number_format($mtItem->nominal_default, 0, ',', '.') }}</div>
                            </div>
                            <div class="flex items-center gap-1">
                                <form action="{{ route('aturan.toggle', ['tunjangan', $mtItem->id]) }}" method="POST" class="inline-flex m-0 p-0">@csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-bold cursor-pointer {{ $mtItem->is_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $mtItem->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                                <button type="button" class="w-6 h-6 rounded bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditMt"
                                        data-id="{{ $mtItem->id }}" data-kode="{{ $mtItem->kode }}" data-nama="{{ $mtItem->nama_tunjangan }}" data-nominal="{{ $mtItem->nominal_default }}" title="Edit">
                                    <i data-lucide="pencil" class="w-3 h-3"></i>
                                </button>
                                <form action="{{ route('payroll.tunjangan.destroy', $mtItem) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                    <button type="submit" class="w-6 h-6 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL RINCIAN SLIP GAJI -->
<div class="modal fade" id="modalDetailSlip" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 text-white flex items-center justify-between"
                 style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <div>
                    <h5 class="modal-title text-sm font-bold mb-0" id="detailSlipNama">Rincian Slip Gaji</h5>
                    <p class="text-[11px] text-white/80 mb-0" id="detailSlipMeta"></p>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-white/80 hover:bg-white/20 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="modal-body p-5 bg-slate-50/70 space-y-4">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="rounded-xl bg-white border border-emerald-200/70 overflow-hidden">
                        <div class="px-3.5 py-2.5 bg-emerald-50/90 border-b border-emerald-100 flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-800">Rincian Pendapatan</span>
                            <span class="text-xs font-black font-mono-num text-emerald-700" id="detailPendapatanTotal">Rp 0</span>
                        </div>
                        <div class="divide-y divide-slate-100" id="detailPendapatanList"></div>
                    </div>
                    <div class="rounded-xl bg-white border border-rose-200/70 overflow-hidden">
                        <div class="px-3.5 py-2.5 bg-rose-50/90 border-b border-rose-100 flex items-center justify-between">
                            <span class="text-xs font-bold text-rose-800">Rincian Potongan</span>
                            <span class="text-xs font-black font-mono-num text-rose-700" id="detailPotonganTotal">Rp 0</span>
                        </div>
                        <div class="divide-y divide-slate-100" id="detailPotonganList"></div>
                    </div>
                </div>
                <div class="rounded-xl bg-white border border-slate-200/80 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="text-slate-600 space-y-0.5" id="detailRingkasanExtra"></div>
                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Gaji Bersih</span>
                            <span class="text-base font-black font-mono-num text-slate-900" id="detailGajiBersih">Rp 0</span>
                        </div>
                        <a href="#" target="_blank" id="detailSlipPdf" class="h-[34px] px-3.5 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5" style="background-color: {{ $themeColor1 }};">
                            <i data-lucide="printer" class="w-3.5 h-3.5"></i><span>Cetak PDF</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL KOMPONEN PAYROLL (CLICKABLE CELL) -->
<div class="modal fade" id="modalDetailKomponenPayroll" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 text-white flex items-center justify-between"
                 style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <div>
                    <h5 class="modal-title text-sm font-bold mb-0" id="kompDetailTitle">Detail Komponen</h5>
                    <p class="text-[11px] text-white/80 mb-0" id="kompDetailSubtitle"></p>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-white/80 hover:bg-white/20 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="modal-body p-4 bg-white space-y-3 max-h-[70vh] overflow-y-auto">
                <div id="kompDetailSummary" class="hidden rounded-lg bg-slate-50 border border-slate-200/80 px-3 py-2 text-[11px] text-slate-600 font-medium"></div>
                <div id="kompDetailBody"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $(document).on('click', '.btnKomponenDetail', function () {
        const url = $(this).data('url');
        const kode = $(this).data('kode');
        const modalEl = document.getElementById('modalDetailKomponenPayroll');
        $('#kompDetailTitle').text('Memuat detail...');
        $('#kompDetailSubtitle').text('');
        $('#kompDetailSummary').addClass('hidden').text('');
        $('#kompDetailBody').html('<div class="py-8 text-center text-xs text-slate-400">Mengambil rincian perhitungan...</div>');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        $.getJSON(url, { kode: kode })
            .done(function (res) {
                $('#kompDetailTitle').text(res.title || 'Detail Komponen');
                $('#kompDetailSubtitle').text(res.subtitle || '');
                if (res.summary) {
                    $('#kompDetailSummary').removeClass('hidden').text(res.summary);
                }
                const cols = res.columns || [];
                const rows = res.rows || [];
                if (!rows.length) {
                    $('#kompDetailBody').html('<div class="py-6 text-center text-xs text-slate-400">Tidak ada rincian data untuk komponen ini.</div>');
                    return;
                }
                let html = '<div class="overflow-x-auto rounded-xl border border-slate-200/80"><table class="w-full text-left border-collapse text-xs"><thead><tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase text-slate-500">';
                cols.forEach(function (c) {
                    html += '<th class="py-2 px-3">' + $('<div>').text(c).html() + '</th>';
                });
                html += '</tr></thead><tbody class="divide-y divide-slate-100">';
                rows.forEach(function (row) {
                    html += '<tr class="hover:bg-slate-50/70">';
                    row.forEach(function (cell, idx) {
                        const isLast = idx === row.length - 1;
                        html += '<td class="py-2 px-3 ' + (isLast ? 'font-mono-num font-bold text-slate-900' : 'text-slate-700') + '">' + $('<div>').text(cell).html() + '</td>';
                    });
                    html += '</tr>';
                });
                html += '</tbody></table></div>';
                $('#kompDetailBody').html(html);
            })
            .fail(function () {
                $('#kompDetailBody').html('<div class="py-6 text-center text-xs text-rose-600">Gagal memuat detail komponen.</div>');
            });
    });

    function resetMtForm() {
        $('#formJenisTunjangan').attr('action', '{{ route('payroll.tunjangan.store') }}');
        $('#mtMethod').val('POST');
        $('#mt_kode, #mt_nama').val('');
        window.setMoneyVal('#mt_nominal', 0);
        $('#btnMtLabel').text('Tambah Tunjangan');
        $('#btnResetMt').addClass('hidden');
    }
    $('#btnManageJenisTunjangan').on('click', function () {
        resetMtForm();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalJenisTunjangan'), { backdrop: 'static', keyboard: false }).show();
    });
    $('#btnResetMt').on('click', resetMtForm);
    $(document).on('click', '.btnEditMt', function () {
        const d = $(this).data();
        $('#formJenisTunjangan').attr('action', '/payroll/tunjangan/' + d.id);
        $('#mtMethod').val('PUT');
        $('#mt_kode').val(d.kode);
        $('#mt_nama').val(d.nama);
        window.setMoneyVal('#mt_nominal', d.nominal);
        $('#btnMtLabel').text('Simpan Perubahan');
        $('#btnResetMt').removeClass('hidden');
    });

    function fmtRpId(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    function renderSlipItems(items, isPotongan) {
        if (!items.length) {
            return '<div class="px-3.5 py-4 text-[11px] text-slate-400 text-center">'
                + (isPotongan ? 'Tidak ada potongan pada periode ini.' : 'Tidak ada item pendapatan.')
                + '</div>';
        }
        return items.map(function (it) {
            const qtyLine = it.qty !== 1 ? '<span class="font-mono-num">' + it.qty + ' &times; ' + fmtRpId(it.nominal_satuan) + '</span>' : '';
            const ketLine = it.keterangan ? '<span class="' + (qtyLine ? 'ml-1.5 text-slate-400' : '') + '">' + $('<div>').text(it.keterangan).html() + '</span>' : '';
            const subColor = isPotongan ? 'text-rose-600' : 'text-emerald-700';
            const prefix = isPotongan ? '-' : '+';
            const badgeCls = isPotongan ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500';
            return '<div class="px-3.5 py-2.5 flex items-start justify-between gap-3 text-xs">'
                + '<div class="min-w-0">'
                + '<div class="flex items-center gap-1.5 flex-wrap">'
                + '<span class="font-bold text-slate-800">' + $('<div>').text(it.nama_item).html() + '</span>'
                + '<span class="px-1.5 py-0.5 rounded ' + badgeCls + ' font-mono-num text-[9.5px] font-bold">' + $('<div>').text(it.kode || '').html() + '</span>'
                + '</div>'
                + ((qtyLine || ketLine) ? '<div class="text-[10.5px] text-slate-500 mt-0.5">' + qtyLine + ketLine + '</div>' : '')
                + '</div>'
                + '<span class="font-mono-num font-bold ' + subColor + ' shrink-0">' + prefix + fmtRpId(it.subtotal) + '</span>'
                + '</div>';
        }).join('');
    }

    $(document).on('click', '.btnDetailSlip', function () {
        const btn = $(this);
        const items = btn.data('items') || [];
        const pendItems = items.filter(i => i.tipe === 'pendapatan');
        const potItems = items.filter(i => i.tipe === 'potongan');

        $('#detailSlipNama').text('Rincian Slip: ' + btn.data('nama'));
        $('#detailSlipMeta').text(btn.data('jabatan') + ' • ' + btn.data('mode'));
        $('#detailPendapatanTotal').text('+' + fmtRpId(btn.data('pendapatanKotor')));
        $('#detailPotonganTotal').text('-' + fmtRpId(btn.data('potonganTotal')));
        $('#detailPendapatanList').html(renderSlipItems(pendItems, false));
        $('#detailPotonganList').html(renderSlipItems(potItems, true));

        const peny = Number(btn.data('peny') || 0);
        const alasan = btn.data('alasan') || '';
        const catatan = btn.data('catatan') || '';
        let extra = '';
        if (peny !== 0) {
            extra += '<div>Penyesuaian' + (alasan ? ' (' + $('<div>').text(alasan).html() + ')' : '') + ': <strong class="font-mono-num">' + (peny > 0 ? '+' : '') + fmtRpId(peny) + '</strong></div>';
        }
        if (catatan) {
            extra += '<div>Catatan: <em>' + $('<div>').text(catatan).html() + '</em></div>';
        }
        if (!extra) {
            extra = '<div class="text-slate-400">Tidak ada penyesuaian manual atau catatan evaluasi.</div>';
        }
        $('#detailRingkasanExtra').html(extra);
        $('#detailGajiBersih').text(fmtRpId(btn.data('bersih')));
        $('#detailSlipPdf').attr('href', btn.data('pdf'));

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailSlip')).show();
    });

    $(document).on('click', '.btnEditSlip', function () {
        const d = $(this).data();
        $('#modalSlipTitle').text('Evaluasi Slip: ' + d.nama);
        $('#formEditSlip').attr('action', '/payroll/slip/' + d.id);
        window.setMoneyVal('#sl_peny', d.peny);
        $('#sl_alasan').val(d.alasan);
        $('#sl_kpi').val(d.kpi);
        $('#sl_catatan').val(d.catatan);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSlip'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '.btnEditGaji', function () {
        const d = $(this).data();
        const tunj = d.tunj || {};
        $('#modalGajiTitle').text('Atur Gaji: ' + d.nama);
        $('#gk_kid').val(d.kid);
        window.setMoneyVal('#gk_gp', d.gp);
        $('.gk-tunj-input').each(function () {
            const mtId = $(this).data('mt-id');
            const val = tunj[mtId] !== undefined ? tunj[mtId] : ($(this).data('default') || 0);
            window.setMoneyVal(this, val);
        });
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalMasterGaji'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
