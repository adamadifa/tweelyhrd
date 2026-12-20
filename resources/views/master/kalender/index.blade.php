@extends('layouts.app')
@section('titlepage', 'Kalender & Hari Larangan Izin')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $hariNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="calendar-range" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Kalender &amp; Hari Larangan Izin</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola libur nasional per kategori karyawan dan aturan hari larangan izin SOP</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('larangan-create'))" data-bs-toggle="modal" data-bs-target="#modalLarangan"
                    class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs cursor-pointer">
                <i data-lucide="ban" class="w-3.5 h-3.5 text-rose-500"></i><span>Tambah Hari Larangan</span>
            </button>
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('libur-create'))" data-bs-toggle="modal" data-bs-target="#modalLibur"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs cursor-pointer"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Hari Libur</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Hari Libur Terdaftar</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $libur->count() }} Hari</span>
                    <span class="text-[10px] text-white/55 block">Semua / Kecuali Host / Kantor saja</span>
                </div>
                <i data-lucide="calendar-check" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Aturan Hari Larangan Izin</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $larangan->count() }} Aturan</span>
                    <span class="text-[10px] text-white/55 block">Tanggal kembar, Senin, Kamis, Sabtu, Minggu</span>
                </div>
                <i data-lucide="ban" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. TABEL HARI LARANGAN IZIN -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="8" class="px-3.5 py-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="ban" class="w-3.5 h-3.5 text-white/80"></i> Daftar Hari Larangan Izin (SOP)</span>
                                <div class="flex items-center gap-2">
                                    <form id="formBulkLarangan" action="{{ route('kalender.larangan.bulk-destroy') }}" method="POST" class="inline-flex m-0">
                                        @csrf
                                        <div id="bulkLaranganInputs"></div>
                                        <button type="submit" id="btnBulkLarangan" disabled
                                                class="h-6 px-2.5 rounded-md bg-rose-600 hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-[10.5px] font-bold inline-flex items-center gap-1 cursor-pointer transition">
                                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                                            <span>Hapus (<span id="countBulkLarangan">0</span>)</span>
                                        </button>
                                    </form>
                                    <span class="text-[11px] font-mono-num text-white/80">Total: {{ $larangan->count() }}</span>
                                </div>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-9"><input type="checkbox" id="checkAllLarangan" class="w-3.5 h-3.5 rounded border-white/50 cursor-pointer"></th>
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">Aturan</th>
                        <th class="py-2 px-3">Tipe / Hari</th>
                        <th class="py-2 px-3">Berlaku Untuk</th>
                        <th class="py-2 px-3">Dikecualikan</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($larangan as $l)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 text-center"><input type="checkbox" value="{{ $l->id }}" class="larangan-check w-3.5 h-3.5 rounded border-slate-300 text-pink-600 cursor-pointer"></td>
                            <td class="py-1.5 px-3 text-center font-mono-num text-slate-500">{{ $loop->iteration }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $l->nama_aturan }}</td>
                            <td class="py-1.5 px-3">
                                <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-bold text-[10.5px]">
                                    @if($l->tipe_aturan === 'hari_mingguan' && $l->hari_ke)
                                        {{ $hariNames[$l->hari_ke] ?? '-' }}
                                    @elseif($l->tipe_aturan === 'tanggal_khusus' && $l->tanggal_khusus)
                                        {{ $l->tanggal_khusus->format('d/m/Y') }}
                                    @else
                                        {{ str_replace('_', ' ', ucfirst($l->tipe_aturan)) }}
                                    @endif
                                </span>
                            </td>
                            <td class="py-1.5 px-3 text-slate-700 font-medium">{{ $l->berlaku_untuk }}</td>
                            <td class="py-1.5 px-3 text-slate-500">{{ $l->dikecualikan ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('aturan.toggle', ['larangan', $l->id]) }}" method="POST" class="inline-flex m-0 p-0">
                                    @csrf
                                    <button type="submit" class="px-2 py-0.5 rounded-full text-[10.5px] font-bold cursor-pointer transition {{ $l->is_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                                        {{ $l->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-1.5 px-3 text-center">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            class="btnEditLarangan w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 inline-flex items-center justify-center cursor-pointer"
                                            title="Edit Aturan"
                                            data-id="{{ $l->id }}"
                                            data-nama="{{ $l->nama_aturan }}"
                                            data-tipe="{{ $l->tipe_aturan }}"
                                            data-hari="{{ $l->hari_ke ?? '1' }}"
                                            data-tanggal="{{ $l->tanggal_khusus?->format('Y-m-d') ?? '' }}"
                                            data-berlaku="{{ $l->berlaku_untuk }}"
                                            data-dikecualikan="{{ $l->dikecualikan ?? '' }}">
                                        <i data-lucide="pencil" class="w-3 h-3"></i>
                                    </button>
                                    <form action="{{ route('kalender.larangan.destroy', $l) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. TABEL HARI LIBUR -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="calendar-check" class="w-3.5 h-3.5 text-white/80"></i> Kalender Hari Libur / Cuti Bersama</span>
                                <div class="flex items-center gap-2">
                                    <form id="formBulkLibur" action="{{ route('kalender.libur.bulk-destroy') }}" method="POST" class="inline-flex m-0">
                                        @csrf
                                        <div id="bulkLiburInputs"></div>
                                        <button type="submit" id="btnBulkLibur" disabled
                                                class="h-6 px-2.5 rounded-md bg-rose-600 hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-[10.5px] font-bold inline-flex items-center gap-1 cursor-pointer transition">
                                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                                            <span>Hapus (<span id="countBulkLibur">0</span>)</span>
                                        </button>
                                    </form>
                                    <span class="text-[11px] font-mono-num text-white/80">Total: {{ $libur->count() }}</span>
                                </div>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-9"><input type="checkbox" id="checkAllLibur" class="w-3.5 h-3.5 rounded border-white/50 cursor-pointer"></th>
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Nama Libur</th>
                        <th class="py-2 px-3">Cakupan Karyawan</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                @php
                    $liburBatches = $libur->groupBy(fn ($item) => $item->batch_code ?: ('single-' . $item->id));
                @endphp
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($liburBatches as $batchKey => $batchRows)
                        @php
                            $sorted = $batchRows->sortBy('tanggal')->values();
                            $firstHl = $sorted->first();
                            $lastHl = $sorted->last();
                            $dayCount = $sorted->count();
                            $batchCode = $firstHl->batch_code;
                            $isSingleDay = $dayCount === 1 || $firstHl->tanggal->isSameDay($lastHl->tanggal);
                            $bulkKey = $batchCode ? ('batch:' . $batchCode) : ('id:' . $firstHl->id);
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-2 px-3 text-center"><input type="checkbox" value="{{ $bulkKey }}" class="libur-check w-3.5 h-3.5 rounded border-slate-300 text-pink-600 cursor-pointer"></td>
                            <td class="py-2 px-3 text-center font-mono-num text-slate-500">{{ $loop->iteration }}</td>
                            <td class="py-2 px-3 font-mono-num font-bold text-slate-800">
                                @if($isSingleDay)
                                    {{ $firstHl->tanggal->format('d/m/Y') }}
                                @else
                                    <span>{{ $firstHl->tanggal->format('d/m/Y') }} &ndash; {{ $lastHl->tanggal->format('d/m/Y') }}</span>
                                    <span class="ml-1.5 px-1.5 py-0.5 rounded bg-pink-50 text-pink-700 border border-pink-200/70 text-[10px] font-bold">{{ $dayCount }} hari</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 font-semibold text-slate-800">
                                <span>{{ $firstHl->nama_libur }}</span>
                                @if($batchCode)
                                    <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono text-[9.5px] font-bold">{{ $batchCode }}</span>
                                @endif
                            </td>
                            <td class="py-2 px-3">
                                @if($firstHl->cakupan_karyawan === 'kustom' && $firstHl->target_khusus)
                                    <span class="px-2 py-0.5 rounded bg-pink-50 text-pink-700 border border-pink-200/70 font-bold text-[10.5px]">{{ $firstHl->target_khusus }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10.5px]">{{ str_replace('_', ' ', ucfirst($firstHl->cakupan_karyawan)) }}</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-center">
                                <form action="{{ $batchCode ? route('kalender.libur.batch-toggle', $batchCode) : route('aturan.toggle', ['libur', $firstHl->id]) }}" method="POST" class="inline-flex m-0 p-0">
                                    @csrf
                                    <button type="submit" class="px-2 py-0.5 rounded-full text-[10.5px] font-bold cursor-pointer transition {{ $firstHl->is_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                                        {{ $firstHl->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-2 px-3 text-center">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            class="btnEditLibur w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 inline-flex items-center justify-center cursor-pointer"
                                            title="Edit Hari Libur"
                                            data-id="{{ $firstHl->id }}"
                                            data-tanggal="{{ $firstHl->tanggal->format('Y-m-d') }}"
                                            data-tanggal-selesai="{{ $lastHl->tanggal->format('Y-m-d') }}"
                                            data-nama="{{ $firstHl->nama_libur }}"
                                            data-cakupan="{{ $firstHl->cakupan_karyawan }}"
                                            data-target="{{ $firstHl->target_khusus ?? '' }}">
                                        <i data-lucide="pencil" class="w-3 h-3"></i>
                                    </button>
                                    <form action="{{ $batchCode ? route('kalender.libur.batch-destroy', $batchCode) : route('kalender.libur.destroy', $firstHl) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400 text-xs">Belum ada hari libur ditambahkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@php
    $targetGroups = [
        'Umum' => ['Semua Karyawan'],
        'Kategori Kerja' => ($kategoriList ?? collect())->pluck('nama_kategori')->values()->all(),
        'Divisi' => ($divisiList ?? collect())->pluck('nama_divisi')->map(fn ($d) => 'Divisi ' . $d)->values()->all(),
        'Jabatan' => ($jabatanList ?? collect())->pluck('nama_jabatan')->values()->all(),
    ];
    $excludeGroups = [
        'Kategori Kerja' => ($kategoriList ?? collect())->pluck('nama_kategori')->values()->all(),
        'Divisi' => ($divisiList ?? collect())->pluck('nama_divisi')->map(fn ($d) => 'Divisi ' . $d)->values()->all(),
        'Jabatan' => ($jabatanList ?? collect())->pluck('nama_jabatan')->values()->all(),
    ];
@endphp

<!-- MODAL LIBUR -->
<div class="modal fade" id="modalLibur" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered"
         x-data="{
             editId: null,
             namaLibur: '',
             cakupan: 'semua',
             openTarget: false,
             searchTarget: '',
             selectedTarget: [],
             storeUrl: @js(route('kalender.libur.store')),
             updateUrlBase: @js(url('/master/kalender/libur')),
             toggleTarget(val) {
                 const i = this.selectedTarget.indexOf(val);
                 if (i >= 0) this.selectedTarget.splice(i, 1);
                 else this.selectedTarget.push(val);
             },
             resetLibur() {
                 this.editId = null;
                 this.namaLibur = '';
                 this.cakupan = 'semua';
                 this.selectedTarget = [];
                 this.openTarget = false;
                 this.searchTarget = '';
                 const m = document.getElementById('liburTanggalMulai');
                 const s = document.getElementById('liburTanggalSelesai');
                 if (m?._flatpickr) m._flatpickr.clear();
                 if (s?._flatpickr) s._flatpickr.clear();
             },
             loadLiburEdit(d) {
                 this.editId = d.id;
                 this.namaLibur = d.nama || '';
                 this.cakupan = d.cakupan || 'semua';
                 this.selectedTarget = d.target ? String(d.target).split(',').map(x => x.trim()).filter(Boolean) : [];
                 this.openTarget = false;
                 this.searchTarget = '';
                 const m = document.getElementById('liburTanggalMulai');
                 const s = document.getElementById('liburTanggalSelesai');
                 if (m?._flatpickr) { if (d.tanggal) m._flatpickr.setDate(d.tanggal, true); else m._flatpickr.clear(); }
                 if (s?._flatpickr) { if (d.tanggal_selesai && d.tanggal_selesai !== d.tanggal) s._flatpickr.setDate(d.tanggal_selesai, true); else s._flatpickr.clear(); }
             }
         }"
         @libur-create.window="resetLibur()"
         @libur-edit.window="loadLiburEdit($event.detail)">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" x-text="editId ? 'Edit Hari Libur (Batch)' : 'Tambah Hari Libur'"></h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form :action="editId ? (updateUrlBase + '/' + editId) : storeUrl" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <template x-if="editId">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" id="liburTanggalMulai" name="tanggal" data-required="Tanggal mulai wajib diisi" placeholder="Pilih tanggal..." class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Selesai <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar-range" class="w-3.5 h-3.5"></i></div>
                                <input type="text" id="liburTanggalSelesai" name="tanggal_selesai" placeholder="Kosongkan jika 1 hari" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Libur <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="type" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_libur" x-model="namaLibur" data-required="Nama libur wajib diisi" placeholder="Contoh: Hari Raya Idul Fitri" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Berlaku Untuk <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="cakupan_karyawan" x-model="cakupan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-pink-500">
                                <option value="semua">Semua Karyawan (Idul Fitri)</option>
                                <option value="kecuali_host">Semua Kecuali Host Live (Idul Adha)</option>
                                <option value="staff_kantor_saja">Staff Kantor Saja (Libur Nasional Lain)</option>
                                <option value="kustom">Pilih Khusus (Kategori / Divisi / Jabatan)</option>
                            </select>
                        </div>
                    </div>
                    <div class="field-group" x-show="cakupan === 'kustom'" x-cloak @click.away="openTarget = false">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-[11px] font-bold text-slate-700">Pilih Kategori / Divisi / Jabatan <span class="text-rose-500">*</span></label>
                            <span x-show="selectedTarget.length > 0" class="text-[10px] font-bold" style="color: {{ $themeColor1 }};" x-text="selectedTarget.length + ' dipilih'"></span>
                        </div>
                        <div @click="openTarget = !openTarget"
                             class="min-h-[38px] px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white flex flex-wrap items-center justify-between gap-1.5 cursor-pointer hover:border-slate-300 transition">
                            <div class="flex flex-wrap items-center gap-1 flex-1 min-w-0">
                                <span x-show="selectedTarget.length === 0" class="text-xs text-slate-400">Pilih Host Live, Content Creator, Shopkeeper, dll...</span>
                                <template x-for="val in selectedTarget" :key="'lt-' + val">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold text-white"
                                          style="background-color: {{ $themeColor1 }};">
                                        <span x-text="val"></span>
                                        <button type="button" @click.stop="toggleTarget(val)" class="opacity-80 hover:opacity-100 cursor-pointer leading-none">&times;</button>
                                    </span>
                                </template>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openTarget ? 'rotate-180' : ''"></i>
                        </div>
                        <template x-for="val in selectedTarget" :key="'hlt-' + val">
                            <input type="hidden" name="target_khusus[]" :value="val" :disabled="cakupan !== 'kustom'">
                        </template>
                        <div x-show="openTarget" x-cloak class="mt-1.5 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-slate-100 bg-slate-50/70">
                                <input type="text" x-model="searchTarget" placeholder="Cari kategori, divisi, atau jabatan..."
                                       class="w-full h-8 px-2.5 text-xs rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-pink-500">
                            </div>
                            <div class="max-h-44 overflow-y-auto divide-y divide-slate-100">
                                @foreach($excludeGroups as $grpLbl => $grpOpts)
                                    @if(!empty($grpOpts))
                                        <div class="px-2.5 py-1.5 bg-slate-50/50 text-[9.5px] font-extrabold uppercase tracking-wider text-slate-400">{{ $grpLbl }}</div>
                                        @foreach($grpOpts as $opt)
                                            <button type="button"
                                                    x-show="searchTarget.trim() === '' || @js(strtolower($opt)).includes(searchTarget.trim().toLowerCase())"
                                                    @click="toggleTarget(@js($opt))"
                                                    :class="selectedTarget.includes(@js($opt)) ? 'bg-pink-50/70 text-slate-900 font-bold' : 'text-slate-700 hover:bg-slate-50 font-medium'"
                                                    class="w-full px-3 py-1.5 text-left text-xs flex items-center justify-between gap-2 transition cursor-pointer">
                                                <span>{{ $opt }}</span>
                                                <span x-show="selectedTarget.includes(@js($opt))" class="text-[11px] font-extrabold" style="color: {{ $themeColor1 }};">✓</span>
                                            </button>
                                        @endforeach
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL LARANGAN -->
<div class="modal fade" id="modalLarangan" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 560px;"
         x-data="{
             editId: null,
             namaAturan: '',
             tipe: 'hari_mingguan',
             hariKe: '1',
             tanggalKhusus: '',
             openBerlaku: false,
             searchBerlaku: '',
             selectedBerlaku: [],
             openKecuali: false,
             searchKecuali: '',
             selectedKecuali: [],
             storeUrl: @js(route('kalender.larangan.store')),
             updateUrlBase: @js(url('/master/kalender/larangan')),
             toggleItem(arr, val) {
                 const i = arr.indexOf(val);
                 if (i >= 0) arr.splice(i, 1);
                 else arr.push(val);
             },
             parseCsv(str) {
                 if (!str) return [];
                 return String(str).split(',').map(s => s.trim()).filter(Boolean);
             },
             resetForm() {
                 this.editId = null;
                 this.namaAturan = '';
                 this.tipe = 'hari_mingguan';
                 this.hariKe = '1';
                 this.tanggalKhusus = '';
                 this.selectedBerlaku = [];
                 this.selectedKecuali = [];
                 this.openBerlaku = false;
                 this.openKecuali = false;
                 this.searchBerlaku = '';
                 this.searchKecuali = '';
                 const fp = document.getElementById('laranganTanggalKhusus');
                 if (fp?._flatpickr) fp._flatpickr.clear();
             },
             loadEdit(d) {
                 this.editId = d.id;
                 this.namaAturan = d.nama_aturan || '';
                 this.tipe = d.tipe_aturan || 'hari_mingguan';
                 this.hariKe = String(d.hari_ke || '1');
                 this.tanggalKhusus = d.tanggal_khusus || '';
                 this.selectedBerlaku = this.parseCsv(d.berlaku_untuk);
                 this.selectedKecuali = this.parseCsv(d.dikecualikan);
                 this.openBerlaku = false;
                 this.openKecuali = false;
                 this.searchBerlaku = '';
                 this.searchKecuali = '';
                 const fp = document.getElementById('laranganTanggalKhusus');
                 if (fp?._flatpickr) {
                     if (this.tanggalKhusus) fp._flatpickr.setDate(this.tanggalKhusus, true);
                     else fp._flatpickr.clear();
                 }
             }
         }"
         @larangan-create.window="resetForm()"
         @larangan-edit.window="loadEdit($event.detail)">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="calendar-off" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" x-text="editId ? 'Edit Aturan Hari Larangan Izin' : 'Tambah Aturan Hari Larangan Izin'"></h5>
                        <p class="text-[11px] text-slate-500 mb-0">Atur hari/tanggal larangan beserta target &amp; pengecualian</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form :action="editId ? (updateUrlBase + '/' + editId) : storeUrl" method="POST" class="space-y-3.5 v2-validate" novalidate>
                    @csrf
                    <template x-if="editId">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Aturan <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="type" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_aturan" x-model="namaAturan" data-required="Nama aturan wajib diisi" placeholder="Contoh: Hari Event Payday" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-pink-500 transition">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tipe Aturan</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i></div>
                                <select name="tipe_aturan" x-model="tipe" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-pink-500">
                                    <option value="hari_mingguan">Hari Mingguan</option>
                                    <option value="tanggal_kembar">Tanggal Kembar</option>
                                    <option value="tanggal_khusus">Tanggal Khusus</option>
                                </select>
                            </div>
                        </div>
                        <div class="field-group" x-show="tipe === 'hari_mingguan'">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Pilih Hari <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar-days" class="w-3.5 h-3.5"></i></div>
                                <select name="hari_ke" x-model="hariKe" :disabled="tipe !== 'hari_mingguan'" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-pink-500">
                                    <option value="1">Senin</option>
                                    <option value="2">Selasa</option>
                                    <option value="3">Rabu</option>
                                    <option value="4">Kamis</option>
                                    <option value="5">Jumat</option>
                                    <option value="6">Sabtu</option>
                                    <option value="7">Minggu</option>
                                </select>
                            </div>
                        </div>
                        <div class="field-group" x-show="tipe === 'tanggal_khusus'" x-cloak>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Khusus <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" id="laranganTanggalKhusus" name="tanggal_khusus" x-model="tanggalKhusus" :disabled="tipe !== 'tanggal_khusus'" placeholder="Pilih tanggal..." class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 bg-white cursor-pointer">
                            </div>
                        </div>
                        <div class="field-group flex items-end" x-show="tipe === 'tanggal_kembar'" x-cloak>
                            <div class="w-full h-[36px] px-3 rounded-lg bg-amber-50 border border-amber-200/70 text-[11px] text-amber-800 font-semibold flex items-center">
                                Otomatis tiap 1/1, 2/2, ..., 12/12
                            </div>
                        </div>
                    </div>

                    <!-- Berlaku Untuk (Compact Searchable Multi-Select) -->
                    <div class="field-group" @click.away="openBerlaku = false">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-[11px] font-bold text-slate-700">Berlaku Untuk <span class="text-rose-500">*</span></label>
                            <span x-show="selectedBerlaku.length > 0" class="text-[10px] font-bold" style="color: {{ $themeColor1 }};" x-text="selectedBerlaku.length + ' dipilih'"></span>
                        </div>
                        <div @click="openBerlaku = !openBerlaku"
                             class="min-h-[38px] px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white flex flex-wrap items-center justify-between gap-1.5 cursor-pointer hover:border-slate-300 transition">
                            <div class="flex flex-wrap items-center gap-1 flex-1 min-w-0">
                                <span x-show="selectedBerlaku.length === 0" class="text-xs text-slate-400">Pilih kategori kerja / divisi / jabatan...</span>
                                <template x-for="val in selectedBerlaku" :key="'b-' + val">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold text-white"
                                          style="background-color: {{ $themeColor1 }};">
                                        <span x-text="val"></span>
                                        <button type="button" @click.stop="toggleItem(selectedBerlaku, val)" class="opacity-80 hover:opacity-100 cursor-pointer leading-none">&times;</button>
                                    </span>
                                </template>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openBerlaku ? 'rotate-180' : ''"></i>
                        </div>
                        <template x-for="val in selectedBerlaku" :key="'hb-' + val">
                            <input type="hidden" name="berlaku_untuk[]" :value="val">
                        </template>

                        <div x-show="openBerlaku" x-cloak class="mt-1.5 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-slate-100 bg-slate-50/70">
                                <input type="text" x-model="searchBerlaku" placeholder="Cari kategori, divisi, atau jabatan..."
                                       class="w-full h-8 px-2.5 text-xs rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-pink-500">
                            </div>
                            <div class="max-h-44 overflow-y-auto divide-y divide-slate-100">
                                @foreach($targetGroups as $grpLbl => $grpOpts)
                                    @if(!empty($grpOpts))
                                        <div class="px-2.5 py-1.5 bg-slate-50/50 text-[9.5px] font-extrabold uppercase tracking-wider text-slate-400">{{ $grpLbl }}</div>
                                        @foreach($grpOpts as $opt)
                                            <button type="button"
                                                    x-show="searchBerlaku.trim() === '' || @js(strtolower($opt)).includes(searchBerlaku.trim().toLowerCase())"
                                                    @click="toggleItem(selectedBerlaku, @js($opt))"
                                                    :class="selectedBerlaku.includes(@js($opt)) ? 'bg-pink-50/70 text-slate-900 font-bold' : 'text-slate-700 hover:bg-slate-50 font-medium'"
                                                    class="w-full px-3 py-1.5 text-left text-xs flex items-center justify-between gap-2 transition cursor-pointer">
                                                <span>{{ $opt }}</span>
                                                <span x-show="selectedBerlaku.includes(@js($opt))" class="text-[11px] font-extrabold" style="color: {{ $themeColor1 }};">✓</span>
                                            </button>
                                        @endforeach
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Dikecualikan (Compact Searchable Multi-Select) -->
                    <div class="field-group" @click.away="openKecuali = false">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-[11px] font-bold text-slate-700">Dikecualikan <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <span x-show="selectedKecuali.length > 0" class="text-[10px] font-bold text-slate-600" x-text="selectedKecuali.length + ' dikecualikan'"></span>
                        </div>
                        <div @click="openKecuali = !openKecuali"
                             class="min-h-[38px] px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white flex flex-wrap items-center justify-between gap-1.5 cursor-pointer hover:border-slate-300 transition">
                            <div class="flex flex-wrap items-center gap-1 flex-1 min-w-0">
                                <span x-show="selectedKecuali.length === 0" class="text-xs text-slate-400">Pilih yang dikecualikan (jika ada)...</span>
                                <template x-for="val in selectedKecuali" :key="'k-' + val">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-700 text-white">
                                        <span x-text="val"></span>
                                        <button type="button" @click.stop="toggleItem(selectedKecuali, val)" class="opacity-80 hover:opacity-100 cursor-pointer leading-none">&times;</button>
                                    </span>
                                </template>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="openKecuali ? 'rotate-180' : ''"></i>
                        </div>
                        <template x-for="val in selectedKecuali" :key="'hk-' + val">
                            <input type="hidden" name="dikecualikan[]" :value="val">
                        </template>

                        <div x-show="openKecuali" x-cloak class="mt-1.5 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-slate-100 bg-slate-50/70">
                                <input type="text" x-model="searchKecuali" placeholder="Cari yang dikecualikan..."
                                       class="w-full h-8 px-2.5 text-xs rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-pink-500">
                            </div>
                            <div class="max-h-44 overflow-y-auto divide-y divide-slate-100">
                                @foreach($excludeGroups as $grpLbl => $grpOpts)
                                    @if(!empty($grpOpts))
                                        <div class="px-2.5 py-1.5 bg-slate-50/50 text-[9.5px] font-extrabold uppercase tracking-wider text-slate-400">{{ $grpLbl }}</div>
                                        @foreach($grpOpts as $opt)
                                            <button type="button"
                                                    x-show="searchKecuali.trim() === '' || @js(strtolower($opt)).includes(searchKecuali.trim().toLowerCase())"
                                                    @click="toggleItem(selectedKecuali, @js($opt))"
                                                    :class="selectedKecuali.includes(@js($opt)) ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-700 hover:bg-slate-50 font-medium'"
                                                    class="w-full px-3 py-1.5 text-left text-xs flex items-center justify-between gap-2 transition cursor-pointer">
                                                <span>{{ $opt }}</span>
                                                <span x-show="selectedKecuali.includes(@js($opt))" class="text-[11px] font-extrabold text-slate-700">✓</span>
                                            </button>
                                        @endforeach
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Hapus data ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: 'Ya, Hapus!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });

    $(document).on('click', '.btnEditLarangan', function () {
        const d = $(this).data();
        window.dispatchEvent(new CustomEvent('larangan-edit', {
            detail: {
                id: d.id,
                nama_aturan: d.nama || '',
                tipe_aturan: d.tipe || 'hari_mingguan',
                hari_ke: String(d.hari || '1'),
                tanggal_khusus: d.tanggal || '',
                berlaku_untuk: d.berlaku || '',
                dikecualikan: d.dikecualikan || '',
            }
        }));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalLarangan'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '.btnEditLibur', function () {
        const d = $(this).data();
        window.dispatchEvent(new CustomEvent('libur-edit', {
            detail: {
                id: d.id,
                tanggal: d.tanggal || '',
                tanggal_selesai: d.tanggalSelesai || '',
                nama: d.nama || '',
                cakupan: d.cakupan || 'semua',
                target: d.target || '',
            }
        }));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalLibur'), { backdrop: 'static', keyboard: false }).show();
    });

    function bindBulkTable({ checkAllId, rowClass, formId, inputsId, countId, btnId, inputName }) {
        function sync() {
            const vals = [];
            $('.' + rowClass + ':checked').each(function () { vals.push($(this).val()); });
            $('#' + countId).text(vals.length);
            $('#' + btnId).prop('disabled', vals.length === 0);
            const box = $('#' + inputsId).empty();
            vals.forEach(v => box.append('<input type="hidden" name="' + inputName + '[]" value="' + v + '">'));
        }
        $('#' + checkAllId).on('change', function () {
            $('.' + rowClass).prop('checked', $(this).is(':checked'));
            sync();
        });
        $(document).on('change', '.' + rowClass, sync);
        $('#' + formId).on('submit', function (e) {
            const cnt = $('.' + rowClass + ':checked').length;
            if (!cnt || !confirm('Hapus ' + cnt + ' data terpilih?')) e.preventDefault();
        });
    }

    bindBulkTable({
        checkAllId: 'checkAllLarangan', rowClass: 'larangan-check',
        formId: 'formBulkLarangan', inputsId: 'bulkLaranganInputs',
        countId: 'countBulkLarangan', btnId: 'btnBulkLarangan', inputName: 'ids'
    });
    bindBulkTable({
        checkAllId: 'checkAllLibur', rowClass: 'libur-check',
        formId: 'formBulkLibur', inputsId: 'bulkLiburInputs',
        countId: 'countBulkLibur', btnId: 'btnBulkLibur', inputName: 'keys'
    });
</script>
@endpush
