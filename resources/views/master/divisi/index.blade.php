@extends('layouts.app')
@section('titlepage', 'Data Divisi')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalDivisi = $divisi->count();
    $totalPersonel = $divisi->sum('karyawan_count');
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ viewMode: 'list' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="building-2" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Data Divisi</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola divisi, unit kerja organisasi, dan pemetaan penempatan karyawan</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Master Data</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Divisi</span>
            </nav>
            <button type="button" id="btnAddDivisi"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Divisi</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Divisi</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalDivisi }}</span>
                    <span class="text-[10px] text-white/55 block">Unit organisasi aktif</span>
                </div>
                <i data-lucide="building-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Karyawan Terdaftar</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalPersonel }}</span>
                    <span class="text-[10px] text-white/55 block">Total anggota tim</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Rata-Rata Personel</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalDivisi > 0 ? round($totalPersonel / $totalDivisi, 1) : 0 }}</span>
                    <span class="text-[10px] text-white/55 block">Orang per divisi</span>
                </div>
                <i data-lucide="bar-chart-3" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <form action="{{ route('divisi.index') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                <div class="sm:col-span-10 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari Kode atau Nama Divisi..."
                           class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="sm:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                    </button>
                    @if($q)
                        <a href="{{ route('divisi.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="text-slate-500 text-[11.5px]">
                Menampilkan <strong class="text-slate-800 font-mono-num">{{ $totalDivisi }}</strong> divisi
            </div>
            <div class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
        </div>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div x-show="viewMode === 'list'" class="space-y-2">
        @forelse($divisi as $d)
            @php
                $sharePct = $totalPersonel > 0 ? round(($d->karyawan_count / $totalPersonel) * 100) : 0;
            @endphp
            <div class="group bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Identitas Divisi -->
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-black text-[11px] font-mono-num tracking-wider border"
                             style="background-color: {{ $themeColor1 }}12; border-color: {{ $themeColor1 }}25; color: {{ $themeColor1 }};">
                            {{ $d->kode_divisi }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $d->nama_divisi }}</h3>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 mb-0 flex items-center gap-1.5">
                                <span class="font-mono-num text-slate-400">#{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span>Unit Organisasi</span>
                            </p>
                        </div>
                    </div>

                    <!-- Klasifikasi & Aturan -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-1 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Klasifikasi</span>
                        @if($d->is_warehouse)
                            <div class="flex items-center gap-1.5">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70 text-[10.5px] font-bold">
                                    <i data-lucide="package" class="w-3 h-3 shrink-0"></i>
                                    <span>Tim Warehouse</span>
                                </span>
                                <span class="text-[10.5px] text-slate-400 truncate">Denda kolektif</span>
                            </div>
                        @else
                            <div class="flex items-center gap-1.5">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200/70 text-[10.5px] font-bold">
                                    <i data-lucide="building-2" class="w-3 h-3 shrink-0"></i>
                                    <span>Divisi Reguler</span>
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Personel & Proporsi -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-1.5 min-w-0">
                        <div class="flex items-center justify-between text-[11.5px]">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400"></i>
                                <strong class="font-mono-num text-slate-900">{{ $d->karyawan_count }}</strong> Karyawan
                            </span>
                            <span class="text-[10.5px] font-mono-num font-bold text-slate-400">{{ $sharePct }}%</span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-300"
                                 style="width: {{ min(100, $sharePct) }}%; background: linear-gradient(90deg, {{ $themeColor1 }}, {{ $themeColor2 }});"></div>
                        </div>
                    </div>

                    <!-- Aksi & Tautan -->
                    <div class="lg:col-span-2 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-between lg:justify-end gap-2">
                        <a href="{{ route('karyawan.index', ['divisi_id' => $d->id]) }}"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold border border-slate-200/80 bg-white hover:bg-slate-50 transition"
                           style="color: {{ $themeColor1 }};">
                            <span>Anggota</span>
                            <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </a>
                        <div class="flex items-center gap-1">
                            <button type="button" class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditDivisi"
                                    data-id="{{ $d->id }}" data-kode="{{ $d->kode_divisi }}" data-nama="{{ $d->nama_divisi }}" data-warehouse="{{ $d->is_warehouse ? 1 : 0 }}" title="Edit Divisi">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                            <form action="{{ route('divisi.destroy', $d) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus Divisi">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="building-2" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Tidak ada data divisi</h4>
            </div>
        @endforelse
    </div>

    <!-- 5. TABLE VIEW -->
    <div x-show="viewMode === 'table'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="5" class="px-3.5 py-2"><div class="flex items-center justify-between"><span class="text-xs font-bold flex items-center gap-2"><i data-lucide="building-2" class="w-3.5 h-3.5 text-white/80"></i> Daftar Data Divisi</span><span class="text-[11px] font-mono-num text-white/80">Total: {{ $totalDivisi }}</span></div></th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">Kode</th>
                        <th class="py-2 px-3">Nama Divisi</th>
                        <th class="py-2 px-3 text-center">Personel</th>
                        <th class="py-2 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($divisi as $d)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 text-center font-mono-num text-slate-500">{{ $loop->iteration }}</td>
                            <td class="py-1.5 px-3 font-mono-num font-bold text-slate-800">{{ $d->kode_divisi }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">
                                {{ $d->nama_divisi }}
                                @if($d->is_warehouse)
                                    <span class="ml-1.5 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">Tim Warehouse</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ $d->karyawan_count }}</td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditDivisi"
                                            data-id="{{ $d->id }}" data-kode="{{ $d->kode_divisi }}" data-nama="{{ $d->nama_divisi }}" data-warehouse="{{ $d->is_warehouse ? 1 : 0 }}"><i data-lucide="pencil" class="w-3 h-3"></i></button>
                                    <form action="{{ route('divisi.destroy', $d) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL DIVISI (CREATE / EDIT) -->
<div class="modal fade" id="modalDivisi" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});"><i data-lucide="building-2" class="w-4 h-4"></i></div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalDivisiTitle">Tambah Divisi</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Kelola informasi unit divisi</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('divisi.store') }}" method="POST" id="formDivisi" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="divisiMethod" value="POST">
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode Divisi <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="barcode" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="kode_divisi" id="dv_kode" data-required="Kode Divisi wajib diisi" maxlength="10" placeholder="Contoh: DMS" class="w-full h-[36px] pl-8 pr-3 text-xs font-bold font-mono-num uppercase tracking-wider rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Divisi <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_divisi" id="dv_nama" data-required="Nama Divisi wajib diisi" maxlength="80" placeholder="Contoh: Digital Sales & Marketing" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="h-[36px] px-3 rounded-lg border border-slate-200 bg-white flex items-center justify-between cursor-pointer hover:border-slate-300 transition">
                            <span class="text-xs font-semibold text-slate-700">Masuk Tim Warehouse (Denda Kolektif)</span>
                            <input type="checkbox" name="is_warehouse" id="dv_warehouse" value="1" class="rounded border-slate-300 cursor-pointer">
                        </label>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Divisi</span>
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
    $('#btnAddDivisi').on('click', function () {
        $('#modalDivisiTitle').text('Tambah Divisi');
        $('#formDivisi').attr('action', '{{ route('divisi.store') }}');
        $('#divisiMethod').val('POST');
        $('#dv_kode').val(''); $('#dv_nama').val(''); $('#dv_warehouse').prop('checked', false);
        window.TweelyForm.clearAll('#formDivisi');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDivisi'), { backdrop: 'static', keyboard: false }).show();
    });
    $('.btnEditDivisi').on('click', function () {
        const d = $(this).data();
        $('#modalDivisiTitle').text('Edit Divisi');
        $('#formDivisi').attr('action', '/master/divisi/' + d.id);
        $('#divisiMethod').val('PUT');
        $('#dv_kode').val(d.kode); $('#dv_nama').val(d.nama);
        $('#dv_warehouse').prop('checked', Number(d.warehouse) === 1);
        window.TweelyForm.clearAll('#formDivisi');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDivisi'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
