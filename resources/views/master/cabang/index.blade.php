@extends('layouts.app')
@section('titlepage', 'Data Cabang & Lokasi Kantor')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalCabang = $cabang->count();
    $cabangAktif = $cabang->where('is_aktif', true)->count();
    $totalKaryawan = $cabang->sum('karyawan_count');
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ viewMode: 'list' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="map-pinned" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Data Cabang &amp; Lokasi</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola lokasi kantor/outlet beserta titik koordinat GPS dan radius validasi absen</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Master Data</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Cabang</span>
            </nav>
            <button type="button" id="btnAddCabang"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Cabang</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Cabang</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalCabang }}</span>
                    <span class="text-[10px] text-white/55 block">Titik lokasi terdaftar</span>
                </div>
                <i data-lucide="map-pinned" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Cabang Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $cabangAktif }}</span>
                    <span class="text-[10px] text-white/55 block">Siap digunakan presensi</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Karyawan Terassign</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalKaryawan }}</span>
                    <span class="text-[10px] text-white/55 block">Penempatan di cabang</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <form action="{{ route('cabang.index') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                <div class="sm:col-span-10 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari Kode, Nama Cabang, atau Alamat..."
                           class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="sm:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                    </button>
                    @if($q)
                        <a href="{{ route('cabang.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="text-slate-500 text-[11.5px]">
                Menampilkan <strong class="text-slate-800 font-mono-num">{{ $totalCabang }}</strong> lokasi cabang
            </div>
            <div class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
        </div>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div x-show="viewMode === 'list'" class="space-y-2">
        @forelse($cabang as $c)
            <div class="group bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150 {{ !$c->is_aktif ? 'opacity-65' : '' }}">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Identitas Cabang -->
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-black text-[10.5px] font-mono-num tracking-wider border"
                             style="background-color: {{ $themeColor1 }}12; border-color: {{ $themeColor1 }}25; color: {{ $themeColor1 }};">
                            {{ $c->kode_cabang }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $c->nama_cabang }}</h3>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5 mb-0">
                                {{ $c->alamat_cabang ?: 'Alamat belum diisi' }}
                            </p>
                        </div>
                    </div>

                    <!-- Koordinat GPS & Telepon -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-1 min-w-0">
                        <a href="https://maps.google.com/?q={{ $c->lokasi_cabang }}" target="_blank"
                           class="inline-flex items-center gap-1.5 text-[11.5px] font-mono-num font-semibold text-sky-700 hover:underline truncate">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 shrink-0"></i>
                            <span class="truncate">{{ $c->lokasi_cabang }}</span>
                        </a>
                        <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            <i data-lucide="phone" class="w-3 h-3 text-slate-400 shrink-0"></i>
                            <span class="font-mono-num truncate">{{ $c->telepon_cabang ?: '-' }}</span>
                        </div>
                    </div>

                    <!-- Radius & Personel -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-1 min-w-0">
                        <div class="flex items-center gap-1.5 text-[11.5px] font-semibold text-slate-700">
                            <i data-lucide="radar" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                            <span>Radius: <strong class="font-mono-num text-slate-900">{{ $c->radius_cabang }} m</strong></span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            <i data-lucide="users" class="w-3 h-3 text-slate-400 shrink-0"></i>
                            <span><strong class="font-mono-num text-slate-700">{{ $c->karyawan_count }}</strong> Karyawan</span>
                        </div>
                    </div>

                    <!-- Status & Aksi -->
                    <div class="lg:col-span-2 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-between lg:justify-end gap-2">
                        <form action="{{ route('aturan.toggle', ['cabang', $c->id]) }}" method="POST" class="inline-flex m-0 p-0">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-bold border cursor-pointer transition {{ $c->is_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200/70 hover:bg-slate-200' }}"
                                    title="Klik untuk ubah status">
                                <span class="w-1.5 h-1.5 rounded-full {{ $c->is_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $c->is_aktif ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>
                        <div class="flex items-center gap-1">
                            <button type="button" class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditCabang"
                                    data-id="{{ $c->id }}" data-kode="{{ $c->kode_cabang }}" data-nama="{{ $c->nama_cabang }}"
                                    data-alamat="{{ $c->alamat_cabang }}" data-telp="{{ $c->telepon_cabang }}"
                                    data-lokasi="{{ $c->lokasi_cabang }}" data-radius="{{ $c->radius_cabang }}"
                                    title="Edit Cabang">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                            <form action="{{ route('cabang.destroy', $c) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus Cabang">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="map-pinned" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada data cabang</h4>
                <p class="text-xs text-slate-400 mt-0.5">Klik "Tambah Cabang" untuk menambahkan lokasi kantor.</p>
            </div>
        @endforelse
    </div>

    <!-- 5. TABLE VIEW -->
    <div x-show="viewMode === 'table'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="8" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="map-pinned" class="w-3.5 h-3.5 text-white/80"></i> Daftar Cabang &amp; Lokasi Kantor</span>
                                <span class="text-[11px] font-mono-num text-white/80">Total: {{ $totalCabang }} Cabang</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">Kode</th>
                        <th class="py-2 px-3">Nama Cabang &amp; Alamat</th>
                        <th class="py-2 px-3">Koordinat GPS</th>
                        <th class="py-2 px-3 text-center">Radius</th>
                        <th class="py-2 px-3 text-center">Karyawan</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($cabang as $c)
                        <tr class="hover:bg-slate-50/80 transition-colors {{ !$c->is_aktif ? 'opacity-60' : '' }}">
                            <td class="py-1.5 px-3 text-center font-mono-num text-slate-500">{{ $loop->iteration }}</td>
                            <td class="py-1.5 px-3 font-mono-num font-bold text-slate-800">{{ $c->kode_cabang }}</td>
                            <td class="py-1.5 px-3">
                                <div class="font-semibold text-slate-900">{{ $c->nama_cabang }}</div>
                                <div class="text-[11px] text-slate-500 whitespace-normal max-w-md">{{ $c->alamat_cabang ?? '-' }}</div>
                            </td>
                            <td class="py-1.5 px-3 font-mono-num text-slate-600">
                                <a href="https://maps.google.com/?q={{ $c->lokasi_cabang }}" target="_blank" class="text-sky-700 hover:underline inline-flex items-center gap-1">
                                    <i data-lucide="map-pin" class="w-3 h-3"></i><span>{{ $c->lokasi_cabang }}</span>
                                </a>
                            </td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold text-slate-800">{{ $c->radius_cabang }} m</td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold text-slate-700">{{ $c->karyawan_count }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('aturan.toggle', ['cabang', $c->id]) }}" method="POST" class="inline-flex m-0 p-0">@csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10.5px] font-bold cursor-pointer {{ $c->is_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $c->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 inline-flex items-center justify-center cursor-pointer btnEditCabang"
                                            data-id="{{ $c->id }}" data-kode="{{ $c->kode_cabang }}" data-nama="{{ $c->nama_cabang }}"
                                            data-alamat="{{ $c->alamat_cabang }}" data-telp="{{ $c->telepon_cabang }}"
                                            data-lokasi="{{ $c->lokasi_cabang }}" data-radius="{{ $c->radius_cabang }}">
                                        <i data-lucide="pencil" class="w-3 h-3"></i>
                                    </button>
                                    <form action="{{ route('cabang.destroy', $c) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-400 text-xs">Belum ada cabang ditambahkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CABANG + LEAFLET PICKER -->
<div class="modal fade" id="modalCabang" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 720px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});"><i data-lucide="map-pinned" class="w-4 h-4"></i></div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalCabangTitle">Tambah Cabang</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Tentukan informasi cabang, koordinat GPS &amp; radius absen</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('cabang.store') }}" method="POST" id="formCabang" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="cabangMethod" value="POST">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode Cabang <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="kode_cabang" id="cb_kode" data-required="Kode wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num uppercase font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Cabang <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_cabang" id="cb_nama" data-required="Nama wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Koordinat (Lat,Lng) <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="lokasi_cabang" id="cb_lokasi" value="-7.327400,108.220700" data-required="Koordinat wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Radius Absen (Meter) <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="radar" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="radius_cabang" id="cb_radius" value="100" min="10" max="5000" data-required="Radius wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Telepon</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="phone" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="telepon_cabang" id="cb_telp" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Alamat</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="map" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="alamat_cabang" id="cb_alamat" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition"></div>
                        </div>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold text-slate-600 mb-1">Klik pada peta untuk memilih titik lokasi kantor:</div>
                        <div id="cabangMap" class="w-full h-56 rounded-xl border border-slate-200 z-0"></div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Cabang</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    let cbMap = null, cbMarker = null, cbCircle = null;
    function initCabangMap(lat, lng, radius) {
        setTimeout(() => {
            if (!cbMap) {
                cbMap = L.map('cabangMap').setView([lat, lng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(cbMap);
                cbMarker = L.marker([lat, lng]).addTo(cbMap);
                cbCircle = L.circle([lat, lng], { radius: radius, color: '{{ $themeColor1 }}', fillOpacity: 0.15 }).addTo(cbMap);
                cbMap.on('click', function (e) {
                    const nLat = e.latlng.lat.toFixed(6), nLng = e.latlng.lng.toFixed(6);
                    $('#cb_lokasi').val(nLat + ',' + nLng);
                    cbMarker.setLatLng([nLat, nLng]);
                    cbCircle.setLatLng([nLat, nLng]);
                });
            } else {
                cbMap.invalidateSize();
                cbMap.setView([lat, lng], 16);
                cbMarker.setLatLng([lat, lng]);
                cbCircle.setLatLng([lat, lng]).setRadius(radius);
            }
        }, 250);
    }

    $('#cb_radius').on('input', function () {
        if (cbCircle) cbCircle.setRadius(parseInt(this.value) || 100);
    });

    $('#btnAddCabang').on('click', () => {
        $('#modalCabangTitle').text('Tambah Cabang');
        $('#formCabang').attr('action', '{{ route('cabang.store') }}');
        $('#cabangMethod').val('POST');
        $('#formCabang')[0].reset();
        $('#cb_lokasi').val('-7.327400,108.220700');
        $('#cb_radius').val(100);
        window.TweelyForm.clearAll('#formCabang');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCabang'), { backdrop: 'static', keyboard: false }).show();
        initCabangMap(-7.3274, 108.2207, 100);
    });

    $(document).on('click', '.btnEditCabang', function () {
        const d = $(this).data();
        $('#modalCabangTitle').text('Edit Cabang');
        $('#formCabang').attr('action', '/master/cabang/' + d.id);
        $('#cabangMethod').val('PUT');
        $('#cb_kode').val(d.kode); $('#cb_nama').val(d.nama);
        $('#cb_alamat').val(d.alamat); $('#cb_telp').val(d.telp);
        $('#cb_lokasi').val(d.lokasi); $('#cb_radius').val(d.radius);
        window.TweelyForm.clearAll('#formCabang');
        const parts = String(d.lokasi || '-7.3274,108.2207').split(',');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCabang'), { backdrop: 'static', keyboard: false }).show();
        initCabangMap(parseFloat(parts[0]) || -7.3274, parseFloat(parts[1]) || 108.2207, parseInt(d.radius) || 100);
    });
</script>
@endpush
