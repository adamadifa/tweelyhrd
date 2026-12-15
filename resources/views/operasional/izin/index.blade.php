@extends('layouts.app')
@section('titlepage', 'Izin, Sakit & Cuti')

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
                <i data-lucide="calendar-off" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Izin, Sakit &amp; Cuti</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Validasi otomatis Hari Larangan Izin SOP, bentrok sedivisi, dan batas pengajuan H-1
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Operasional</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Izin &amp; Cuti</span>
            </nav>
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalIzin"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs cursor-pointer hover:opacity-90 transition"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Ajukan Izin / Cuti</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Ajuan</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['total'] }}</span>
                    <span class="text-[10px] text-white/55 block">Semua jenis</span>
                </div>
                <i data-lucide="file-text" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Menunggu Approval</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['pending'] }}</span>
                    <span class="text-[10px] text-white/55 block">Perlu ditinjau HRD</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Disetujui</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['disetujui'] }}</span>
                    <span class="text-[10px] text-white/55 block">Tervalidasi</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Tanpa Surat Dokter</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['tanpa_surat'] }}</span>
                    <span class="text-[10px] text-white/55 block">Poin hanya jika larangan/bentrok</span>
                </div>
                <i data-lucide="alert-triangle" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 2B. TAB MENU KATEGORI AJUAN -->
    @php
        $izinTabs = [
            'semua' => ['label' => 'Semua Ajuan', 'icon' => 'layers'],
            'izin' => ['label' => 'Izin', 'icon' => 'file-text'],
            'sakit' => ['label' => 'Sakit', 'icon' => 'heart-pulse'],
            'cuti' => ['label' => 'Cuti', 'icon' => 'palmtree'],
            'pulang_cepat' => ['label' => 'Pulang Cepat', 'icon' => 'log-out'],
        ];
    @endphp
    <div class="flex flex-wrap items-center gap-1.5 p-1.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
        @foreach($izinTabs as $tKey => $tMeta)
            @php $isActiveTab = ($tab ?? 'semua') === $tKey; @endphp
            <a href="{{ route('izin.index', array_filter(['tab' => $tKey === 'semua' ? null : $tKey, 'status' => $status, 'karyawan_id' => $karyawanId, 'divisi_id' => $divisiId])) }}"
               class="inline-flex items-center gap-1.5 h-[32px] px-3.5 rounded-lg text-xs transition {{ $isActiveTab ? 'text-white font-bold shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-semibold' }}"
               @if($isActiveTab) style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});" @endif>
                <i data-lucide="{{ $tMeta['icon'] }}" class="w-3.5 h-3.5"></i>
                <span>{{ $tMeta['label'] }}</span>
                @if(($tabCounts[$tKey] ?? 0) > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono-num font-extrabold bg-amber-400 text-slate-950 shadow-2xs">
                        {{ $tabCounts[$tKey] }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>

    <!-- 3. FILTER TOOLBAR + VIEW SWITCHER -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <form action="{{ route('izin.index') }}" method="GET" class="w-full">
            <input type="hidden" name="tab" value="{{ $tab ?? 'semua' }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                <div class="lg:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                    <select name="karyawan_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        <option value="">Semua Karyawan</option>
                        @foreach($karyawanList as $k)
                            <option value="{{ $k->id }}" @selected((string)$karyawanId === (string)$k->id)>{{ $k->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></div>
                    <select name="divisi_id" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        <option value="">Semua Divisi</option>
                        @foreach($divisiList as $dv)
                            <option value="{{ $dv->id }}" @selected((string)$divisiId === (string)$dv->id)>{{ $dv->nama_divisi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="filter" class="w-3.5 h-3.5"></i></div>
                    <select name="status" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        <option value="">Semua Status</option>
                        <option value="pending" @selected($status === 'pending')>Pending</option>
                        <option value="disetujui" @selected($status === 'disetujui')>Disetujui</option>
                        <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
                    </select>
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Filter</span>
                    </button>
                    @if($status || $karyawanId || $divisiId)
                        <a href="{{ route('izin.index', array_filter(['tab' => ($tab ?? 'semua') === 'semua' ? null : $tab])) }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="text-slate-500 text-[11.5px]">
                Menampilkan <strong class="text-slate-800 font-mono-num">{{ $izin->count() }}</strong> dari <strong class="font-mono-num">{{ $izin->total() }}</strong> pengajuan
            </div>
            <div class="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'list' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="layout-list" class="w-3.5 h-3.5"></i><span>Kartu</span></button>
                <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'text-white shadow-2xs font-bold' : 'text-slate-500'" :style="viewMode === 'table' ? 'background-color: {{ $themeColor1 }};' : ''" class="flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] transition cursor-pointer"><i data-lucide="table-2" class="w-3.5 h-3.5"></i><span>Tabel</span></button>
            </div>
        </div>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div x-show="viewMode === 'list'" class="space-y-2">
        @forelse($izin as $i)
            @php
                $nama = $i->karyawan->nama_lengkap ?? '-';
                $initials = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
            @endphp
            <div class="bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        @if($i->karyawan?->foto)
                            <img src="{{ asset('storage/' . $i->karyawan->foto) }}" alt="{{ $nama }}"
                                 class="w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0 shadow-2xs">
                        @else
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-xs border border-slate-200/80 bg-slate-50 shadow-2xs" style="color: {{ $themeColor1 }};">
                                {{ $initials ?: 'I' }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $nama }}</h3>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono-num text-[10px] font-bold shrink-0">{{ $i->karyawan->divisi->kode_divisi ?? '-' }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 mb-0">
                                <strong class="text-slate-700">{{ $i->masterCuti->nama_cuti ?? str_replace('_', ' ', ucfirst($i->jenis)) }}</strong>
                                <span class="mx-1 text-slate-300">&bull;</span>
                                <span>{{ $i->durasi_tipe === 'setengah_hari' ? '½ Hari' : 'Penuh' }}</span>
                                <span class="mx-1 text-slate-300">&bull;</span>
                                <span>{{ $i->ada_surat_dokter ? 'Surat Dokter' : 'Tanpa Surat' }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-0.5 min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Periode Tanggal</span>
                        <div class="flex items-center gap-1.5 text-xs font-mono-num font-bold text-slate-800">
                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                            <span>{{ $i->tanggal_mulai->format('d/m/Y') }} – {{ $i->tanggal_selesai->format('d/m/Y') }}</span>
                        </div>
                    </div>

                    <div class="lg:col-span-3 py-2 lg:py-0 lg:px-4 flex flex-col justify-center gap-1 min-w-0">
                        <div class="flex flex-wrap gap-1">
                            @if($i->is_hari_larangan)
                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold">Hari Larangan</span>
                            @endif
                            @if($i->is_bentrok_sedivisi)
                                <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">Bentrok Divisi</span>
                            @endif
                            @if($i->is_telat_pengajuan)
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200/70 text-[10px] font-bold">&lt; H-1</span>
                            @endif
                            @if(!$i->peringatan_sop)
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold">Sesuai SOP</span>
                            @endif
                        </div>
                        @if($i->peringatan_sop)
                            <p class="text-[11px] text-rose-600 truncate mb-0" title="{{ $i->peringatan_sop }}">{{ $i->peringatan_sop }}</p>
                        @endif
                    </div>

                    <div class="lg:col-span-2 pt-2.5 lg:pt-0 lg:pl-4 flex items-center justify-between lg:justify-end gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold border {{ $i->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : ($i->status === 'ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200/70' : 'bg-amber-50 text-amber-700 border-amber-200/70') }}">
                            {{ ucfirst($i->status) }}
                        </span>
                        <div class="flex items-center gap-1">
                            @if($i->status === 'pending')
                                <button type="button"
                                        class="btnDetailIzin inline-flex items-center gap-1 h-7 px-2.5 rounded-lg text-white text-[11px] font-bold shadow-2xs hover:opacity-90 cursor-pointer transition"
                                        style="background-color: {{ $themeColor1 }};"
                                        title="Lihat Detail &amp; Approval"
                                        data-id="{{ $i->id }}"
                                        data-karyawan="{{ $i->karyawan->nama_lengkap ?? '-' }}"
                                        data-foto="{{ $i->karyawan?->foto ? asset('storage/' . $i->karyawan->foto) : '' }}"
                                        data-initials="{{ collect(explode(' ', trim($i->karyawan->nama_lengkap ?? 'K')))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'K' }}"
                                        data-divisi="{{ $i->karyawan->divisi->nama_divisi ?? ($i->karyawan->divisi->kode_divisi ?? '-') }}"
                                        data-jenis="{{ $i->masterCuti->nama_cuti ?? str_replace('_', ' ', ucfirst($i->jenis)) }}"
                                        data-kode="{{ $i->masterCuti->kode_cuti ?? $i->jenis }}"
                                        data-periode="{{ $i->tanggal_mulai->format('d/m/Y') }} – {{ $i->tanggal_selesai->format('d/m/Y') }}"
                                        data-durasi="{{ $i->durasi_tipe === 'setengah_hari' ? '½ Hari Kerja' : '1 Hari Penuh' }}"
                                        data-surat="{{ $i->ada_surat_dokter ? 'Ada Surat Dokter' : 'Tanpa Surat Dokter' }}"
                                        data-sop="{{ $i->peringatan_sop ?: 'Sesuai SOP' }}"
                                        data-sop-aman="{{ $i->peringatan_sop ? '0' : '1' }}"
                                        data-alasan="{{ $i->alasan ?: '-' }}"
                                        data-approve-url="{{ route('izin.approve', $i) }}"
                                        data-reject-url="{{ route('izin.reject', $i) }}">
                                    <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i><span>Approve</span>
                                </button>
                            @else
                                <form action="{{ route('izin.cancel', $i) }}" method="POST" class="inline-flex m-0 p-0">@csrf<button type="submit" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200/80 flex items-center justify-center cursor-pointer" title="Batalkan Persetujuan"><i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i></button></form>
                            @endif
                            <form action="{{ route('izin.destroy', $i) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="calendar-off" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada pengajuan izin atau cuti</h4>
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
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="calendar-off" class="w-3.5 h-3.5 text-white/80"></i> Daftar Pengajuan Izin &amp; Cuti</span>
                                <span class="text-[11px] font-mono-num text-white/80">Total: {{ $izin->total() }}</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Karyawan</th>
                        <th class="py-2 px-3">Jenis</th>
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3 text-center">Durasi</th>
                        <th class="py-2 px-3 text-center">Surat Dokter</th>
                        <th class="py-2 px-3">Peringatan SOP</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($izin as $i)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3">
                                @php
                                    $tblNama = $i->karyawan->nama_lengkap ?? '-';
                                    $tblInit = collect(explode(' ', trim($tblNama)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'K';
                                @endphp
                                <div class="flex items-center gap-2">
                                    @if($i->karyawan?->foto)
                                        <img src="{{ asset('storage/' . $i->karyawan->foto) }}" alt="{{ $tblNama }}"
                                             class="w-7 h-7 rounded-lg object-cover border border-slate-200 shrink-0 shadow-2xs">
                                    @else
                                        <div class="w-7 h-7 rounded-lg flex items-center justify-center font-extrabold text-[10px] border border-slate-200/80 bg-slate-50 shrink-0" style="color: {{ $themeColor1 }};">
                                            {{ $tblInit }}
                                        </div>
                                    @endif
                                    <div>
                                        <span class="font-semibold text-slate-800">{{ $tblNama }}</span>
                                        <span class="text-[10.5px] text-slate-400">({{ $i->karyawan->divisi->kode_divisi ?? '-' }})</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-1.5 px-3 font-bold">
                                {{ $i->masterCuti->nama_cuti ?? str_replace('_', ' ', ucfirst($i->jenis)) }}
                                @if($i->masterCuti)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono-num text-[10px]">{{ $i->masterCuti->kode_cuti }}</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 font-mono-num">{{ $i->tanggal_mulai->format('d/m/Y') }} – {{ $i->tanggal_selesai->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3 text-center">{{ $i->durasi_tipe === 'setengah_hari' ? '½ Hari' : 'Penuh' }}</td>
                            <td class="py-1.5 px-3 text-center">{{ $i->ada_surat_dokter ? 'Ada' : 'Tidak' }}</td>
                            <td class="py-1.5 px-3 whitespace-normal max-w-xs">
                                <div class="flex flex-wrap gap-1 mb-0.5">
                                    @if($i->is_hari_larangan)
                                        <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold">Hari Larangan</span>
                                    @endif
                                    @if($i->is_bentrok_sedivisi)
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">Bentrok Divisi</span>
                                    @endif
                                    @if($i->is_telat_pengajuan)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200/70 text-[10px] font-bold">&lt; H-1</span>
                                    @endif
                                </div>
                                @if($i->peringatan_sop)
                                    <span class="text-[11px] font-semibold text-rose-600">{{ $i->peringatan_sop }}</span>
                                @else
                                    <span class="text-emerald-600 text-[11px] font-semibold">Sesuai SOP</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $i->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : ($i->status === 'ditolak' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ ucfirst($i->status) }}</span>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    @if($i->status === 'pending')
                                        <button type="button"
                                                class="btnDetailIzin inline-flex items-center gap-1 h-6 px-2 rounded-md text-white text-[10.5px] font-bold hover:opacity-90 cursor-pointer"
                                                style="background-color: {{ $themeColor1 }};"
                                                title="Lihat Detail &amp; Approval"
                                                data-id="{{ $i->id }}"
                                                data-karyawan="{{ $i->karyawan->nama_lengkap ?? '-' }}"
                                                data-foto="{{ $i->karyawan?->foto ? asset('storage/' . $i->karyawan->foto) : '' }}"
                                                data-initials="{{ $tblInit }}"
                                                data-divisi="{{ $i->karyawan->divisi->nama_divisi ?? ($i->karyawan->divisi->kode_divisi ?? '-') }}"
                                                data-jenis="{{ $i->masterCuti->nama_cuti ?? str_replace('_', ' ', ucfirst($i->jenis)) }}"
                                                data-kode="{{ $i->masterCuti->kode_cuti ?? $i->jenis }}"
                                                data-periode="{{ $i->tanggal_mulai->format('d/m/Y') }} – {{ $i->tanggal_selesai->format('d/m/Y') }}"
                                                data-durasi="{{ $i->durasi_tipe === 'setengah_hari' ? '½ Hari Kerja' : '1 Hari Penuh' }}"
                                                data-surat="{{ $i->ada_surat_dokter ? 'Ada Surat Dokter' : 'Tanpa Surat Dokter' }}"
                                                data-sop="{{ $i->peringatan_sop ?: 'Sesuai SOP' }}"
                                                data-sop-aman="{{ $i->peringatan_sop ? '0' : '1' }}"
                                                data-alasan="{{ $i->alasan ?: '-' }}"
                                                data-approve-url="{{ route('izin.approve', $i) }}"
                                                data-reject-url="{{ route('izin.reject', $i) }}">
                                            <i data-lucide="clipboard-check" class="w-3 h-3"></i><span>Approve</span>
                                        </button>
                                    @else
                                        <form action="{{ route('izin.cancel', $i) }}" method="POST" class="inline-flex m-0 p-0">@csrf<button type="submit" class="w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer" title="Batalkan Persetujuan"><i data-lucide="rotate-ccw" class="w-3 h-3"></i></button></form>
                                    @endif
                                    <form action="{{ route('izin.destroy', $i) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer" title="Hapus"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-400 text-xs">Belum ada pengajuan izin atau cuti.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>{{ $izin->links() }}</div>
</div>

<!-- MODAL AJUKAN IZIN -->
<div class="modal fade" id="modalIzin" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 640px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="calendar-off" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Ajukan Izin / Sakit / Cuti</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Sistem otomatis cek hari larangan, bentrok sedivisi, &amp; batas H-1</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('izin.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Karyawan <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="karyawan_id" data-required="Pilih karyawan terlebih dahulu" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            <option value="">-- Pilih Karyawan --</option>
                            @foreach($karyawanList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_lengkap }}</option>
                            @endforeach
                        </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Izin / Cuti <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tag" class="w-3.5 h-3.5"></i></div>
                                <select name="master_cuti_id" data-required="Jenis wajib dipilih" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                    @foreach($masterCutiList as $mc)
                                        <option value="{{ $mc->id }}" @selected(($tab ?? 'semua') !== 'semua' && $mc->kategori === $tab)>{{ $mc->nama_cuti }} ({{ $mc->kode_cuti }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Durasi</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="timer" class="w-3.5 h-3.5"></i></div>
                                <select name="durasi_tipe" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="penuh">1 Hari Penuh</option>
                                <option value="setengah_hari">½ Hari Kerja</option>
                            </select>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal_mulai" value="{{ date('Y-m-d') }}" required class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Selesai</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal_selesai" value="{{ date('Y-m-d') }}" required class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            </div>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="ada_surat_dokter" value="1" class="rounded border-slate-300">
                        <span>Ada Surat Dokter (Bebas potong gaji maks 2 hr/bln)</span>
                    </label>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Alasan</label>
                        <textarea name="alasan" rows="2" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200"></textarea>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- MODAL DETAIL & APPROVAL AJUAN -->
<div class="modal fade" id="modalDetailIzin" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Detail &amp; Approval Ajuan</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Periksa rincian pengajuan sebelum menyetujui atau menolak</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white space-y-3.5">
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/70">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img id="detIzinFotoImg" src="" alt="" class="hidden w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0 shadow-2xs">
                            <div id="detIzinFotoInit" class="w-10 h-10 rounded-xl flex items-center justify-center font-extrabold text-xs border border-slate-200/80 bg-white shrink-0 shadow-2xs" style="color: {{ $themeColor1 }};">K</div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Karyawan</div>
                                <div id="detIzinKaryawan" class="text-sm font-black text-slate-900 truncate">-</div>
                            </div>
                        </div>
                        <span id="detIzinDivisi" class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[11px] font-bold text-slate-700 shrink-0">-</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jenis Ajuan</div>
                            <div class="font-bold text-slate-800 mt-0.5">
                                <span id="detIzinJenis">-</span>
                                <span id="detIzinKode" class="ml-1 px-1.5 py-0.2 rounded bg-slate-200/70 text-slate-600 font-mono-num text-[10px]">-</span>
                            </div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Periode Tanggal</div>
                            <div id="detIzinPeriode" class="font-mono-num font-bold text-slate-800 mt-0.5">-</div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Durasi</div>
                            <div id="detIzinDurasi" class="font-semibold text-slate-700 mt-0.5">-</div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Surat Dokter</div>
                            <div id="detIzinSurat" class="font-semibold text-slate-700 mt-0.5">-</div>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-slate-200/70">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Validasi SOP</div>
                        <div id="detIzinSop" class="font-bold">-</div>
                    </div>
                    <div class="pt-2 border-t border-slate-200/70">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Alasan / Keterangan</div>
                        <div id="detIzinAlasan" class="text-slate-700 whitespace-pre-line">-</div>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100">
                    <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Tutup</button>
                    <div class="flex items-center gap-2">
                        <form id="formRejectIzin" action="" method="POST" class="inline m-0 p-0">
                            @csrf
                            <button type="submit" class="h-[34px] px-4 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
                                <i data-lucide="x-circle" class="w-3.5 h-3.5"></i><span>Tolak</span>
                            </button>
                        </form>
                        <form id="formApproveIzin" action="" method="POST" class="inline m-0 p-0">
                            @csrf
                            <button type="submit" class="h-[34px] px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i><span>Setujui (Approve)</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $(document).on('click', '.btnDetailIzin', function () {
        const d = $(this).data();
        $('#detIzinKaryawan').text(d.karyawan || '-');
        if (d.foto) {
            $('#detIzinFotoImg').attr('src', d.foto).attr('alt', d.karyawan || '').removeClass('hidden');
            $('#detIzinFotoInit').addClass('hidden');
        } else {
            $('#detIzinFotoImg').addClass('hidden');
            $('#detIzinFotoInit').text(d.initials || 'K').removeClass('hidden');
        }
        $('#detIzinDivisi').text(d.divisi || '-');
        $('#detIzinJenis').text(d.jenis || '-');
        $('#detIzinKode').text(d.kode || '-');
        $('#detIzinPeriode').text(d.periode || '-');
        $('#detIzinDurasi').text(d.durasi || '-');
        $('#detIzinSurat').text(d.surat || '-');
        $('#detIzinAlasan').text(d.alasan || '-');

        const sopEl = $('#detIzinSop');
        sopEl.text(d.sop || 'Sesuai SOP');
        if (String(d.sopAman) === '1') {
            sopEl.removeClass('text-rose-600').addClass('text-emerald-600');
        } else {
            sopEl.removeClass('text-emerald-600').addClass('text-rose-600');
        }

        $('#formApproveIzin').attr('action', d.approveUrl);
        $('#formRejectIzin').attr('action', d.rejectUrl);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailIzin'), { backdrop: 'static', keyboard: false }).show();
    });

    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Hapus pengajuan?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: 'Ya, Hapus!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
</script>
@endpush
