@extends('layouts.app')
@section('titlepage', 'Shift & Tarif Host Live')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ viewMode: 'table' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="radio" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Shift &amp; Tarif Host Live</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                6 Shift harian (Shopee &amp; TikTok) serta override tarif khusus per host (seperti Adelia &amp; Istiza)
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Master Data</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Shift &amp; Tarif Host</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnAddShift"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition cursor-pointer">
                    <i data-lucide="plus" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                    <span>Tambah Shift / Sesi</span>
                </button>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAddRate"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Tarif Khusus Host</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Shift / Hari</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $shifts->count() }} Shift</span>
                    <span class="text-[10px] text-white/55 block">05.00 – 00.30 WIB (3 jam/shift)</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Jam Tayang</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $shifts->sum('durasi_jam') }} Jam</span>
                    <span class="text-[10px] text-white/55 block">Berlaku Shopee &amp; TikTok</span>
                </div>
                <i data-lucide="tv" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Tarif Khusus Host</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $specialRates->count() }} Aturan</span>
                    <span class="text-[10px] text-white/55 block">Override tarif per karyawan</span>
                </div>
                <i data-lucide="sparkles" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. TABEL MASTER 6 SHIFT -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="8" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2"><i data-lucide="clock" class="w-3.5 h-3.5 text-white/80"></i><span class="text-xs font-bold">Jadwal &amp; Upah Default 6 Shift Host Live</span></div>
                                <span class="text-[11px] font-semibold text-white/80 font-mono-num">SOP TWEELYFORBAG</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-16">Shift</th>
                        <th class="py-2 px-3">Nama Shift</th>
                        <th class="py-2 px-3 text-center">Jam Kerja</th>
                        <th class="py-2 px-3 text-center">Durasi</th>
                        <th class="py-2 px-3 text-center">Petugas Default</th>
                        <th class="py-2 px-3 text-right">Upah Default</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($shifts as $s)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold text-slate-800">{{ $s->shift_ke }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">
                                {{ $s->nama_shift }}
                                @if($s->lintas_hari)
                                    <span class="ml-1.5 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">Lintas Hari</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ substr($s->jam_mulai, 0, 5) }} – {{ substr($s->jam_selesai, 0, 5) }} WIB</td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ $s->durasi_jam }} jam</td>
                            <td class="py-1.5 px-3 text-center"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-slate-700">{{ $s->kode_petugas_default ?? '-' }}</span></td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-slate-900">Rp {{ number_format($s->upah_default, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('aturan.toggle', ['shift', $s->id]) }}" method="POST" class="inline-flex m-0 p-0">
                                    @csrf
                                    <button type="submit" class="px-2 py-0.5 rounded-full text-[10.5px] font-bold cursor-pointer transition {{ $s->is_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                                        {{ $s->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-1.5 px-3 text-center">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 inline-flex items-center justify-center cursor-pointer btnEditShift"
                                            data-id="{{ $s->id }}" data-ke="{{ $s->shift_ke }}" data-nama="{{ $s->nama_shift }}"
                                            data-mulai="{{ substr($s->jam_mulai, 0, 5) }}" data-selesai="{{ substr($s->jam_selesai, 0, 5) }}"
                                            data-durasi="{{ $s->durasi_jam }}" data-upah="{{ $s->upah_default }}"
                                            data-petugas="{{ $s->kode_petugas_default }}" data-lintas="{{ $s->lintas_hari ? 1 : 0 }}">
                                        <i data-lucide="pencil" class="w-3 h-3"></i>
                                    </button>
                                    <form action="{{ route('host-shifts.destroy', $s) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer" title="Hapus Shift">
                                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. TABEL TARIF KHUSUS PER HOST -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2"><i data-lucide="sparkles" class="w-3.5 h-3.5 text-white/80"></i><span class="text-xs font-bold">Ketentuan Khusus Upah Host Live (Override per Karyawan)</span></div>
                                <span class="text-[11px] font-semibold text-white/80 font-mono-num">Total: {{ $specialRates->count() }} Data</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">Nama Host Live</th>
                        <th class="py-2 px-3">Shift</th>
                        <th class="py-2 px-3 text-right">Upah Khusus</th>
                        <th class="py-2 px-3">Keterangan</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($specialRates as $r)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 text-center font-mono-num text-slate-500">{{ $loop->iteration }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $r->karyawan->nama_lengkap ?? '-' }}</td>
                            <td class="py-1.5 px-3">Shift {{ $r->shift->shift_ke ?? '-' }} ({{ $r->shift->nama_shift ?? '' }})</td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold text-emerald-700">Rp {{ number_format($r->upah_khusus, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-slate-500">{{ $r->keterangan ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('aturan.toggle', ['shift_rate', $r->id]) }}" method="POST" class="inline-flex m-0 p-0">
                                    @csrf
                                    <button type="submit" class="px-2 py-0.5 rounded-full text-[10.5px] font-bold cursor-pointer transition {{ $r->is_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                                        {{ $r->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('host-shifts.rates.destroy', $r) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400 text-xs">Belum ada tarif khusus host. Tambahkan karyawan Host Live terlebih dahulu di Master Karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL EDIT SHIFT -->
<div class="modal fade" id="modalEditShift" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalShiftTitle">Pengaturan Shift</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-shifts.store') }}" method="POST" id="formEditShift" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="sh_method" value="POST">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Shift Ke- <span class="text-rose-500">*</span></label>
                            <input type="number" name="shift_ke" id="sh_ke" min="1" data-required="Nomor shift wajib diisi" class="w-full h-[36px] px-3 text-xs font-mono-num font-bold text-right rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                        <div class="field-group sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Shift <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="radio" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="nama_shift" id="sh_nama" data-required="Nama Shift wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Mulai <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                                <input type="time" name="jam_mulai" id="sh_mulai" data-required="Jam mulai wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Selesai <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                                <input type="time" name="jam_selesai" id="sh_selesai" data-required="Jam selesai wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Durasi (Jam) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="timer" class="w-3.5 h-3.5"></i></div>
                                <input type="number" name="durasi_jam" id="sh_durasi" min="1" data-required="Durasi wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Upah Default (Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="upah_default" id="sh_upah" data-required="Upah wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode Petugas</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="barcode" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="kode_petugas_default" id="sh_petugas" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num uppercase rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="lintas_hari" id="sh_lintas" value="1" class="rounded border-slate-300">
                        <span>Shift lintas tengah malam (selesai esok hari)</span>
                    </label>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Shift</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ADD TARIF KHUSUS -->
<div class="modal fade" id="modalAddRate" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Tambah Tarif Khusus Host Live</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-shifts.rates.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Host Live <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="karyawan_id" data-required="Pilih Host Live terlebih dahulu" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            <option value="">-- Pilih Host Live --</option>
                            @foreach($hosts as $h)
                                <option value="{{ $h->id }}">{{ $h->nama_lengkap }} ({{ $h->nik }})</option>
                            @endforeach
                        </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Shift <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="radio" class="w-3.5 h-3.5"></i></div>
                                <select name="host_shift_id" data-required="Shift wajib dipilih" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                                @foreach($shifts as $s)
                                    <option value="{{ $s->id }}">Shift {{ $s->shift_ke }} ({{ substr($s->jam_mulai, 0, 5) }})</option>
                                @endforeach
                            </select>
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Upah Khusus (Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="upah_khusus" data-required="Nominal upah khusus wajib diisi" placeholder="70.000" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="keterangan" placeholder="Misal: Ketentuan khusus SOP Adelia & Istiza" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Tarif</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $('#btnAddShift').on('click', function () {
        $('#modalShiftTitle').text('Tambah Shift / Sesi Host Live');
        $('#formEditShift').attr('action', '{{ route('host-shifts.store') }}');
        $('#sh_method').val('POST');
        $('#formEditShift')[0].reset();
        $('#sh_ke').val({{ ($shifts->max('shift_ke') ?? 0) + 1 }});
        $('#sh_durasi').val(3);
        window.setMoneyVal('#sh_upah', 50000);
        $('#sh_lintas').prop('checked', false);
        window.TweelyForm.clearAll('#formEditShift');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditShift'), { backdrop: 'static', keyboard: false }).show();
    });

    $('.btnEditShift').on('click', function () {
        const d = $(this).data();
        $('#modalShiftTitle').text('Edit Pengaturan Shift');
        $('#formEditShift').attr('action', '/master/host-shifts/' + d.id);
        $('#sh_method').val('PUT');
        $('#sh_ke').val(d.ke);
        $('#sh_nama').val(d.nama); $('#sh_mulai').val(d.mulai); $('#sh_selesai').val(d.selesai);
        $('#sh_durasi').val(d.durasi); window.setMoneyVal('#sh_upah', d.upah); $('#sh_petugas').val(d.petugas);
        $('#sh_lintas').prop('checked', d.lintas == 1);
        window.TweelyForm.clearAll('#formEditShift');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditShift'), { backdrop: 'static', keyboard: false }).show();
    });
    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Hapus tarif khusus?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: 'Ya, Hapus!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
</script>
@endpush
