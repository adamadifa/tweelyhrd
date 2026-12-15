@extends('layouts.app')
@section('titlepage', 'Detail Indikator KPI - ' . ($template->jabatan->nama_jabatan ?? $template->nama_template))

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $namaJabatan = $template->jabatan->nama_jabatan ?? $template->nama_template;
    $kodeJabatan = $template->jabatan->kode_jabatan ?? '-';
    $aktifItems = $template->items->where('is_aktif', true);
    $totalBobot = (float) $aktifItems->sum('bobot');
    $isBobotPas = abs($totalBobot - 100) < 0.01;
    $totalIndikator = $template->items->count();
    $aktifCount = $aktifItems->count();
    $otomatisCount = $aktifItems->where('sumber_data', '!=', 'manual')->count();
    $manualCount = $aktifItems->where('sumber_data', 'manual')->count();

    $sumberLabels = [
        'manual' => 'Manual',
        'absensi_hadir' => 'Absensi Hadir',
        'absensi_telat' => 'Absensi Telat',
        'host_live_qty' => 'Host Live Qty',
        'host_live_konten' => 'Konten',
        'host_live_tap' => 'Tap Layar',
        'host_live_ga' => 'Tip GA',
        'host_kosong' => 'Jadwal Kosong',
        'host_hadir' => 'Kehadiran Shift Host (%)',
        'penjualan_perusahaan' => 'Penjualan Perusahaan (Pcs)',
    ];

    $segmentColors = [
        '#EC4899', '#8B5CF6', '#0EA5E9', '#10B981', '#F59E0B', '#EF4444', '#6366F1', '#14B8A6'
    ];
@endphp

@section('content')
<div class="w-full space-y-4">

    <!-- 1. IDENTITY HEADER & BREADCRUMB -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center text-white shadow-sm shrink-0"
                 style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="award" class="w-5 h-5"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight leading-none">
                        {{ $namaJabatan }}
                    </h1>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200/80 text-slate-700 text-[11px] font-mono-num font-bold">
                        {{ $kodeJabatan }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $isBobotPas ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-amber-50 text-amber-700 border border-amber-200/80' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isBobotPas ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $isBobotPas ? 'Bobot Lengkap 100%' : 'Bobot ' . rtrim(rtrim(number_format($totalBobot, 1, '.', ''), '0'), '.') . '%' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Pengaturan indikator KPI, bobot penilaian, target pencapaian, batas skor, dan sumber data otomatis
                </p>
            </div>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1">
                    <i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span>
                </a>
                <span class="mx-2 text-slate-300">/</span>
                <a href="{{ route('kpi.templates.index') }}" class="hover:text-slate-700 transition">Template Jabatan</a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">{{ $namaJabatan }}</span>
            </nav>
            <div class="flex items-center gap-2">
                <a href="{{ route('kpi.templates.index') }}"
                   class="inline-flex items-center gap-1.5 h-[36px] px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i><span>Kembali</span>
                </a>
                <button type="button" id="btnAddKpiItem"
                        class="inline-flex items-center gap-1.5 h-[36px] px-4 rounded-xl text-white text-xs font-bold shadow-sm hover:opacity-95 transition cursor-pointer"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Indikator</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. HERO STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-2xl text-white shadow-sm"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-4 flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Bobot Aktif</span>
                    <span class="text-xl sm:text-2xl font-black font-mono-num block leading-none">
                        {{ rtrim(rtrim(number_format($totalBobot, 1, '.', ''), '0'), '.') }}%
                    </span>
                    <span class="text-[10.5px] {{ $isBobotPas ? 'text-emerald-200' : 'text-amber-200' }} font-semibold block">
                        {{ $isBobotPas ? 'Sudah sesuai standar 100%' : 'Target ideal 100%' }}
                    </span>
                </div>
                <i data-lucide="pie-chart" class="w-9 h-9 text-white/[0.16]"></i>
            </div>

            <div class="p-4 flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Indikator Aktif</span>
                    <span class="text-xl sm:text-2xl font-black font-mono-num block leading-none">{{ $aktifCount }} / {{ $totalIndikator }}</span>
                    <span class="text-[10.5px] text-white/70 block">Masuk hitungan penilaian</span>
                </div>
                <i data-lucide="list-checks" class="w-9 h-9 text-white/[0.16]"></i>
            </div>

            <div class="p-4 flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Tarik Otomatis</span>
                    <span class="text-xl sm:text-2xl font-black font-mono-num block leading-none">{{ $otomatisCount }} Item</span>
                    <span class="text-[10.5px] text-white/70 block">Absensi, live &amp; omset</span>
                </div>
                <i data-lucide="cpu" class="w-9 h-9 text-white/[0.16]"></i>
            </div>

            <div class="p-4 flex items-center justify-between">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Input Manual</span>
                    <span class="text-xl sm:text-2xl font-black font-mono-num block leading-none">{{ $manualCount }} Item</span>
                    <span class="text-[10.5px] text-white/70 block">Dinilai langsung oleh atasan</span>
                </div>
                <i data-lucide="edit-3" class="w-9 h-9 text-white/[0.16]"></i>
            </div>
        </div>
    </div>

    <!-- 3. KOMPOSISI BOBOT BAR (IF HAS ACTIVE ITEMS) -->
    @if($aktifCount > 0)
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-2xs p-4 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i data-lucide="bar-chart-2" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                    <span>Komposisi Bobot Indikator Aktif</span>
                </span>
                <span class="text-[11px] font-mono-num font-bold {{ $isBobotPas ? 'text-emerald-600' : 'text-amber-600' }}">
                    {{ rtrim(rtrim(number_format($totalBobot, 1, '.', ''), '0'), '.') }}% / 100%
                </span>
            </div>

            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden flex gap-0.5 p-0.5">
                @foreach($aktifItems->values() as $sIdx => $aItem)
                    @php
                        $segColor = $segmentColors[$sIdx % count($segmentColors)];
                        $segWidth = $totalBobot > 0 ? min(100, ((float)$aItem->bobot / max(100, $totalBobot)) * 100) : 0;
                    @endphp
                    <div class="h-full rounded-full transition-all"
                         style="width: {{ $segWidth }}%; background-color: {{ $segColor }};"
                         title="{{ $aItem->nama_indikator }}: {{ rtrim(rtrim(number_format((float)$aItem->bobot, 1, '.', ''), '0'), '.') }}%"></div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-0.5">
                @foreach($aktifItems->values() as $sIdx => $aItem)
                    @php $segColor = $segmentColors[$sIdx % count($segmentColors)]; @endphp
                    <div class="inline-flex items-center gap-1.5 text-[11px] text-slate-600">
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $segColor }};"></span>
                        <span class="font-medium truncate max-w-[180px]">{{ $aItem->nama_indikator }}</span>
                        <span class="font-mono-num font-bold text-slate-800">{{ rtrim(rtrim(number_format((float)$aItem->bobot, 1, '.', ''), '0'), '.') }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4. TABEL INDIKATOR KPI -->
    <div class="rounded-2xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-4 py-3 text-white flex flex-wrap items-center justify-between gap-2"
             style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
            <div class="flex items-center gap-2">
                <i data-lucide="layers" class="w-4 h-4 text-white/90"></i>
                <span class="text-xs sm:text-sm font-bold tracking-tight">Daftar Indikator KPI</span>
            </div>
            <div class="flex items-center gap-2">
                @if(!$isBobotPas)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-200/40 text-amber-100 text-[10.5px] font-semibold">
                        <i data-lucide="alert-triangle" class="w-3 h-3"></i>
                        <span>Total bobot {{ rtrim(rtrim(number_format($totalBobot, 1, '.', ''), '0'), '.') }}% (ideal 100%)</span>
                    </span>
                @endif
                <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-white text-[10.5px] font-mono-num font-bold">
                    {{ $totalIndikator }} Indikator
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50/90 border-b border-slate-200/70">
                        <th class="py-3 px-4 text-center w-12">No</th>
                        <th class="py-3 px-4">Nama Indikator</th>
                        <th class="py-3 px-3 text-center w-28">Bobot</th>
                        <th class="py-3 px-3 text-center w-36">Target</th>
                        <th class="py-3 px-3 text-center w-28">Batas Skor</th>
                        <th class="py-3 px-3 text-center w-44">Sumber Data</th>
                        <th class="py-3 px-3 text-center w-28">Status</th>
                        <th class="py-3 px-4 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($template->items as $idx => $it)
                        @php
                            $bobotVal = rtrim(rtrim(number_format((float)$it->bobot, 1, '.', ''), '0'), '.');
                            $targetVal = rtrim(rtrim(number_format((float)$it->target, 2, '.', ''), '0'), '.');
                        @endphp
                        <tr class="group hover:bg-slate-50/80 transition {{ !$it->is_aktif ? 'opacity-55 bg-slate-50/40' : '' }}">
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-600 font-mono-num text-[11px] font-bold">
                                    {{ $idx + 1 }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-800 text-[12.5px]">{{ $it->nama_indikator }}</div>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-900 font-mono-num font-black text-xs">
                                    {{ $bobotVal }}%
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center font-mono-num">
                                <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/70 text-slate-700">
                                    <span class="font-black text-[11px] {{ $it->jenis_target === 'maksimal' ? 'text-rose-600' : 'text-emerald-600' }}">
                                        {{ $it->jenis_target === 'maksimal' ? '≤' : '≥' }}
                                    </span>
                                    <span class="font-bold">{{ $targetVal }}</span>
                                    <span class="text-slate-500 text-[11px]">{{ $it->satuan }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-bold {{ $it->batas_skor === 'unlimited' ? 'bg-violet-50 text-violet-700 border border-violet-200/70' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $it->batas_skor === 'unlimited' ? 'Unlimited' : 'Max 100' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold {{ $it->sumber_data === 'manual' ? 'bg-slate-100 text-slate-600' : 'bg-sky-50 text-sky-700 border border-sky-200/70' }}">
                                    <i data-lucide="{{ $it->sumber_data === 'manual' ? 'edit-3' : 'cpu' }}" class="w-3 h-3"></i>
                                    <span>{{ $sumberLabels[$it->sumber_data] ?? $it->sumber_data }}</span>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <form action="{{ route('kpi.items.toggle', $it) }}" method="POST" class="inline-flex m-0 p-0">
                                    @csrf
                                    <button type="submit" title="Klik untuk ubah status"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10.5px] font-bold cursor-pointer transition {{ $it->is_aktif ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $it->is_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $it->is_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200/60 text-amber-600 inline-flex items-center justify-center cursor-pointer transition btnEditKpiItem"
                                            title="Edit Indikator"
                                            data-action="{{ route('kpi.items.update', $it) }}"
                                            data-nama="{{ $it->nama_indikator }}"
                                            data-bobot="{{ (float) $it->bobot }}"
                                            data-target="{{ (float) $it->target }}"
                                            data-satuan="{{ $it->satuan }}"
                                            data-jenis="{{ $it->jenis_target }}"
                                            data-batas="{{ $it->batas_skor }}"
                                            data-sumber="{{ $it->sumber_data }}">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <form action="{{ route('kpi.items.destroy', $it) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus Indikator"
                                                class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200/60 text-rose-600 inline-flex items-center justify-center cursor-pointer transition">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <div class="inline-flex flex-col items-center gap-2 text-slate-400">
                                    <div class="w-11 h-11 rounded-full bg-slate-100 flex items-center justify-center">
                                        <i data-lucide="inbox" class="w-5 h-5"></i>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-500">Belum ada indikator KPI untuk jabatan ini</span>
                                    <span class="text-[11px]">Klik tombol <strong>Tambah Indikator</strong> di pojok kanan atas untuk mulai menambahkan.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($totalIndikator > 0)
                    <tfoot>
                        <tr class="bg-slate-50/90 border-t border-slate-200/80 text-xs">
                            <td colspan="2" class="py-3 px-4 font-bold text-slate-700 text-right uppercase tracking-wider text-[10.5px]">
                                Total Bobot Aktif
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-mono-num font-black text-xs {{ $isBobotPas ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ rtrim(rtrim(number_format($totalBobot, 1, '.', ''), '0'), '.') }}%
                                </span>
                            </td>
                            <td colspan="5" class="py-3 px-4 text-[11px] text-slate-500">
                                {{ $aktifCount }} indikator aktif dari total {{ $totalIndikator }} indikator terdaftar
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH / EDIT INDIKATOR KPI -->
<div class="modal fade" id="modalKpiItem" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 680px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shrink-0"
                         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="target" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalKpiTitle">Tambah Indikator KPI</h5>
                        <p class="text-[11px] text-slate-400 mb-0">{{ $namaJabatan }} ({{ $kodeJabatan }})</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form id="formKpiItem" action="{{ route('kpi.items.store') }}" method="POST" class="space-y-3.5 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="kpi_method" value="POST">
                    <input type="hidden" name="kpi_template_id" value="{{ $template->id }}">

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Indikator <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="target" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_indikator" id="kpi_nama" placeholder="Contoh: Kehadiran tepat waktu" data-required="Wajib diisi" class="w-full h-[38px] pl-8 pr-3 text-xs font-semibold rounded-xl border border-slate-200">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Bobot (%) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="percent" class="w-3.5 h-3.5"></i></div>
                                <input type="number" name="bobot" id="kpi_bobot" step="0.5" min="0" max="100" value="20" data-required="Wajib diisi" class="w-full h-[38px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-xl border border-slate-200">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Target <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="flag" class="w-3.5 h-3.5"></i></div>
                                <input type="number" name="target" id="kpi_target" step="0.01" min="0" value="100" data-required="Wajib diisi" class="w-full h-[38px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-xl border border-slate-200">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Satuan <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="scale" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="satuan" id="kpi_satuan" value="%" placeholder="%, Kali, Pcs" data-required="Wajib diisi" class="w-full h-[38px] pl-8 pr-3 text-xs rounded-xl border border-slate-200">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Target</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="arrow-up-down" class="w-3.5 h-3.5"></i></div>
                                <select name="jenis_target" id="kpi_jenis" class="select2 w-full h-[38px] pl-8 pr-3 text-xs rounded-xl border border-slate-200">
                                    <option value="minimal">Minimal (≥)</option>
                                    <option value="maksimal">Maksimal (≤)</option>
                                </select>
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Batas Skor</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="shield" class="w-3.5 h-3.5"></i></div>
                                <select name="batas_skor" id="kpi_batas" class="select2 w-full h-[38px] pl-8 pr-3 text-xs rounded-xl border border-slate-200">
                                    <option value="cap_100">Max 100</option>
                                    <option value="unlimited">Unlimited</option>
                                </select>
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Sumber Data</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="database" class="w-3.5 h-3.5"></i></div>
                                <select name="sumber_data" id="kpi_sumber" class="select2 w-full h-[38px] pl-8 pr-3 text-xs rounded-xl border border-slate-200">
                                    @foreach($sumberLabels as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[36px] px-4 rounded-xl border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer hover:bg-slate-50 transition" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[36px] px-4 rounded-xl text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-95 transition" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span id="btnKpiSubmitText">Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    (function () {
        const storeUrl = @json(route('kpi.items.store'));
        const modalEl = document.getElementById('modalKpiItem');
        const modal = new bootstrap.Modal(modalEl);

        $('#btnAddKpiItem').on('click', function () {
            $('#formKpiItem').attr('action', storeUrl);
            $('#kpi_method').val('POST');
            $('#modalKpiTitle').text('Tambah Indikator KPI');
            $('#btnKpiSubmitText').text('Simpan');
            $('#kpi_nama').val('');
            $('#kpi_bobot').val('20');
            $('#kpi_target').val('100');
            $('#kpi_satuan').val('%');
            $('#kpi_jenis').val('minimal').trigger('change');
            $('#kpi_batas').val('cap_100').trigger('change');
            $('#kpi_sumber').val('manual').trigger('change');
            modal.show();
        });

        $('.btnEditKpiItem').on('click', function () {
            const btn = $(this);
            $('#formKpiItem').attr('action', btn.data('action'));
            $('#kpi_method').val('PUT');
            $('#modalKpiTitle').text('Edit Indikator KPI');
            $('#btnKpiSubmitText').text('Simpan Perubahan');
            $('#kpi_nama').val(btn.data('nama'));
            $('#kpi_bobot').val(btn.data('bobot'));
            $('#kpi_target').val(btn.data('target'));
            $('#kpi_satuan').val(btn.data('satuan'));
            $('#kpi_jenis').val(btn.data('jenis')).trigger('change');
            $('#kpi_batas').val(btn.data('batas')).trigger('change');
            $('#kpi_sumber').val(btn.data('sumber')).trigger('change');
            modal.show();
        });
    })();
</script>
@endpush
