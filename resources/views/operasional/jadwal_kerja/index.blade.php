@extends('layouts.app')
@section('titlepage', 'Jadwal Kerja Karyawan')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ activeTab: '{{ $tab }}' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="calendar-clock" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Jadwal Kerja Karyawan</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Atur jadwal per hari (Senin–Minggu) atau override per tanggal. Prioritas sistem: Override Tanggal &gt; Jadwal Mingguan &gt; Default Kategori.</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Operasional</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Jadwal Kerja</span>
            </nav>
            <div class="flex items-center gap-2">
                @can('master.jam_kerja')
                <a href="{{ route('jam-kerja.index') }}"
                   class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs transition">
                    <i data-lucide="clock" class="w-3.5 h-3.5"></i><span>Master Jam Kerja</span>
                </a>
                @endcan
                <button type="button" id="btnAddOverrideTanggal"
                        @click="activeTab = 'tanggal'"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i><span>Tambah Override Tanggal</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. TABS SWITCHER -->
    <div class="inline-flex items-center gap-1 p-1 bg-white border border-slate-200/80 rounded-xl shadow-2xs">
        <button type="button" @click="activeTab = 'mingguan'"
                :class="activeTab === 'mingguan' ? 'text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'"
                :style="activeTab === 'mingguan' ? 'background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});' : ''"
                class="h-[32px] px-4 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="calendar-range" class="w-3.5 h-3.5"></i>
            <span>Jadwal Per Hari (Senin–Minggu)</span>
        </button>
        <button type="button" @click="activeTab = 'tanggal'"
                :class="activeTab === 'tanggal' ? 'text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'"
                :style="activeTab === 'tanggal' ? 'background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});' : ''"
                class="h-[32px] px-4 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="calendar-check-2" class="w-3.5 h-3.5"></i>
            <span>Override Per Tanggal</span>
            @if($tanggalOverrides->count() > 0)
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono"
                      :class="activeTab === 'tanggal' ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-700'">
                    {{ $tanggalOverrides->count() }}
                </span>
            @endif
        </button>
    </div>

    <!-- TAB 1: MATRIKS MINGGUAN (ROSTERBOARD QUICK-STAMP) -->
    @php
        $shiftPalette = [
            ['dot' => '#0284c7', 'cell' => 'bg-sky-50 border-sky-200 text-sky-900 hover:bg-sky-100', 'pill' => 'border-sky-200 bg-white text-sky-800 hover:bg-sky-50', 'active' => 'bg-sky-600 border-sky-600 text-white shadow-xs'],
            ['dot' => '#6366f1', 'cell' => 'bg-indigo-50 border-indigo-200 text-indigo-900 hover:bg-indigo-100', 'pill' => 'border-indigo-200 bg-white text-indigo-800 hover:bg-indigo-50', 'active' => 'bg-indigo-600 border-indigo-600 text-white shadow-xs'],
            ['dot' => '#059669', 'cell' => 'bg-emerald-50 border-emerald-200 text-emerald-900 hover:bg-emerald-100', 'pill' => 'border-emerald-200 bg-white text-emerald-800 hover:bg-emerald-50', 'active' => 'bg-emerald-600 border-emerald-600 text-white shadow-xs'],
            ['dot' => '#d97706', 'cell' => 'bg-amber-50 border-amber-200 text-amber-900 hover:bg-amber-100', 'pill' => 'border-amber-200 bg-white text-amber-800 hover:bg-amber-50', 'active' => 'bg-amber-600 border-amber-600 text-white shadow-xs'],
            ['dot' => '#7c3aed', 'cell' => 'bg-violet-50 border-violet-200 text-violet-900 hover:bg-violet-100', 'pill' => 'border-violet-200 bg-white text-violet-800 hover:bg-violet-50', 'active' => 'bg-violet-600 border-violet-600 text-white shadow-xs'],
            ['dot' => '#0d9488', 'cell' => 'bg-teal-50 border-teal-200 text-teal-900 hover:bg-teal-100', 'pill' => 'border-teal-200 bg-white text-teal-800 hover:bg-teal-50', 'active' => 'bg-teal-600 border-teal-600 text-white shadow-xs'],
        ];
        $shiftColorMap = [];
        foreach ($jamKerjaList->values() as $idx => $jk) {
            $shiftColorMap[(string) $jk->id] = $shiftPalette[$idx % count($shiftPalette)];
        }
    @endphp
    <div x-show="activeTab === 'mingguan'" x-cloak class="space-y-3">
        <!-- Quick-Stamp Palette Bar (seperti Rosterboard) -->
        <div class="rounded-xl bg-white border border-slate-200/80 px-3.5 py-2.5 shadow-2xs flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5" id="quickStampBar">
                <span class="text-[11px] font-bold text-slate-500 mr-1">Klik Cepat:</span>
                <button type="button"
                        class="btn-quick-stamp inline-flex items-center gap-1.5 h-[30px] px-3 rounded-lg border text-xs font-bold transition cursor-pointer bg-slate-900 border-slate-900 text-white shadow-xs"
                        data-stamp-mode="modal" data-stamp-jk-id="">
                    <i data-lucide="mouse-pointer-click" class="w-3.5 h-3.5"></i>
                    <span>Normal (Modal)</span>
                </button>
                @foreach($jamKerjaList as $jk)
                    @php $pal = $shiftColorMap[(string) $jk->id]; @endphp
                    <button type="button"
                            class="btn-quick-stamp inline-flex items-center gap-1.5 h-[30px] px-3 rounded-lg border text-xs font-bold transition cursor-pointer {{ $pal['pill'] }}"
                            data-stamp-mode="shift"
                            data-stamp-jk-id="{{ $jk->id }}"
                            data-pill-idle="{{ $pal['pill'] }}"
                            data-pill-active="{{ $pal['active'] }}">
                        <span class="w-2 h-2 rounded-full shrink-0 stamp-dot" style="background-color: {{ $pal['dot'] }};"></span>
                        <span>{{ $jk->nama }}</span>
                        <span class="font-mono-num text-[10px] opacity-75">({{ substr($jk->jam_masuk, 0, 5) }}–{{ substr($jk->jam_pulang, 0, 5) }})</span>
                    </button>
                @endforeach
                <button type="button"
                        class="btn-quick-stamp inline-flex items-center gap-1.5 h-[30px] px-3 rounded-lg border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 text-xs font-bold transition cursor-pointer"
                        data-stamp-mode="libur"
                        data-stamp-jk-id=""
                        data-pill-idle="border-rose-200 bg-white text-rose-700 hover:bg-rose-50"
                        data-pill-active="bg-rose-600 border-rose-600 text-white shadow-xs">
                    <i data-lucide="coffee" class="w-3.5 h-3.5"></i>
                    <span>Libur</span>
                </button>
                <button type="button"
                        class="btn-quick-stamp inline-flex items-center gap-1.5 h-[30px] px-3 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold transition cursor-pointer"
                        data-stamp-mode="default"
                        data-stamp-jk-id=""
                        data-pill-idle="border-slate-200 bg-white text-slate-600 hover:bg-slate-50"
                        data-pill-active="bg-slate-700 border-slate-700 text-white shadow-xs">
                    <i data-lucide="eraser" class="w-3.5 h-3.5"></i>
                    <span>Reset Default</span>
                </button>
            </div>
            <div class="text-[11px] text-slate-400 hidden xl:block">Pilih badge shift lalu klik langsung sel hari untuk menempel jadwal.</div>
        </div>

        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse whitespace-nowrap">
                    <thead>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-white/95" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <th class="py-2.5 px-4 min-w-[210px] sticky left-0 z-10 border-r border-white/15" style="background-color: {{ $themeColor1 }};">Karyawan</th>
                            @foreach($hariLabels as $hariKe => $hariNama)
                                <th class="py-2.5 px-2.5 text-center min-w-[128px] {{ $hariKe === 7 ? 'bg-black/10' : '' }}">{{ $hariNama }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($karyawanList as $kar)
                            @php
                                $karMap = $weeklyMap->get($kar->id, collect());
                                $initials = collect(explode(' ', trim($kar->nama_lengkap)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))
                                    ->implode('') ?: 'K';
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-2 px-4 sticky left-0 bg-white z-10 border-r border-slate-100">
                                    <div class="flex items-center gap-2.5">
                                        @if($kar->foto)
                                            <img src="{{ asset('storage/' . $kar->foto) }}" alt="{{ $kar->nama_lengkap }}"
                                                 class="w-8 h-8 rounded-lg object-cover border border-slate-200 shrink-0 shadow-2xs">
                                        @else
                                            <div class="w-8 h-8 rounded-lg flex items-center justify-center font-extrabold text-[11px] tracking-tight border border-slate-200/80 bg-slate-50 shrink-0 shadow-2xs"
                                                 style="color: {{ $themeColor1 }};">
                                                {{ $initials }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 truncate">{{ $kar->nama_lengkap }}</div>
                                            <div class="text-[10px] text-slate-400 truncate">
                                                {{ $kar->jabatan?->nama_jabatan ?? $kar->kategori_label }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                @foreach($hariLabels as $hariKe => $hariNama)
                                    @php
                                        $item = $karMap->get($hariKe);
                                        $cellMode = 'default';
                                        $cellJkId = '';
                                        if ($item) {
                                            $cellMode = $item->is_libur ? 'libur' : 'shift';
                                            $cellJkId = (string) ($item->jam_kerja_id ?? '');
                                        }
                                        $cellColorClass = match ($cellMode) {
                                            'libur' => 'bg-rose-50 border-rose-200 text-rose-700 hover:bg-rose-100',
                                            'shift' => $shiftColorMap[$cellJkId]['cell'] ?? 'bg-sky-50 border-sky-200 text-sky-900 hover:bg-sky-100',
                                            default => 'bg-slate-50/50 border-dashed border-slate-200 text-slate-400 hover:bg-slate-100 hover:text-slate-600',
                                        };
                                    @endphp
                                    <td class="py-2 px-2 text-center {{ $hariKe === 7 ? 'bg-rose-50/25' : '' }}">
                                        <button type="button"
                                                class="btn-cell-mingguan w-full rounded-lg border px-2 py-1.5 text-center transition cursor-pointer {{ $cellColorClass }}"
                                                data-karyawan-id="{{ $kar->id }}"
                                                data-karyawan-nama="{{ $kar->nama_lengkap }}"
                                                data-hari-ke="{{ $hariKe }}"
                                                data-hari-nama="{{ $hariNama }}"
                                                data-mode="{{ $cellMode }}"
                                                data-jam-kerja-id="{{ $cellJkId }}">
                                            @if($cellMode === 'libur')
                                                <div class="font-bold text-[11px]">Libur</div>
                                            @elseif($cellMode === 'shift' && $item->jamKerja)
                                                <div class="font-bold text-[11px] truncate">{{ $item->jamKerja->nama }}</div>
                                                <div class="font-mono-num text-[10px] opacity-80">{{ substr($item->jamKerja->jam_masuk, 0, 5) }}–{{ substr($item->jamKerja->jam_pulang, 0, 5) }}</div>
                                            @else
                                                <div class="font-medium text-[11px] italic">Default</div>
                                            @endif
                                        </button>
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 text-center text-slate-400">Tidak ada karyawan aktif kategori Manajemen / Staff.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: OVERRIDE PER TANGGAL -->
    <div x-show="activeTab === 'tanggal'" x-cloak class="space-y-3" x-data="{ overrideView: 'kalender' }">
        <!-- Filter Bar (V2 NO-LABEL, h-[34px], LUCIDE ICON PREFIX) -->
        <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
            <form action="{{ route('jadwal-kerja.index') }}" method="GET" class="flex-1">
                <input type="hidden" name="tab" value="tanggal">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                    <div class="sm:col-span-3 relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="bulan" value="{{ $bulan }}" placeholder="Pilih Bulan"
                               class="flatpickr-month w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 cursor-pointer focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                    </div>
                    <div class="sm:col-span-6 relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="users" class="w-3.5 h-3.5"></i></div>
                        <select name="karyawan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            <option value="">Semua Karyawan</option>
                            @foreach($karyawanList as $kar)
                                <option value="{{ $kar->id }}" @selected((string)$karyawanId === (string)$kar->id)>{{ $kar->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3 flex items-center gap-1.5">
                        <button type="submit" class="flex-1 h-[34px] px-3 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                            <i data-lucide="filter" class="w-3.5 h-3.5"></i><span>Filter</span>
                        </button>
                        @if($karyawanId || $bulan !== now()->format('Y-m'))
                            <a href="{{ route('jadwal-kerja.index', ['tab' => 'tanggal']) }}"
                               class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
            <div class="inline-flex items-center gap-1 p-1 rounded-lg bg-slate-100 border border-slate-200/80 shrink-0 self-start lg:self-auto">
                <button type="button" @click="overrideView = 'kalender'"
                        :class="overrideView === 'kalender' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-700'"
                        class="h-[28px] px-3 rounded-md text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i><span>Kalender</span>
                </button>
                <button type="button" @click="overrideView = 'daftar'"
                        :class="overrideView === 'daftar' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-700'"
                        class="h-[28px] px-3 rounded-md text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i><span>Daftar</span>
                </button>
            </div>
        </div>

        <!-- BAR AKSI MULTIPLE DELETE -->
        <div id="bulkDeleteBar" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="text-xs font-bold text-rose-800 flex items-center gap-2">
                <i data-lucide="check-square" class="w-4 h-4"></i>
                <span><span id="bulkSelectedCount" class="font-mono-num">0</span> override tanggal dipilih</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="btnClearBulkOverride" class="h-[30px] px-3 rounded-lg border border-rose-200 bg-white text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
                    Batal Pilih
                </button>
                <button type="button" id="btnBulkDeleteOverride" class="h-[30px] px-3.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i><span>Hapus Terpilih</span>
                </button>
            </div>
        </div>

        <form id="formBulkDeleteOverride" action="{{ route('jadwal-kerja.tanggal.bulk-destroy') }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <input type="hidden" name="karyawan_id" value="{{ $karyawanId }}">
            <div id="bulkIdsContainer"></div>
        </form>

        <!-- VIEW A: KALENDER BULANAN -->
        <div x-show="overrideView === 'kalender'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 text-white flex flex-wrap items-center justify-between gap-2"
                 style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <div class="flex items-center gap-2">
                    <i data-lucide="calendar-days" class="w-4 h-4 text-white/85"></i>
                    <span class="text-xs font-extrabold uppercase tracking-wider">{{ $start->translatedFormat('F Y') }}</span>
                    @if($selectedKaryawan)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/20 text-white">{{ $selectedKaryawan->nama_lengkap }}</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/20 text-white">Semua Karyawan</span>
                    @endif
                </div>
                <span class="text-[11px] text-white/80">Klik tanggal untuk tambah override khusus</span>
            </div>

            <!-- Header Hari -->
            <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-600">
                @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $idx => $dayName)
                    <div class="py-2 px-2 text-center border-r last:border-r-0 border-slate-200 {{ $idx === 6 ? 'text-rose-600 bg-rose-50/50' : '' }}">{{ $dayName }}</div>
                @endforeach
            </div>

            <!-- Grid Tanggal -->
            @php
                $leadingBlanks = $start->dayOfWeekIso - 1;
                $totalDays = $start->daysInMonth;
                $totalCells = (int) (ceil(($leadingBlanks + $totalDays) / 7) * 7);
                $todayStr = now()->toDateString();
            @endphp
            <div class="grid grid-cols-7 divide-x divide-y divide-slate-200 border-b border-slate-100">
                @for($cell = 0; $cell < $totalCells; $cell++)
                    @php
                        $dayNum = $cell - $leadingBlanks + 1;
                        $inMonth = $dayNum >= 1 && $dayNum <= $totalDays;
                    @endphp
                    @if(!$inMonth)
                        <div class="min-h-[104px] bg-slate-50/60"></div>
                    @else
                        @php
                            $dateObj = $start->copy()->day($dayNum);
                            $tglStr = $dateObj->format('Y-m-d');
                            $isSunday = $dateObj->isSunday();
                            $isToday = $tglStr === $todayStr;
                            $dayOverrides = $overridesByDate->get($tglStr, collect());
                            $resolvedDay = $selectedKaryawan ? ($selectedScheduleMap[$tglStr] ?? null) : null;
                        @endphp
                        <div class="group min-h-[108px] p-2 flex flex-col justify-between transition hover:bg-slate-50/70 {{ $isSunday ? 'bg-rose-50/20' : 'bg-white' }}">
                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-mono-num font-bold {{ $isToday ? 'text-white shadow-2xs' : ($isSunday ? 'text-rose-600' : 'text-slate-700') }}"
                                      @if($isToday) style="background-color: {{ $themeColor1 }};" @endif>
                                    {{ $dayNum }}
                                </span>
                                <button type="button"
                                        class="btn-calendar-add opacity-70 group-hover:opacity-100 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-600 transition cursor-pointer"
                                        data-tanggal="{{ $tglStr }}"
                                        data-karyawan-id="{{ $karyawanId }}"
                                        title="Tambah override tanggal {{ $dateObj->translatedFormat('d M Y') }}">
                                    <i data-lucide="plus" class="w-3 h-3"></i>
                                </button>
                            </div>

                            <div class="space-y-1 flex-1">
                                @if($selectedKaryawan)
                                    @php $ovSingle = $dayOverrides->first(); @endphp
                                    @if($ovSingle)
                                        <div class="rounded-lg border px-2 py-1 text-[10px] {{ $ovSingle->is_libur ? 'bg-rose-50 border-rose-200 text-rose-800' : ($shiftColorMap[(string) $ovSingle->jam_kerja_id]['cell'] ?? 'bg-sky-50 border-sky-200 text-sky-900') }}">
                                            <div class="flex items-center justify-between gap-1">
                                                <label class="inline-flex items-center gap-1 min-w-0 cursor-pointer">
                                                    <input type="checkbox" value="{{ $ovSingle->id }}" class="chk-override w-3 h-3 rounded border-slate-300 text-rose-600 focus:ring-rose-500 shrink-0">
                                                    <span class="font-extrabold truncate">{{ $ovSingle->is_libur ? 'Libur Khusus' : ($ovSingle->jamKerja?->nama ?? 'Shift') }}</span>
                                                </label>
                                                <form action="{{ route('jadwal-kerja.tanggal.destroy', $ovSingle) }}" method="POST" class="inline form-delete-override">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-current opacity-60 hover:opacity-100 cursor-pointer" title="Hapus Override">×</button>
                                                </form>
                                            </div>
                                            @if(!$ovSingle->is_libur && $ovSingle->jamKerja)
                                                <div class="font-mono-num opacity-80">{{ substr($ovSingle->jamKerja->jam_masuk, 0, 5) }}–{{ substr($ovSingle->jamKerja->jam_pulang, 0, 5) }}</div>
                                            @endif
                                            @if($ovSingle->catatan)
                                                <div class="truncate opacity-75 italic">{{ $ovSingle->catatan }}</div>
                                            @endif
                                        </div>
                                    @elseif($resolvedDay)
                                        <div class="rounded-lg border border-dashed px-2 py-1 text-[10px] {{ $resolvedDay['is_libur'] ? 'border-rose-200/80 text-rose-500 bg-rose-50/30' : 'border-slate-200 text-slate-500 bg-slate-50/50' }}">
                                            <div class="font-semibold truncate">{{ $resolvedDay['is_libur'] ? 'Libur' : $resolvedDay['nama'] }}</div>
                                            @if(!$resolvedDay['is_libur'])
                                                <div class="font-mono-num">{{ $resolvedDay['jam_masuk'] }}–{{ $resolvedDay['jam_pulang'] }}</div>
                                            @endif
                                        </div>
                                    @endif
                                @else
                                    @forelse($dayOverrides->take(3) as $ov)
                                        @php
                                            $ovShiftName = $ov->is_libur ? 'Libur Khusus' : ($ov->jamKerja?->nama ?? 'Shift');
                                            $ovJamRange = (!$ov->is_libur && $ov->jamKerja) ? (substr($ov->jamKerja->jam_masuk, 0, 5) . '–' . substr($ov->jamKerja->jam_pulang, 0, 5)) : '';
                                        @endphp
                                        <div class="rounded-md border px-1.5 py-1 text-[10px] flex items-start justify-between gap-1 {{ $ov->is_libur ? 'bg-rose-50 border-rose-200 text-rose-800' : ($shiftColorMap[(string) $ov->jam_kerja_id]['cell'] ?? 'bg-sky-50 border-sky-200 text-sky-900') }}"
                                             title="{{ $ov->karyawan?->nama_lengkap ?? '-' }} — {{ $ovShiftName }}{{ $ovJamRange ? ' (' . $ovJamRange . ')' : '' }}">
                                            <label class="inline-flex items-start gap-1.5 min-w-0 cursor-pointer">
                                                <input type="checkbox" value="{{ $ov->id }}" class="chk-override w-3 h-3 mt-0.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500 shrink-0">
                                                <div class="min-w-0 leading-tight">
                                                    <div class="font-bold truncate">{{ \Illuminate\Support\Str::words($ov->karyawan?->nama_lengkap ?? '-', 1, '') }}</div>
                                                    <div class="text-[9.5px] opacity-85 truncate font-mono-num">{{ $ovShiftName }}{{ $ovJamRange ? ' · ' . $ovJamRange : '' }}</div>
                                                </div>
                                            </label>
                                            <form action="{{ route('jadwal-kerja.tanggal.destroy', $ov) }}" method="POST" class="inline form-delete-override shrink-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-current opacity-60 hover:opacity-100 cursor-pointer font-bold" title="Hapus Override {{ $ov->karyawan?->nama_lengkap }}">×</button>
                                            </form>
                                        </div>
                                    @empty
                                        <div class="text-[10px] text-slate-300 italic pt-1">-</div>
                                    @endforelse
                                    @if($dayOverrides->count() > 3)
                                        <button type="button" @click="overrideView = 'daftar'" class="text-[10px] font-bold text-slate-500 hover:underline cursor-pointer">
                                            +{{ $dayOverrides->count() - 3 }} lainnya
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endif
                @endfor
            </div>
        </div>

        <!-- VIEW B: TABEL DAFTAR OVERRIDE TANGGAL -->
        <div x-show="overrideView === 'daftar'" x-cloak class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse whitespace-nowrap">
                    <thead>
                        <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                            <th colspan="6" class="px-3.5 py-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="calendar-check-2" class="w-3.5 h-3.5 text-white/80"></i> Daftar Override Jadwal Per Tanggal</span>
                                    <span class="text-[11px] font-mono-num text-white/80">{{ $tanggalOverrides->count() }} Override</span>
                                </div>
                            </th>
                        </tr>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                            <th class="py-2 px-3 text-center w-10">
                                <input type="checkbox" id="checkAllOverrides" class="w-3.5 h-3.5 rounded border-white/40 text-pink-600 focus:ring-0 cursor-pointer" title="Pilih Semua">
                            </th>
                            <th class="py-2 px-4">Tanggal</th>
                            <th class="py-2 px-4">Karyawan</th>
                            <th class="py-2 px-4">Jadwal / Shift</th>
                            <th class="py-2 px-4">Catatan</th>
                            <th class="py-2 px-4 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                        @forelse($tanggalOverrides as $ov)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-2 px-3 text-center">
                                <input type="checkbox" value="{{ $ov->id }}" class="chk-override w-3.5 h-3.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                            </td>
                            <td class="py-2 px-4 font-mono-num font-bold text-slate-800">
                                {{ $ov->tanggal->translatedFormat('D, d M Y') }}
                            </td>
                            <td class="py-2 px-4">
                                @php
                                    $ovKar = $ov->karyawan;
                                    $ovInitials = $ovKar
                                        ? (collect(explode(' ', trim($ovKar->nama_lengkap)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'K')
                                        : 'K';
                                @endphp
                                <div class="flex items-center gap-2.5">
                                    @if($ovKar?->foto)
                                        <img src="{{ asset('storage/' . $ovKar->foto) }}" alt="{{ $ovKar->nama_lengkap }}"
                                             class="w-7 h-7 rounded-lg object-cover border border-slate-200 shrink-0 shadow-2xs">
                                    @else
                                        <div class="w-7 h-7 rounded-lg flex items-center justify-center font-extrabold text-[10px] tracking-tight border border-slate-200/80 bg-slate-50 shrink-0 shadow-2xs"
                                             style="color: {{ $themeColor1 }};">
                                            {{ $ovInitials }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 truncate">{{ $ovKar?->nama_lengkap ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-400 truncate">{{ $ovKar?->jabatan?->nama_jabatan ?? '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-2 px-4">
                                @if($ov->is_libur)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Libur Khusus
                                    </span>
                                @elseif($ov->jamKerja)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200 font-mono-num">
                                        {{ $ov->jamKerja->nama }} ({{ substr($ov->jamKerja->jam_masuk, 0, 5) }}–{{ substr($ov->jamKerja->jam_pulang, 0, 5) }})
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-slate-500">{{ $ov->catatan ?: '-' }}</td>
                            <td class="py-2 px-4 text-center">
                                <form action="{{ route('jadwal-kerja.tanggal.destroy', $ov) }}" method="POST" class="inline form-delete-override">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-rose-200 text-[11px] font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                        <i data-lucide="trash-2" class="w-3 h-3"></i><span>Hapus</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                <i data-lucide="calendar-off" class="w-8 h-8 mx-auto mb-2 opacity-40"></i>
                                <div class="font-semibold text-slate-600">Belum ada override jadwal per tanggal di bulan {{ $bulan }}</div>
                                <div class="text-[11px] mt-0.5">Klik "Tambah Override Tanggal" untuk menetapkan jadwal khusus pada tanggal tertentu.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT SEL MINGGUAN -->
<div id="modalJadwalMingguan" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-black text-slate-900">Atur Jadwal Mingguan</h3>
                <p id="mwSubtitle" class="text-[11px] text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" id="btnCloseMw" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <div class="p-5 space-y-3.5">
            <input type="hidden" id="mwKaryawanId">
            <input type="hidden" id="mwHariKe">

            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1.5">Mode Jadwal</label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="mw_mode" value="default" class="peer sr-only">
                        <div class="py-2 px-2 text-center rounded-lg border border-slate-200 text-xs font-bold text-slate-600 peer-checked:border-slate-800 peer-checked:bg-slate-800 peer-checked:text-white transition">Default</div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="mw_mode" value="shift" class="peer sr-only">
                        <div class="py-2 px-2 text-center rounded-lg border border-slate-200 text-xs font-bold text-slate-600 peer-checked:border-sky-600 peer-checked:bg-sky-600 peer-checked:text-white transition">Pilih Shift</div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="mw_mode" value="libur" class="peer sr-only">
                        <div class="py-2 px-2 text-center rounded-lg border border-slate-200 text-xs font-bold text-slate-600 peer-checked:border-rose-600 peer-checked:bg-rose-600 peer-checked:text-white transition">Libur</div>
                    </label>
                </div>
            </div>

            <div id="mwShiftWrap" class="hidden">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Shift Jam Kerja</label>
                <select id="mwJamKerjaId" class="w-full h-[36px] px-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                    <option value="">-- Pilih Shift --</option>
                    @foreach($jamKerjaList as $jk)
                        <option value="{{ $jk->id }}">{{ $jk->nama }} ({{ $jk->jam_masuk }}–{{ $jk->jam_pulang }}{{ $jk->lintas_hari ? ' +1' : '' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" id="btnCancelMw" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="button" id="btnSaveMw" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold shadow-xs hover:opacity-90 cursor-pointer inline-flex items-center gap-1.5"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH OVERRIDE TANGGAL -->
<div id="modalJadwalTanggal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-900">Tambah Override Jadwal Per Tanggal</h3>
            <button type="button" id="btnCloseMt" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <form action="{{ route('jadwal-kerja.tanggal.store') }}" method="POST" class="v2-validate p-5 space-y-3.5">
            @csrf
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Karyawan <span class="text-rose-500">*</span></label>
                <select name="karyawan_id" id="mtKaryawanId" required class="w-full h-[36px] px-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                    <option value="">-- Pilih Karyawan --</option>
                    @foreach($karyawanList as $kar)
                        <option value="{{ $kar->id }}">{{ $kar->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                    <input type="text" name="tanggal_mulai" id="mtTanggalMulai" required value="{{ now()->toDateString() }}"
                           class="flatpickr-date w-full h-[36px] px-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Selesai <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="text" name="tanggal_selesai" id="mtTanggalSelesai" placeholder="Kosong = 1 hari saja"
                           class="flatpickr-date w-full h-[36px] px-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1.5">Jenis Override</label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="mode" value="shift" checked class="peer sr-only mt-mode-radio">
                        <div class="py-2 px-3 text-center rounded-lg border border-slate-200 text-xs font-bold text-slate-600 peer-checked:border-sky-600 peer-checked:bg-sky-600 peer-checked:text-white transition">Ganti Shift</div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="mode" value="libur" class="peer sr-only mt-mode-radio">
                        <div class="py-2 px-3 text-center rounded-lg border border-slate-200 text-xs font-bold text-slate-600 peer-checked:border-rose-600 peer-checked:bg-rose-600 peer-checked:text-white transition">Libur Khusus</div>
                    </label>
                </div>
            </div>

            <div id="mtShiftWrap">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Shift Jam Kerja</label>
                <select name="jam_kerja_id" id="mtJamKerjaId" class="w-full h-[36px] px-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                    <option value="">-- Pilih Shift --</option>
                    @foreach($jamKerjaList as $jk)
                        <option value="{{ $jk->id }}">{{ $jk->nama }} ({{ $jk->jam_masuk }}–{{ $jk->jam_pulang }}{{ $jk->lintas_hari ? ' +1' : '' }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Catatan <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <input type="text" name="catatan" maxlength="150" placeholder="Contoh: Tukar shift / piket event"
                       class="w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" id="btnCancelMt" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold shadow-xs hover:opacity-90 cursor-pointer inline-flex items-center gap-1.5"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Override</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const saveMingguanUrl = @json(route('jadwal-kerja.mingguan.save'));
    const shiftColorMap = @json($shiftColorMap);

    const mwModal = document.getElementById('modalJadwalMingguan');
    const mwSubtitle = document.getElementById('mwSubtitle');
    const mwKaryawanId = document.getElementById('mwKaryawanId');
    const mwHariKe = document.getElementById('mwHariKe');
    const mwShiftWrap = document.getElementById('mwShiftWrap');
    const mwJamKerjaId = document.getElementById('mwJamKerjaId');
    let activeCell = null;

    let stampMode = 'modal';
    let stampJkId = '';

    const applyCellVisual = (cell, json) => {
        cell.dataset.mode = json.mode;
        cell.dataset.jamKerjaId = json.jam_kerja_id || '';
        const baseCls = 'btn-cell-mingguan w-full rounded-lg border px-2 py-1.5 text-center transition cursor-pointer ';
        if (json.mode === 'libur') {
            cell.className = baseCls + 'bg-rose-50 border-rose-200 text-rose-700 hover:bg-rose-100';
            cell.innerHTML = '<div class="font-bold text-[11px]">Libur</div>';
        } else if (json.mode === 'shift') {
            const pal = shiftColorMap[String(json.jam_kerja_id)] || {};
            cell.className = baseCls + (pal.cell || 'bg-sky-50 border-sky-200 text-sky-900 hover:bg-sky-100');
            cell.innerHTML = `<div class="font-bold text-[11px] truncate">${json.label}</div><div class="font-mono-num text-[10px] opacity-80">${json.jam}</div>`;
        } else {
            cell.className = baseCls + 'bg-slate-50/50 border-dashed border-slate-200 text-slate-400 hover:bg-slate-100 hover:text-slate-600';
            cell.innerHTML = '<div class="font-medium text-[11px] italic">Default</div>';
        }
    };

    const saveMingguanCell = async (cell, mode, jamKerjaId) => {
        cell.classList.add('opacity-50', 'pointer-events-none');
        try {
            const res = await fetch(saveMingguanUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    karyawan_id: cell.dataset.karyawanId,
                    hari_ke: cell.dataset.hariKe,
                    mode,
                    jam_kerja_id: mode === 'shift' ? jamKerjaId : null,
                }),
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                throw new Error(json.message || 'Gagal menyimpan jadwal.');
            }
            applyCellVisual(cell, json);
            return true;
        } finally {
            cell.classList.remove('opacity-50', 'pointer-events-none');
        }
    };

    const quickBtns = document.querySelectorAll('.btn-quick-stamp');
    quickBtns.forEach(qBtn => {
        qBtn.addEventListener('click', () => {
            stampMode = qBtn.dataset.stampMode || 'modal';
            stampJkId = qBtn.dataset.stampJkId || '';

            quickBtns.forEach(b => {
                const isModalBtn = b.dataset.stampMode === 'modal';
                if (isModalBtn) {
                    b.className = 'btn-quick-stamp inline-flex items-center gap-1.5 h-[30px] px-3 rounded-lg border text-xs font-bold transition cursor-pointer bg-white border-slate-200 text-slate-700 hover:bg-slate-50';
                } else {
                    b.className = 'btn-quick-stamp inline-flex items-center gap-1.5 h-[30px] px-3 rounded-lg border text-xs font-bold transition cursor-pointer ' + (b.dataset.pillIdle || '');
                }
            });

            if (stampMode === 'modal') {
                qBtn.className = 'btn-quick-stamp inline-flex items-center gap-1.5 h-[30px] px-3 rounded-lg border text-xs font-bold transition cursor-pointer bg-slate-900 border-slate-900 text-white shadow-xs';
            } else {
                qBtn.className = 'btn-quick-stamp inline-flex items-center gap-1.5 h-[30px] px-3 rounded-lg border text-xs font-bold transition cursor-pointer ' + (qBtn.dataset.pillActive || '');
            }
        });
    });

    const syncMwModeUi = () => {
        const mode = document.querySelector('input[name="mw_mode"]:checked')?.value || 'default';
        mwShiftWrap.classList.toggle('hidden', mode !== 'shift');
    };
    document.querySelectorAll('input[name="mw_mode"]').forEach(r => r.addEventListener('change', syncMwModeUi));

    document.querySelectorAll('.btn-cell-mingguan').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (stampMode !== 'modal') {
                try {
                    await saveMingguanCell(btn, stampMode, stampJkId);
                } catch (err) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: err.message, confirmButtonColor: '{{ $themeColor1 }}' });
                }
                return;
            }
            activeCell = btn;
            mwKaryawanId.value = btn.dataset.karyawanId;
            mwHariKe.value = btn.dataset.hariKe;
            mwSubtitle.textContent = `${btn.dataset.karyawanNama} — ${btn.dataset.hariNama}`;
            const curMode = btn.dataset.mode || 'default';
            const radio = document.querySelector(`input[name="mw_mode"][value="${curMode}"]`);
            if (radio) radio.checked = true;
            mwJamKerjaId.value = btn.dataset.jamKerjaId || '';
            syncMwModeUi();
            mwModal.classList.remove('hidden');
            mwModal.classList.add('flex');
        });
    });

    const closeMw = () => {
        mwModal.classList.add('hidden');
        mwModal.classList.remove('flex');
    };
    document.getElementById('btnCloseMw')?.addEventListener('click', closeMw);
    document.getElementById('btnCancelMw')?.addEventListener('click', closeMw);
    mwModal?.addEventListener('click', (e) => { if (e.target === mwModal) closeMw(); });

    document.getElementById('btnSaveMw')?.addEventListener('click', async () => {
        const mode = document.querySelector('input[name="mw_mode"]:checked')?.value || 'default';
        const jamKerjaId = mwJamKerjaId.value;
        if (mode === 'shift' && !jamKerjaId) {
            Swal.fire({ icon: 'warning', title: 'Pilih Shift', text: 'Silakan pilih shift jam kerja terlebih dahulu.', confirmButtonColor: '{{ $themeColor1 }}' });
            return;
        }
        if (!activeCell) return;

        const btn = document.getElementById('btnSaveMw');
        btn.disabled = true;
        try {
            await saveMingguanCell(activeCell, mode, jamKerjaId);
            closeMw();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Gagal', text: err.message, confirmButtonColor: '{{ $themeColor1 }}' });
        } finally {
            btn.disabled = false;
        }
    });

    // Modal Override Tanggal
    const mtModal = document.getElementById('modalJadwalTanggal');
    const mtShiftWrap = document.getElementById('mtShiftWrap');
    document.querySelectorAll('.mt-mode-radio').forEach(r => {
        r.addEventListener('change', () => {
            const val = document.querySelector('.mt-mode-radio:checked')?.value;
            mtShiftWrap.classList.toggle('hidden', val !== 'shift');
        });
    });

    document.getElementById('btnAddOverrideTanggal')?.addEventListener('click', () => {
        mtModal.classList.remove('hidden');
        mtModal.classList.add('flex');
    });
    document.querySelectorAll('.btn-calendar-add').forEach(btn => {
        btn.addEventListener('click', () => {
            const tgl = btn.dataset.tanggal || '';
            const karId = btn.dataset.karyawanId || '';
            const tglMulaiEl = document.getElementById('mtTanggalMulai');
            const tglSelesaiEl = document.getElementById('mtTanggalSelesai');
            const karEl = document.getElementById('mtKaryawanId');
            if (tglMulaiEl) {
                if (tglMulaiEl._flatpickr) tglMulaiEl._flatpickr.setDate(tgl, true);
                else tglMulaiEl.value = tgl;
            }
            if (tglSelesaiEl) {
                if (tglSelesaiEl._flatpickr) tglSelesaiEl._flatpickr.clear();
                else tglSelesaiEl.value = '';
            }
            if (karEl && karId) {
                karEl.value = karId;
            }
            mtModal.classList.remove('hidden');
            mtModal.classList.add('flex');
        });
    });
    const closeMt = () => {
        mtModal.classList.add('hidden');
        mtModal.classList.remove('flex');
    };
    document.getElementById('btnCloseMt')?.addEventListener('click', closeMt);
    document.getElementById('btnCancelMt')?.addEventListener('click', closeMt);
    mtModal?.addEventListener('click', (e) => { if (e.target === mtModal) closeMt(); });

    document.querySelectorAll('.form-delete-override').forEach(f => {
        f.addEventListener('submit', (e) => {
            e.preventDefault();
            Swal.fire({
                title: 'Hapus Override Tanggal?',
                text: 'Jadwal tanggal ini akan kembali mengikuti jadwal mingguan atau default kategori.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '{{ $themeColor1 }}',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
            }).then((res) => { if (res.isConfirmed) f.submit(); });
        });
    });

    // Multiple Delete Override Tanggal (sinkron Kalender & Daftar)
    const bulkDeleteBar = document.getElementById('bulkDeleteBar');
    const bulkSelectedCount = document.getElementById('bulkSelectedCount');
    const bulkIdsContainer = document.getElementById('bulkIdsContainer');
    const formBulkDelete = document.getElementById('formBulkDeleteOverride');
    const checkAllOverrides = document.getElementById('checkAllOverrides');
    const chkOverrides = document.querySelectorAll('.chk-override');

    const getSelectedOverrideIds = () => {
        const set = new Set();
        chkOverrides.forEach(c => { if (c.checked) set.add(c.value); });
        return Array.from(set);
    };

    const refreshBulkBar = () => {
        const ids = getSelectedOverrideIds();
        if (bulkSelectedCount) bulkSelectedCount.textContent = ids.length;
        if (bulkDeleteBar) bulkDeleteBar.classList.toggle('hidden', ids.length === 0);
        if (checkAllOverrides) {
            const allUnique = new Set(Array.from(chkOverrides).map(c => c.value));
            checkAllOverrides.checked = allUnique.size > 0 && ids.length === allUnique.size;
        }
    };

    chkOverrides.forEach(chk => {
        chk.addEventListener('change', () => {
            const val = chk.value;
            const state = chk.checked;
            chkOverrides.forEach(other => { if (other.value === val) other.checked = state; });
            refreshBulkBar();
        });
    });

    checkAllOverrides?.addEventListener('change', () => {
        const state = checkAllOverrides.checked;
        chkOverrides.forEach(c => { c.checked = state; });
        refreshBulkBar();
    });

    document.getElementById('btnClearBulkOverride')?.addEventListener('click', () => {
        chkOverrides.forEach(c => { c.checked = false; });
        refreshBulkBar();
    });

    document.getElementById('btnBulkDeleteOverride')?.addEventListener('click', () => {
        const ids = getSelectedOverrideIds();
        if (!ids.length) return;
        Swal.fire({
            title: `Hapus ${ids.length} Override Tanggal?`,
            text: 'Semua jadwal override yang dipilih akan dihapus dan kembali ke jadwal mingguan/default.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '{{ $themeColor1 }}',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus Semua',
            cancelButtonText: 'Batal',
        }).then((res) => {
            if (!res.isConfirmed) return;
            bulkIdsContainer.innerHTML = ids.map(id => `<input type="hidden" name="ids[]" value="${id}">`).join('');
            formBulkDelete.submit();
        });
    });
});
</script>
@endpush
