@extends('layouts.app')
@section('titlepage', 'Data Karyawan')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ viewMode: 'list' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="users" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Data Karyawan</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Manajemen data pegawai, jabatan, unit penempatan, dan kategori kerja SOP (Gaji &amp; Tunjangan diatur di menu Payroll)
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Master Data</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Karyawan</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('karyawan.generate-users') }}" method="POST" class="inline-flex m-0"
                      onsubmit="return confirm('Generate akun user untuk {{ $stats['tanpa_akun'] ?? 0 }} karyawan aktif yang belum memiliki akun? (Password default: password123)');">
                    @csrf
                    <button type="submit"
                            @disabled(($stats['tanpa_akun'] ?? 0) === 0)
                            class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed text-slate-700 font-bold text-xs shadow-2xs transition cursor-pointer"
                            title="Generate akun user untuk semua karyawan aktif yang belum punya akun">
                        <i data-lucide="user-plus" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                        <span>Generate All User ({{ $stats['tanpa_akun'] ?? 0 }})</span>
                    </button>
                </form>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalImportKaryawan"
                        class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs shadow-2xs transition cursor-pointer">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Import Excel</span>
                </button>
                <button type="button" id="btnCreateKaryawan"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Karyawan</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC CARDS STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs hover:shadow-md transition duration-200"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-white/15 relative z-10">
            <div class="p-3 sm:p-3.5 flex items-center justify-between group">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Pegawai</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">{{ $stats['total'] }}</span>
                    <span class="text-[10px] text-white/55 block">Aktif: {{ $stats['aktif'] }} orang</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between group">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Staff Kantor</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">{{ $stats['staff_kantor'] }}</span>
                    <span class="text-[10px] text-white/55 block">08.00 – 17.00 WIB</span>
                </div>
                <i data-lucide="building-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between group">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Content Creator</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">{{ $stats['content_creator'] }}</span>
                    <span class="text-[10px] text-white/55 block">4 hari/mgg · 09.00 WIB</span>
                </div>
                <i data-lucide="video" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between group">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Host Live</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">{{ $stats['host_live'] }}</span>
                    <span class="text-[10px] text-white/55 block">6 Shift (TikTok &amp; Shopee)</span>
                </div>
                <i data-lucide="radio" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between group col-span-2 lg:col-span-1">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Nonaktif</span>
                    <span class="text-lg sm:text-xl font-black text-white font-mono-num tabular-nums block leading-tight">{{ $stats['total'] - $stats['aktif'] }}</span>
                    <span class="text-[10px] text-white/55 block">Resign / nonaktif</span>
                </div>
                <i data-lucide="user-x" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR (V2 FULL-WIDTH 12-COL + SELECT2) -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <form action="{{ route('karyawan.index') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                <div class="lg:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari Nama Karyawan / NIK..."
                           class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="lg:col-span-2 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                    <select name="kategori" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Kategori</option>
                        @foreach($kategoriList as $kat)
                            <option value="{{ $kat->kode }}" @selected($kategori === $kat->kode)>{{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></div>
                    <select name="divisi_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Divisi</option>
                        @foreach($divisiList as $d)
                            <option value="{{ $d->id }}" @selected($divisiId == $d->id)>{{ $d->nama_divisi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="briefcase" class="w-3.5 h-3.5"></i></div>
                    <select name="jabatan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800">
                        <option value="">Semua Jabatan</option>
                        @foreach($jabatanList as $j)
                            <option value="{{ $j->id }}" @selected($jabatanId == $j->id)>{{ $j->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-3 text-white font-bold text-xs rounded-lg shadow-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer hover:opacity-90"
                            style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                    </button>
                    @if($q || $kategori || $divisiId || $jabatanId)
                        <a href="{{ route('karyawan.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="text-slate-500 text-[11.5px]">
                Menampilkan <strong class="text-slate-800 font-mono-num">{{ $karyawan->count() }}</strong> dari <strong class="font-mono-num">{{ $karyawan->total() }}</strong> karyawan
            </div>
            <div class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
        </div>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div x-show="viewMode === 'list'" class="space-y-2">
        @forelse($karyawan as $k)
            @php
                $katItem = $kategoriMap->get($k->kategori_kerja);
                $katBadge = [
                    'label' => $katItem?->nama_kategori ?? str_replace('_', ' ', ucfirst($k->kategori_kerja)),
                    'icon'  => $katItem?->ikon ?? 'layers',
                    'cls'   => $katItem?->badgeClasses() ?? 'bg-rose-50 text-rose-700 border-rose-200/70',
                ];
                $initials = collect(explode(' ', trim($k->nama_lengkap)))
                    ->filter()
                    ->take(2)
                    ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                    ->implode('');
            @endphp
            <div class="group bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Identitas Pegawai -->
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="relative shrink-0">
                            @if($k->foto)
                                <img src="{{ asset('storage/' . $k->foto) }}" alt="{{ $k->nama_lengkap }}"
                                     class="w-10 h-10 rounded-xl object-cover border border-slate-200 shadow-2xs">
                            @else
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-extrabold text-xs tracking-tight border border-slate-200/80 bg-slate-50 shadow-2xs"
                                     style="color: {{ $themeColor1 }};">
                                    {{ $initials ?: 'K' }}
                                </div>
                            @endif
                            <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white {{ $k->is_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"
                                  title="{{ $k->is_aktif ? 'Aktif' : 'Nonaktif' }}"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate leading-snug mb-0">{{ $k->nama_lengkap }}</h3>
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider font-mono-num bg-slate-100 text-slate-600 border border-slate-200/70 shrink-0">{{ $k->nik }}</span>
                            </div>
                            <p class="text-[11.5px] text-slate-500 truncate mt-0.5 mb-0">
                                <span class="font-semibold text-slate-700">{{ $k->jabatan->nama_jabatan ?? '-' }}</span>
                                <span class="mx-1 text-slate-300">&bull;</span>
                                <span>{{ $k->divisi->nama_divisi ?? '-' }}</span>
                            </p>
                        </div>
                    </div>

                    <!-- Kategori SOP & Lokasi Cabang -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-wrap lg:flex-col justify-center items-center lg:items-start gap-1.5 lg:gap-1 min-w-0">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10.5px] font-bold leading-tight {{ $katBadge['cls'] }}">
                            <i data-lucide="{{ $katBadge['icon'] }}" class="w-3 h-3 shrink-0"></i>
                            <span>{{ $katBadge['label'] }}</span>
                        </span>
                        <div class="flex items-center gap-1 text-[11px] text-slate-500 truncate max-w-full">
                            <i data-lucide="map-pin" class="w-3 h-3 text-slate-400 shrink-0"></i>
                            <span class="truncate">{{ $k->cabang->nama_cabang ?? 'Kantor Pusat' }}</span>
                        </div>
                    </div>

                    <!-- Kontak & Status Kerja -->
                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-wrap lg:flex-col justify-center items-center lg:items-start gap-x-3 gap-y-1 min-w-0">
                        <div class="flex items-center gap-1.5 text-[11.5px] text-slate-700 font-medium min-w-0">
                            <i data-lucide="phone" class="w-3 h-3 text-slate-400 shrink-0"></i>
                            <span class="font-mono-num truncate">{{ $k->no_hp ?: '-' }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold text-[10px]">{{ $k->status_karyawan ?? 'Tetap' }}</span>
                            @if($k->tanggal_masuk)
                                <span class="text-slate-300">&bull;</span>
                                <span class="inline-flex items-center gap-1 font-mono-num">
                                    <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                                    {{ $k->tanggal_masuk->format('d M Y') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Status & Aksi -->
                    <div class="lg:col-span-2 pt-2.5 lg:pt-0 lg:pl-4 flex flex-col justify-center gap-1.5">
                        <div class="flex items-center justify-between lg:justify-end gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-bold border {{ $k->is_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-slate-100 text-slate-500 border-slate-200/70' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $k->is_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $k->is_aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <div class="flex items-center gap-1">
                                @if(!$k->user)
                                    <form action="{{ route('karyawan.generate-user', $k) }}" method="POST" class="inline-flex m-0 p-0">
                                        @csrf
                                        <button type="submit" class="w-7 h-7 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-600 border border-sky-200/60 flex items-center justify-center transition cursor-pointer" title="Generate Akun Login Karyawan">
                                            <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                @endif
                                <button type="button" data-id="{{ $k->id }}" class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditKaryawan" title="Edit Karyawan">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </button>
                                <form action="{{ route('karyawan.destroy', $k) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus Karyawan">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="flex justify-start lg:justify-end">
                            @if($k->user)
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50/70 border border-emerald-200/60 px-1.5 py-0.5 rounded max-w-full truncate" title="Akun login: {{ $k->user->email }}">
                                    <i data-lucide="user-check" class="w-3 h-3 shrink-0"></i>
                                    <span class="truncate font-mono-num">{{ $k->user->email }}</span>
                                </span>
                            @else
                                <span class="text-[10px] text-slate-400 italic">Belum ada akun login</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="users" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada data karyawan</h4>
                <p class="text-xs text-slate-400 mt-0.5">Klik "Tambah Karyawan" untuk mulai mengisi data pegawai.</p>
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
                                <div class="flex items-center gap-2"><i data-lucide="users" class="w-3.5 h-3.5 text-white/80"></i><span class="text-xs font-bold">Daftar Data Karyawan</span></div>
                                <span class="text-[11px] font-semibold text-white/80 font-mono-num">Total: {{ $karyawan->total() }} Data</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">NIK</th>
                        <th class="py-2 px-3">Nama Lengkap</th>
                        <th class="py-2 px-3">Divisi &amp; Jabatan</th>
                        <th class="py-2 px-3">Kategori Kerja</th>
                        <th class="py-2 px-3">Status</th>
                        <th class="py-2 px-3">No. HP</th>
                        <th class="py-2 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($karyawan as $k)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-1.5 px-3 text-center font-mono-num text-slate-500">{{ $karyawan->firstItem() + $loop->index }}</td>
                            <td class="py-1.5 px-3 font-mono-num font-bold text-slate-800">{{ $k->nik }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $k->nama_lengkap }}</td>
                            <td class="py-1.5 px-3 text-slate-600">{{ $k->jabatan->nama_jabatan ?? '-' }} ({{ $k->divisi->kode_divisi ?? '-' }})</td>
                            <td class="py-1.5 px-3"><span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10.5px]">{{ $k->kategori_kerja }}</span></td>
                            <td class="py-1.5 px-3"><span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $k->is_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $k->status_karyawan }}</span></td>
                            <td class="py-1.5 px-3 font-mono-num text-slate-600">{{ $k->no_hp ?? '-' }}</td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    @if(!$k->user)
                                        <form action="{{ route('karyawan.generate-user', $k) }}" method="POST" class="inline-flex m-0 p-0">
                                            @csrf
                                            <button type="submit" class="w-6 h-6 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-600 flex items-center justify-center cursor-pointer" title="Generate Akun Login"><i data-lucide="user-plus" class="w-3 h-3"></i></button>
                                        </form>
                                    @endif
                                    <button type="button" data-id="{{ $k->id }}" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditKaryawan"><i data-lucide="pencil" class="w-3 h-3"></i></button>
                                    <form action="{{ route('karyawan.destroy', $k) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-400 text-xs">Tidak ada data karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $karyawan->links() }}</div>
</div>

<!-- UNIVERSAL V2 MODAL FOR CREATE & EDIT KARYAWAN -->
<div class="modal fade" id="modalV2Karyawan" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" style="max-width: 780px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs"
                         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="users" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm sm:text-base font-bold text-slate-900 mb-0" id="modalV2KaryawanTitle">Tambah Karyawan</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Lengkapi data pribadi, kontak, bank &amp; penempatan karyawan</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="modal-body p-5 bg-white" id="loadmodalV2Karyawan">
                <div class="py-10 text-center text-xs text-slate-400">Memuat formulir...</div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL IMPORT EXCEL KARYAWAN -->
<div class="modal fade" id="modalImportKaryawan" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-emerald-600 text-white">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Import Data Karyawan (Excel)</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Upload file .xlsx, .xls, atau .csv sesuai template</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="modal-body p-5 bg-white space-y-4">
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-center justify-between gap-3">
                    <div class="text-xs text-slate-600">
                        <div class="font-bold text-slate-800">1. Unduh Template Excel</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Berisi contoh kolom &amp; sheet Referensi (Divisi, Jabatan, Cabang, Kategori).</div>
                    </div>
                    <a href="{{ route('karyawan.import-template') }}"
                       class="shrink-0 h-[34px] px-3 rounded-lg border border-emerald-200 bg-white hover:bg-emerald-50 text-emerald-700 text-xs font-bold inline-flex items-center gap-1.5 transition">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        <span>Template</span>
                    </a>
                </div>

                <form action="{{ route('karyawan.import') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1.5">2. Pilih File Excel / CSV <span class="text-rose-500">*</span></label>
                        <input type="file" name="file" accept=".xlsx,.xls,.csv" required
                               class="block w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-pink-50 file:text-pink-700 hover:file:bg-pink-100 border border-slate-200 rounded-lg cursor-pointer bg-white">
                        <p class="text-[10.5px] text-slate-400 mt-1.5 mb-0">
                            Jika <strong>NIK</strong> sudah terdaftar, data karyawan tersebut otomatis diperbarui.
                        </p>
                    </div>
                    <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                            <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                            <span>Import Data</span>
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
        const modalEl = document.getElementById('modalV2Karyawan');
        function openKaryawanModal(title, url) {
            $('#modalV2KaryawanTitle').text(title);
            $('#loadmodalV2Karyawan').html('<div class="py-10 text-center text-xs text-slate-400">Memuat formulir...</div>');
            bootstrap.Modal.getOrCreateInstance(modalEl, { backdrop: 'static', keyboard: false }).show();
            $('#loadmodalV2Karyawan').load(url);
        }
        $('#btnCreateKaryawan').on('click', function () {
            openKaryawanModal('Tambah Karyawan', '{{ route('karyawan.create') }}');
        });
        $(document).on('click', '.btnEditKaryawan', function () {
            const id = $(this).data('id');
            openKaryawanModal('Edit Data Karyawan', '/master/karyawan/' + id + '/edit');
        });
    })();
</script>
@endpush
