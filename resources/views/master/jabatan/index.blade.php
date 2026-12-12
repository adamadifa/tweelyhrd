@extends('layouts.app')
@section('titlepage', 'Data Jabatan')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalJabatan = $jabatan->count();
    $totalPersonel = $jabatan->sum('karyawan_count');
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ viewMode: 'list' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="briefcase" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Data Jabatan</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola 20 posisi &amp; jabatan karyawan sesuai standar KPI SOP TWEELYFORBAG</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Master Data</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Jabatan</span>
            </nav>
            <button type="button" id="btnAddJabatan"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Jabatan</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Jabatan</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalJabatan }}</span>
                    <span class="text-[10px] text-white/55 block">Role KPI sesuai SOP</span>
                </div>
                <i data-lucide="briefcase" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Personel</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalPersonel }}</span>
                    <span class="text-[10px] text-white/55 block">Terpetakan ke jabatan</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Kategori Kerja</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $kategoriList->count() }} Pola</span>
                    <span class="text-[10px] text-white/55 block truncate">{{ $kategoriList->pluck('nama_kategori')->implode(' · ') ?: '-' }}</span>
                </div>
                <i data-lucide="layers" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <form action="{{ route('jabatan.index') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                <div class="sm:col-span-7 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari Kode atau Nama Jabatan..."
                           class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="sm:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                    <select name="kategori" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Kategori Kerja</option>
                        @foreach($kategoriList as $kat)
                            <option value="{{ $kat->kode }}" @selected($kategori === $kat->kode)>{{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                    </button>
                    @if($q || $kategori)
                        <a href="{{ route('jabatan.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="text-slate-500 text-[11.5px]">Menampilkan <strong class="text-slate-800 font-mono-num">{{ $totalJabatan }}</strong> jabatan</div>
            <div class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
        </div>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div x-show="viewMode === 'list'" class="space-y-2">
        @forelse($jabatan as $j)
            @php
                $katItem = $kategoriMap->get($j->kategori_default);
                $katLabel = $katItem?->nama_kategori ?? str_replace('_', ' ', ucfirst($j->kategori_default));
                $katIcon = $katItem?->ikon ?? 'layers';
                $katCls = $katItem?->badgeClasses() ?? 'bg-rose-50 text-rose-700 border-rose-200/70';
            @endphp
            <div class="group bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Identitas Jabatan -->
                    <div class="lg:col-span-5 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="px-2 h-10 min-w-[54px] rounded-xl flex items-center justify-center shrink-0 font-black text-[10.5px] font-mono-num tracking-wider border"
                             style="background-color: {{ $themeColor1 }}12; border-color: {{ $themeColor1 }}25; color: {{ $themeColor1 }};">
                            {{ $j->kode_jabatan }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $j->nama_jabatan }}</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5 mb-0 flex items-center gap-1.5">
                                <span class="font-mono-num text-slate-400">#{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span>Jabatan Independen</span>
                            </p>
                        </div>
                    </div>

                    <!-- Kategori Kerja Default -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-1 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kategori Default</span>
                        <div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10.5px] font-bold {{ $katCls }}">
                                <i data-lucide="{{ $katIcon }}" class="w-3 h-3 shrink-0"></i>
                                <span>{{ $katLabel }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Jumlah Pegawai -->
                    <div class="lg:col-span-2 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Personel</span>
                        <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                            <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                            <strong class="font-mono-num text-slate-900">{{ $j->karyawan_count }}</strong>
                            <span class="text-slate-500 font-normal">Pegawai</span>
                        </div>
                    </div>

                    <!-- Aksi -->
                    <div class="lg:col-span-2 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-between lg:justify-end gap-2">
                        <a href="{{ route('karyawan.index', ['jabatan_id' => $j->id]) }}"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold border border-slate-200/80 bg-white hover:bg-slate-50 transition"
                           style="color: {{ $themeColor1 }};">
                            <span>Pegawai</span>
                            <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </a>
                        <div class="flex items-center gap-1">
                            <button type="button" class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditJabatan"
                                    data-id="{{ $j->id }}" data-kode="{{ $j->kode_jabatan }}" data-nama="{{ $j->nama_jabatan }}" data-kategori="{{ $j->kategori_default }}" title="Edit Jabatan">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                            <form action="{{ route('jabatan.destroy', $j) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus Jabatan">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="briefcase" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Tidak ada data jabatan</h4>
            </div>
        @endforelse
    </div>

    <!-- 5. TABLE VIEW -->
    <div x-show="viewMode === 'table'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="5" class="px-3.5 py-2"><div class="flex items-center justify-between"><span class="text-xs font-bold flex items-center gap-2"><i data-lucide="briefcase" class="w-3.5 h-3.5 text-white/80"></i> Daftar Data Jabatan</span><span class="text-[11px] font-mono-num text-white/80">Total: {{ $totalJabatan }}</span></div></th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">Kode</th>
                        <th class="py-2 px-3">Nama Jabatan</th>
                        <th class="py-2 px-3">Kategori</th>
                        <th class="py-2 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($jabatan as $j)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 text-center font-mono-num text-slate-500">{{ $loop->iteration }}</td>
                            <td class="py-1.5 px-3 font-mono-num font-bold text-slate-800">{{ $j->kode_jabatan }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $j->nama_jabatan }}</td>
                            <td class="py-1.5 px-3"><span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10.5px]">{{ $j->kategori_default }}</span></td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditJabatan"
                                            data-id="{{ $j->id }}" data-kode="{{ $j->kode_jabatan }}" data-nama="{{ $j->nama_jabatan }}" data-kategori="{{ $j->kategori_default }}"><i data-lucide="pencil" class="w-3 h-3"></i></button>
                                    <form action="{{ route('jabatan.destroy', $j) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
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

<!-- MODAL JABATAN -->
<div class="modal fade" id="modalJabatan" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});"><i data-lucide="briefcase" class="w-4 h-4"></i></div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalJabatanTitle">Tambah Jabatan</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Atur kode, divisi &amp; kategori kerja default</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('jabatan.store') }}" method="POST" id="formJabatan" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="jabatanMethod" value="POST">
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode Jabatan <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="barcode" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="kode_jabatan" id="jb_kode" data-required="Kode Jabatan wajib diisi" maxlength="15" placeholder="Contoh: HST-LIV" class="w-full h-[36px] pl-8 pr-3 text-xs font-bold font-mono-num uppercase tracking-wider rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Jabatan <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="briefcase" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_jabatan" id="jb_nama" data-required="Nama Jabatan wajib diisi" maxlength="100" placeholder="Contoh: Host Live" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Kategori Kerja Default <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                            <select name="kategori_default" id="jb_kategori" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200">
                                @foreach($kategoriList as $kat)
                                    <option value="{{ $kat->kode }}">{{ $kat->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Jabatan</span>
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
    $('#btnAddJabatan').on('click', function () {
        $('#modalJabatanTitle').text('Tambah Jabatan');
        $('#formJabatan').attr('action', '{{ route('jabatan.store') }}');
        $('#jabatanMethod').val('POST');
        $('#jb_kode').val(''); $('#jb_nama').val('');
        $('#jb_kategori').val('staff_kantor').trigger('change');
        window.TweelyForm.clearAll('#formJabatan');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalJabatan'), { backdrop: 'static', keyboard: false }).show();
    });
    $(document).on('click', '.btnEditJabatan', function () {
        const d = $(this).data();
        $('#modalJabatanTitle').text('Edit Jabatan');
        $('#formJabatan').attr('action', '/master/jabatan/' + d.id);
        $('#jabatanMethod').val('PUT');
        $('#jb_kode').val(d.kode); $('#jb_nama').val(d.nama);
        $('#jb_kategori').val(d.kategori).trigger('change');
        window.TweelyForm.clearAll('#formJabatan');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalJabatan'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
