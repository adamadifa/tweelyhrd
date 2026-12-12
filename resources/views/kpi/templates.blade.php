@extends('layouts.app')
@section('titlepage', 'Template KPI 20 Jabatan')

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
                <span>Template KPI 20 Jabatan</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Indikator, bobot, target, sumber data otomatis, dan status aktif dapat diatur dinamis per jabatan
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">KPI</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Template 20 Jabatan</span>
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @foreach($templates as $tpl)
            <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-3.5 py-2.5 text-white flex items-center justify-between" style="background-color: {{ $themeColor1 }};">
                    <div>
                        <span class="text-xs font-bold">{{ $tpl->jabatan->nama_jabatan ?? $tpl->nama_template }}</span>
                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-white/20 text-[10px] font-mono-num">{{ $tpl->jabatan->kode_jabatan ?? '-' }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-mono-num font-bold">Total Bobot: {{ $tpl->items->where('is_aktif', true)->sum('bobot') }}%</span>
                        <button type="button" class="h-[26px] px-2.5 rounded bg-white/20 hover:bg-white/30 text-white text-[11px] font-bold cursor-pointer btnAddKpiItem"
                                data-tid="{{ $tpl->id }}" data-jname="{{ $tpl->jabatan->nama_jabatan ?? '' }}">
                            + Indikator
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10.5px] font-bold uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                                <th class="py-1.5 px-3">Indikator</th>
                                <th class="py-1.5 px-2 text-center">Bobot</th>
                                <th class="py-1.5 px-2 text-center">Target</th>
                                <th class="py-1.5 px-2 text-center">Sumber</th>
                                <th class="py-1.5 px-2 text-center">Status</th>
                                <th class="py-1.5 px-2 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($tpl->items as $it)
                                <tr class="{{ !$it->is_aktif ? 'opacity-50' : '' }}">
                                    <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $it->nama_indikator }}</td>
                                    <td class="py-1.5 px-2 text-center font-mono-num font-bold">{{ (int)$it->bobot }}%</td>
                                    <td class="py-1.5 px-2 text-center font-mono-num">{{ $it->jenis_target === 'maksimal' ? '≤' : '≥' }} {{ (int)$it->target }} {{ $it->satuan }}</td>
                                    <td class="py-1.5 px-2 text-center"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono-num">{{ $it->sumber_data }}</span></td>
                                    <td class="py-1.5 px-2 text-center">
                                        <form action="{{ route('kpi.items.toggle', $it) }}" method="POST" class="inline-flex m-0 p-0">@csrf
                                            <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-bold cursor-pointer {{ $it->is_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $it->is_aktif ? 'Aktif' : 'Off' }}</button>
                                        </form>
                                    </td>
                                    <td class="py-1.5 px-2 text-center">
                                        <form action="{{ route('kpi.items.destroy', $it) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                            <button type="submit" class="w-6 h-6 rounded bg-rose-50 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- MODAL TAMBAH INDIKATOR KPI -->
<div class="modal fade" id="modalKpiItem" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 680px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalKpiTitle">Tambah Indikator KPI</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('kpi.items.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="kpi_template_id" id="kpi_tid">
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Indikator <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="target" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_indikator" data-required="Wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200"></div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Bobot (%) <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="percent" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="bobot" step="0.5" min="0" max="100" value="20" data-required="Wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Target <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="flag" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="target" step="0.01" min="0" value="100" data-required="Wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Satuan <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="scale" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="satuan" value="%" data-required="Wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Target</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="arrow-up-down" class="w-3.5 h-3.5"></i></div>
                            <select name="jenis_target" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200"><option value="minimal">Minimal</option><option value="maksimal">Maksimal</option></select></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Batas Skor</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="shield" class="w-3.5 h-3.5"></i></div>
                            <select name="batas_skor" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200"><option value="cap_100">Max 100</option><option value="unlimited">Unlimited</option></select></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Sumber Data</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="database" class="w-3.5 h-3.5"></i></div>
                            <select name="sumber_data" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="manual">Manual</option><option value="absensi_hadir">Absensi Hadir</option><option value="absensi_telat">Absensi Telat</option>
                                <option value="host_live_qty">Host Live Qty</option><option value="host_live_konten">Konten</option><option value="host_live_tap">Tap Layar</option><option value="host_live_ga">Tip GA</option><option value="host_kosong">Jadwal Kosong</option><option value="host_hadir">Kehadiran Shift Host (%)</option><option value="penjualan_perusahaan">Penjualan Perusahaan (Pcs)</option>
                            </select></div>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $('.btnAddKpiItem').on('click', function () {
        $('#kpi_tid').val($(this).data('tid'));
        $('#modalKpiTitle').text('Tambah Indikator KPI: ' + $(this).data('jname'));
        new bootstrap.Modal(document.getElementById('modalKpiItem')).show();
    });
</script>
@endpush
