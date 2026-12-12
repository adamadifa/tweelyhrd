@extends('layouts.app')
@section('titlepage', 'Data Kategori Kerja')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalKategori = $kategori->count();
    $totalAktif = $kategori->where('is_aktif', true)->count();
    $totalKaryawan = $kategori->sum('karyawan_count');
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ viewMode: 'list' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="layers" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Data Kategori Kerja</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Master kategori pola kerja karyawan (jam baku, aturan mingguan/shift, dan pemetaan ke jabatan &amp; karyawan)</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Master Data</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Kategori Kerja</span>
            </nav>
            <button type="button" id="btnAddKategori"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Kategori</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Kategori</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalKategori }}</span>
                    <span class="text-[10px] text-white/55 block">Pola kerja SOP</span>
                </div>
                <i data-lucide="layers" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Kategori Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalAktif }}</span>
                    <span class="text-[10px] text-white/55 block">Tersedia di form karyawan</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Pegawai</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalKaryawan }}</span>
                    <span class="text-[10px] text-white/55 block">Terpetakan ke kategori SOP</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <form action="{{ route('kategori-sop.index') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                <div class="sm:col-span-10 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari Kode atau Nama Kategori Kerja..."
                           class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="sm:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                    </button>
                    @if($q)
                        <a href="{{ route('kategori-sop.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="text-slate-500 text-[11.5px]">
                Menampilkan <strong class="text-slate-800 font-mono-num">{{ $totalKategori }}</strong> kategori kerja
            </div>
            <div class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
        </div>
    </div>

    <!-- 4. FULL-WIDTH CARD LIST VIEW -->
    <div x-show="viewMode === 'list'" class="space-y-2">
        @forelse($kategori as $item)
            <div class="bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Identitas Kategori -->
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl border shrink-0 {{ $item->badgeClasses() }}">
                            <i data-lucide="{{ $item->ikon ?: 'layers' }}" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $item->nama_kategori }}</h3>
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold font-mono-num bg-slate-100 text-slate-600 border border-slate-200/70 shrink-0">{{ $item->kode }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5 mb-0">{{ $item->ringkasan_aturan ?: '-' }}</p>
                        </div>
                    </div>

                    <!-- Jam Kerja Baku -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jam Baku</span>
                        <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 font-mono-num">
                            <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                            @if($item->jam_masuk && $item->jam_pulang)
                                <span>{{ substr($item->jam_masuk, 0, 5) }} – {{ substr($item->jam_pulang, 0, 5) }} WIB</span>
                            @else
                                <span class="text-slate-500 font-sans font-semibold">Berbasis Shift / Fleksibel</span>
                            @endif
                        </div>
                    </div>

                    <!-- Pemetaan Jabatan & Karyawan -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Penggunaan</span>
                        <div class="flex items-center gap-2 text-[11.5px] font-semibold text-slate-700">
                            <span class="inline-flex items-center gap-1"><i data-lucide="users" class="w-3.5 h-3.5 text-slate-400"></i> <strong class="font-mono-num">{{ $item->karyawan_count }}</strong> Karyawan</span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="inline-flex items-center gap-1"><i data-lucide="briefcase" class="w-3.5 h-3.5 text-slate-400"></i> <strong class="font-mono-num">{{ $item->jabatan_count }}</strong> Jabatan</span>
                        </div>
                    </div>

                    <!-- Status & Aksi -->
                    <div class="lg:col-span-2 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-between lg:justify-end gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-bold border {{ $item->is_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-slate-100 text-slate-500 border-slate-200/70' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $item->is_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $item->is_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        <div class="flex items-center gap-1">
                            <button type="button"
                                    class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditKategori"
                                    data-id="{{ $item->id }}"
                                    data-kode="{{ $item->kode }}"
                                    data-nama="{{ $item->nama_kategori }}"
                                    data-jam_masuk="{{ $item->jam_masuk ? substr($item->jam_masuk, 0, 5) : '' }}"
                                    data-jam_pulang="{{ $item->jam_pulang ? substr($item->jam_pulang, 0, 5) : '' }}"
                                    data-ringkasan="{{ $item->ringkasan_aturan }}"
                                    data-warna="{{ $item->warna_badge }}"
                                    data-ikon="{{ $item->ikon }}"
                                    data-keterangan="{{ $item->keterangan }}"
                                    data-aktif="{{ $item->is_aktif ? 1 : 0 }}"
                                    title="Edit Kategori Kerja">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                            <form action="{{ route('kategori-sop.destroy', $item) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="layers" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada data kategori kerja</h4>
            </div>
        @endforelse
    </div>

    <!-- 5. TABLE VIEW -->
    <div x-show="viewMode === 'table'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2"><i data-lucide="layers" class="w-3.5 h-3.5 text-white/80"></i><span class="text-xs font-bold">Daftar Kategori Kerja</span></div>
                                <span class="text-[11px] font-semibold text-white/80 font-mono-num">Total: {{ $totalKategori }} Data</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">Kode</th>
                        <th class="py-2 px-3">Nama Kategori</th>
                        <th class="py-2 px-3">Jam Baku</th>
                        <th class="py-2 px-3">Ringkasan Aturan</th>
                        <th class="py-2 px-3 text-center">Karyawan</th>
                        <th class="py-2 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($kategori as $item)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-1.5 px-3 text-center font-mono-num text-slate-500">{{ $loop->iteration }}</td>
                            <td class="py-1.5 px-3 font-mono-num font-bold text-slate-800">{{ $item->kode }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $item->nama_kategori }}</td>
                            <td class="py-1.5 px-3 font-mono-num text-slate-600">
                                {{ ($item->jam_masuk && $item->jam_pulang) ? substr($item->jam_masuk, 0, 5) . '–' . substr($item->jam_pulang, 0, 5) : 'Shift/Fleksibel' }}
                            </td>
                            <td class="py-1.5 px-3 text-slate-600">{{ $item->ringkasan_aturan ?: '-' }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold text-slate-700">{{ $item->karyawan_count }}</td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditKategori"
                                            data-id="{{ $item->id }}"
                                            data-kode="{{ $item->kode }}"
                                            data-nama="{{ $item->nama_kategori }}"
                                            data-jam_masuk="{{ $item->jam_masuk ? substr($item->jam_masuk, 0, 5) : '' }}"
                                            data-jam_pulang="{{ $item->jam_pulang ? substr($item->jam_pulang, 0, 5) : '' }}"
                                            data-ringkasan="{{ $item->ringkasan_aturan }}"
                                            data-warna="{{ $item->warna_badge }}"
                                            data-ikon="{{ $item->ikon }}"
                                            data-keterangan="{{ $item->keterangan }}"
                                            data-aktif="{{ $item->is_aktif ? 1 : 0 }}"><i data-lucide="pencil" class="w-3 h-3"></i></button>
                                    <form action="{{ route('kategori-sop.destroy', $item) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-400 text-xs">Tidak ada data kategori kerja.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CREATE/EDIT KATEGORI SOP -->
<div class="modal fade" id="modalKategoriSop" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalKategoriTitle">Tambah Kategori Kerja</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Atur kode, jam kerja baku, dan tampilan badge kategori</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form id="formKategoriSop" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="kategoriMethod" value="POST">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode Kategori <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="kode" id="ks_kode" data-required="Kode kategori wajib diisi" maxlength="40" placeholder="staff_kantor" class="w-full h-[36px] pl-8 pr-3 text-xs font-bold font-mono-num lowercase rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>

                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="nama_kategori" id="ks_nama" data-required="Nama kategori wajib diisi" maxlength="100" placeholder="Staff Kantor" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>

                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Masuk Baku (HH:MM)</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="log-in" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jam_masuk" id="ks_jam_masuk" placeholder="08:00 (opsional)" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>

                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Pulang Baku (HH:MM)</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="log-out" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jam_pulang" id="ks_jam_pulang" placeholder="17:00 (opsional)" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>

                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Warna Badge</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="palette" class="w-3.5 h-3.5"></i></div>
                                <select name="warna_badge" id="ks_warna" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200">
                                    <option value="rose">Rose / Pink</option>
                                    <option value="violet">Violet / Ungu</option>
                                    <option value="sky">Sky / Biru</option>
                                    <option value="emerald">Emerald / Hijau</option>
                                    <option value="amber">Amber / Kuning</option>
                                    <option value="slate">Slate / Abu</option>
                                </select>
                            </div>
                        </div>

                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Ikon Lucide</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i></div>
                                <select name="ikon" id="ks_ikon" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200">
                                    <option value="building-2">building-2 (Kantor)</option>
                                    <option value="video">video (Content Creator)</option>
                                    <option value="radio">radio (Host Live)</option>
                                    <option value="layers">layers (Umum)</option>
                                    <option value="package">package (Warehouse)</option>
                                    <option value="store">store (Store)</option>
                                </select>
                            </div>
                        </div>

                        <div class="field-group sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Ringkasan Aturan</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="info" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="ringkasan_aturan" id="ks_ringkasan" maxlength="160" placeholder="Contoh: 08.00–17.00 WIB · 6 hari kerja/minggu" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>

                        <div class="field-group sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan Detail</label>
                            <textarea name="keterangan" id="ks_keterangan" rows="2" placeholder="Catatan aturan SOP untuk kategori ini..." class="w-full p-2.5 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition"></textarea>
                        </div>

                        <div class="field-group sm:col-span-2">
                            <label class="h-[36px] px-3 rounded-lg border border-slate-200 bg-white flex items-center justify-between cursor-pointer hover:border-slate-300 transition">
                                <span class="text-xs font-semibold text-slate-700">Status Kategori Aktif</span>
                                <input type="checkbox" name="is_aktif" id="ks_aktif" value="1" checked class="rounded border-slate-300 cursor-pointer">
                            </label>
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Kategori</span>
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
    $('#btnAddKategori').on('click', function () {
        $('#modalKategoriTitle').text('Tambah Kategori Kerja');
        $('#formKategoriSop').attr('action', '{{ route('kategori-sop.store') }}');
        $('#kategoriMethod').val('POST');
        $('#ks_kode, #ks_nama, #ks_jam_masuk, #ks_jam_pulang, #ks_ringkasan, #ks_keterangan').val('');
        $('#ks_warna').val('rose').trigger('change');
        $('#ks_ikon').val('layers').trigger('change');
        $('#ks_aktif').prop('checked', true);
        window.TweelyForm.clearAll('#formKategoriSop');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKategoriSop'), { backdrop: 'static', keyboard: false }).show();
    });
    $('.btnEditKategori').on('click', function () {
        const d = $(this).data();
        $('#modalKategoriTitle').text('Edit Kategori Kerja');
        $('#formKategoriSop').attr('action', '/master/kategori-sop/' + d.id);
        $('#kategoriMethod').val('PUT');
        $('#ks_kode').val(d.kode);
        $('#ks_nama').val(d.nama);
        $('#ks_jam_masuk').val(d.jam_masuk || '');
        $('#ks_jam_pulang').val(d.jam_pulang || '');
        $('#ks_ringkasan').val(d.ringkasan || '');
        $('#ks_keterangan').val(d.keterangan || '');
        $('#ks_warna').val(d.warna || 'rose').trigger('change');
        $('#ks_ikon').val(d.ikon || 'layers').trigger('change');
        $('#ks_aktif').prop('checked', Number(d.aktif) === 1);
        window.TweelyForm.clearAll('#formKategoriSop');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKategoriSop'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
