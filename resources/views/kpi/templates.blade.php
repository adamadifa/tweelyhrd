@extends('layouts.app')
@section('titlepage', 'Template KPI Jabatan')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalTemplates = $templates->count();
    $totalIndikatorAktif = $templates->sum(fn ($t) => $t->items->where('is_aktif', true)->count());
    $totalOtomatis = $templates->sum(fn ($t) => $t->items->where('is_aktif', true)->where('sumber_data', '!=', 'manual')->count());
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="bar-chart-3" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Template KPI Jabatan</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pilih jabatan untuk melihat detail indikator, bobot, target, serta tambah, edit, atau hapus indikator KPI
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">KPI</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Template Jabatan</span>
            </nav>
            <a href="{{ route('kpi.penilaian.index') }}" class="inline-flex items-center gap-1.5 h-[34px] px-4 rounded-lg text-white text-xs font-bold shadow-xs hover:opacity-90 transition" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i><span>Buka Penilaian Bulanan</span>
            </a>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Template Jabatan</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalTemplates }} Jabatan</span>
                    <span class="text-[10px] text-white/60 block">Sesuai struktur SOP</span>
                </div>
                <i data-lucide="briefcase" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Indikator Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalIndikatorAktif }} Item</span>
                    <span class="text-[10px] text-white/60 block">Digunakan di penilaian bulanan</span>
                </div>
                <i data-lucide="list-checks" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Indikator Otomatis</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalOtomatis }} Item</span>
                    <span class="text-[10px] text-white/60 block">Tarik otomatis absensi, live &amp; omset</span>
                </div>
                <i data-lucide="cpu" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. SEARCH & FILTER BAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="relative flex-1 max-w-md">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                <i data-lucide="search" class="w-3.5 h-3.5"></i>
            </div>
            <input type="text" id="searchJabatan" placeholder="Cari nama jabatan atau kode jabatan..."
                   class="w-full h-[36px] pl-9 pr-3 text-xs font-medium rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-pink-500/20 focus:border-pink-500">
        </div>
        <div class="flex items-center gap-1.5 text-xs">
            <button type="button" class="filter-bobot h-[32px] px-3 rounded-lg font-bold border border-slate-200 bg-slate-900 text-white cursor-pointer" data-filter="all">Semua ({{ $totalTemplates }})</button>
            <button type="button" class="filter-bobot h-[32px] px-3 rounded-lg font-bold border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 cursor-pointer" data-filter="valid">Bobot 100%</button>
            <button type="button" class="filter-bobot h-[32px] px-3 rounded-lg font-bold border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 cursor-pointer" data-filter="invalid">Belum 100%</button>
        </div>
    </div>

    <!-- 4. DAFTAR JABATAN -->
    <div id="jabatanGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
        @forelse($templates as $tpl)
            @php
                $namaJabatan = $tpl->jabatan->nama_jabatan ?? $tpl->nama_template;
                $kodeJabatan = $tpl->jabatan->kode_jabatan ?? '-';
                $aktifCount = $tpl->items->where('is_aktif', true)->count();
                $totalCount = $tpl->items->count();
                $autoCount = $tpl->items->where('is_aktif', true)->where('sumber_data', '!=', 'manual')->count();
                $totalBobot = (float) $tpl->items->where('is_aktif', true)->sum('bobot');
                $isBobotPas = abs($totalBobot - 100) < 0.01;
            @endphp
            <div class="jabatan-card group rounded-xl bg-white border border-slate-200/80 shadow-2xs hover:shadow-md hover:border-slate-300 transition flex flex-col justify-between overflow-hidden"
                 data-search="{{ strtolower($namaJabatan . ' ' . $kodeJabatan) }}"
                 data-valid="{{ $isBobotPas ? '1' : '0' }}">
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 text-white shadow-2xs"
                                 style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                                <i data-lucide="briefcase" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900 truncate" title="{{ $namaJabatan }}">{{ $namaJabatan }}</h3>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-mono-num font-bold mt-0.5">
                                    {{ $kodeJabatan }}
                                </span>
                            </div>
                        </div>
                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-mono-num font-bold {{ $isBobotPas ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-amber-50 text-amber-700 border border-amber-200/80' }}">
                            {{ rtrim(rtrim(number_format($totalBobot, 1, '.', ''), '0'), '.') }}%
                        </span>
                    </div>

                    <div class="space-y-1">
                        <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $isBobotPas ? 'bg-emerald-500' : ($totalBobot > 100 ? 'bg-rose-500' : 'bg-amber-500') }}"
                                 style="width: {{ min(100, max(0, $totalBobot)) }}%;"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-1 text-center">
                        <div class="rounded-lg bg-slate-50 px-2 py-1.5 border border-slate-100">
                            <span class="block text-[10px] text-slate-400 font-semibold">Aktif</span>
                            <span class="text-xs font-black font-mono-num text-slate-800">{{ $aktifCount }}</span>
                        </div>
                        <div class="rounded-lg bg-slate-50 px-2 py-1.5 border border-slate-100">
                            <span class="block text-[10px] text-slate-400 font-semibold">Total</span>
                            <span class="text-xs font-black font-mono-num text-slate-800">{{ $totalCount }}</span>
                        </div>
                        <div class="rounded-lg bg-slate-50 px-2 py-1.5 border border-slate-100">
                            <span class="block text-[10px] text-slate-400 font-semibold">Otomatis</span>
                            <span class="text-xs font-black font-mono-num text-slate-800">{{ $autoCount }}</span>
                        </div>
                    </div>
                </div>

                <div class="px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[11px] font-medium {{ $isBobotPas ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $isBobotPas ? 'Bobot lengkap 100%' : 'Perlu penyesuaian bobot' }}
                    </span>
                    <a href="{{ route('kpi.templates.show', $tpl) }}"
                       class="inline-flex items-center gap-1 h-[30px] px-3 rounded-lg text-white text-xs font-bold shadow-2xs hover:opacity-90 transition"
                       style="background-color: {{ $themeColor1 }};">
                        <span>Detail</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl bg-white border border-slate-200/80 p-8 text-center text-xs text-slate-500">
                Belum ada template KPI jabatan.
            </div>
        @endforelse
    </div>

    <div id="emptyFilterState" class="hidden rounded-xl bg-white border border-slate-200/80 p-8 text-center text-xs text-slate-500">
        Tidak ada jabatan yang sesuai dengan pencarian atau filter.
    </div>
</div>
@endsection

@push('myscript')
<script>
    (function () {
        let activeFilter = 'all';

        function applyFilters() {
            const q = ($('#searchJabatan').val() || '').toLowerCase().trim();
            let visible = 0;

            $('.jabatan-card').each(function () {
                const text = $(this).data('search') || '';
                const isValid = String($(this).data('valid')) === '1';
                const matchSearch = !q || text.includes(q);
                const matchFilter = activeFilter === 'all'
                    || (activeFilter === 'valid' && isValid)
                    || (activeFilter === 'invalid' && !isValid);

                if (matchSearch && matchFilter) {
                    $(this).show();
                    visible++;
                } else {
                    $(this).hide();
                }
            });

            $('#emptyFilterState').toggleClass('hidden', visible > 0);
        }

        $('#searchJabatan').on('input', applyFilters);

        $('.filter-bobot').on('click', function () {
            activeFilter = $(this).data('filter');
            $('.filter-bobot').removeClass('bg-slate-900 text-white').addClass('bg-white text-slate-600');
            $(this).removeClass('bg-white text-slate-600').addClass('bg-slate-900 text-white');
            applyFilters();
        });
    })();
</script>
@endpush
