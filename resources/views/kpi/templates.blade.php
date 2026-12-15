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

    <!-- 4. DAFTAR JABATAN (FULL WIDTH CARDS) -->
    <div id="jabatanGrid" class="space-y-3">
        @php
            $avatarThemes = [
                ['bg' => 'bg-pink-50 border-pink-200/80 text-pink-600', 'icon' => 'sparkles'],
                ['bg' => 'bg-violet-50 border-violet-200/80 text-violet-600', 'icon' => 'award'],
                ['bg' => 'bg-sky-50 border-sky-200/80 text-sky-600', 'icon' => 'compass'],
                ['bg' => 'bg-emerald-50 border-emerald-200/80 text-emerald-600', 'icon' => 'star'],
                ['bg' => 'bg-amber-50 border-amber-200/80 text-amber-600', 'icon' => 'zap'],
                ['bg' => 'bg-rose-50 border-rose-200/80 text-rose-600', 'icon' => 'heart'],
            ];
        @endphp
        @forelse($templates as $idx => $tpl)
            @php
                $namaJabatan = $tpl->jabatan->nama_jabatan ?? $tpl->nama_template;
                $kodeJabatan = $tpl->jabatan->kode_jabatan ?? '-';
                $aktifItems = $tpl->items->where('is_aktif', true);
                $aktifCount = $aktifItems->count();
                $totalCount = $tpl->items->count();
                $autoCount = $aktifItems->where('sumber_data', '!=', 'manual')->count();
                $manualCount = $aktifItems->where('sumber_data', 'manual')->count();
                $totalBobot = (float) $aktifItems->sum('bobot');
                $isBobotPas = abs($totalBobot - 100) < 0.01;
                $bobotText = rtrim(rtrim(number_format($totalBobot, 1, '.', ''), '0'), '.');
                $av = $avatarThemes[$idx % count($avatarThemes)];
                $previewItems = $aktifItems->take(3);
                $moreCount = max(0, $aktifCount - 3);
            @endphp
            <div class="jabatan-card group rounded-2xl bg-white border border-slate-200/80 shadow-2xs hover:shadow-md hover:border-pink-200 transition-all duration-200 overflow-hidden"
                 data-search="{{ strtolower($namaJabatan . ' ' . $kodeJabatan) }}"
                 data-valid="{{ $isBobotPas ? '1' : '0' }}">
                <div class="p-4 sm:px-5 sm:py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">

                    <!-- Left: Cute Icon + Jabatan Identity + Indicator Preview Chips -->
                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <div class="w-11 h-11 rounded-2xl border flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105 {{ $av['bg'] }}">
                            <i data-lucide="{{ $av['icon'] }}" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-sm sm:text-[15px] font-extrabold text-slate-900 tracking-tight truncate">
                                    {{ $namaJabatan }}
                                </h3>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200/70 text-slate-600 text-[10px] font-mono-num font-bold">
                                    {{ $kodeJabatan }}
                                </span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isBobotPas ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'bg-amber-50 text-amber-700 border border-amber-200/70' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isBobotPas ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                    {{ $isBobotPas ? 'Siap 100%' : 'Bobot ' . $bobotText . '%' }}
                                </span>
                            </div>

                            @if($previewItems->isNotEmpty())
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach($previewItems as $pItem)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-50 border border-slate-200/60 text-[10.5px] text-slate-600">
                                            <span class="truncate max-w-[160px]">{{ $pItem->nama_indikator }}</span>
                                            <span class="font-mono-num font-bold text-slate-800">{{ rtrim(rtrim(number_format((float)$pItem->bobot, 1, '.', ''), '0'), '.') }}%</span>
                                        </span>
                                    @endforeach
                                    @if($moreCount > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-pink-50 text-pink-600 text-[10.5px] font-bold">
                                            +{{ $moreCount }} lainnya
                                        </span>
                                    @endif
                                </div>
                            @else
                                <p class="text-[11px] text-slate-400 italic mb-0">Belum ada indikator aktif.</p>
                            @endif
                        </div>
                    </div>

                    <!-- Right: Bobot Bar + Cute Stat Pills + Action -->
                    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between lg:justify-end gap-3.5 shrink-0 pt-2 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                        <div class="w-36 space-y-1">
                            <div class="flex items-center justify-between text-[10.5px]">
                                <span class="text-slate-400 font-semibold">Total Bobot</span>
                                <span class="font-mono-num font-black {{ $isBobotPas ? 'text-emerald-600' : ($totalBobot > 100 ? 'text-rose-600' : 'text-amber-600') }}">
                                    {{ $bobotText }}%
                                </span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden p-0.5">
                                <div class="h-full rounded-full transition-all duration-300 {{ $isBobotPas ? 'bg-emerald-500' : ($totalBobot > 100 ? 'bg-rose-500' : 'bg-amber-400') }}"
                                     style="width: {{ min(100, max(0, $totalBobot)) }}%;"></div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <div class="px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200/60 text-center min-w-[54px]">
                                <span class="block text-[9.5px] text-slate-400 font-bold uppercase">Aktif</span>
                                <span class="text-xs font-black font-mono-num text-slate-800">{{ $aktifCount }}/{{ $totalCount }}</span>
                            </div>
                            <div class="px-2.5 py-1.5 rounded-xl bg-sky-50/70 border border-sky-200/60 text-center min-w-[54px]">
                                <span class="block text-[9.5px] text-sky-500 font-bold uppercase">Auto</span>
                                <span class="text-xs font-black font-mono-num text-sky-700">{{ $autoCount }}</span>
                            </div>
                            <div class="px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200/60 text-center min-w-[54px]">
                                <span class="block text-[9.5px] text-slate-400 font-bold uppercase">Manual</span>
                                <span class="text-xs font-black font-mono-num text-slate-700">{{ $manualCount }}</span>
                            </div>
                        </div>

                        <a href="{{ route('kpi.templates.show', $tpl) }}"
                           class="inline-flex items-center gap-1.5 h-[36px] px-4 rounded-xl text-white text-xs font-bold shadow-xs hover:shadow-sm hover:opacity-95 transition shrink-0"
                           style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <span>Detail Indikator</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5"></i>
                        </a>
                    </div>

                </div>
            </div>
        @empty
            <div class="rounded-2xl bg-white border border-slate-200/80 p-10 text-center text-xs text-slate-500">
                Belum ada template KPI jabatan.
            </div>
        @endforelse
    </div>

    <div id="emptyFilterState" class="hidden rounded-2xl bg-white border border-slate-200/80 p-10 text-center text-xs text-slate-500">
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
