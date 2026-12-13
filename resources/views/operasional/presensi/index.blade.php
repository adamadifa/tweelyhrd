@extends('layouts.app')
@section('titlepage', 'Absensi Kantor & Content Creator')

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
                <i data-lucide="fingerprint" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Absensi Kantor &amp; Content Creator</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Staff Kantor masuk 08.00–17.00 WIB · Content Creator masuk 09.00 WIB (target 4 hari/minggu, boleh ½ hari)
            </p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Absensi Kantor &amp; CC</span>
            </nav>
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalPresensi"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Catat Absensi</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Hadir</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['hadir'] }}</span>
                    <span class="text-[10px] text-white/55 block">Hadir penuh &amp; ½ hari</span>
                </div>
                <i data-lucide="user-check" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Akumulasi Telat</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['telat_total_menit'] }} mnt</span>
                    <span class="text-[10px] text-white/55 block">Batas KPI: 125 menit/bln</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Izin / Sakit / Cuti</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['izin_sakit'] }}</span>
                    <span class="text-[10px] text-white/55 block">Tanggal {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y') }}</span>
                </div>
                <i data-lucide="calendar-off" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Alpha</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['alpha'] }}</span>
                    <span class="text-[10px] text-white/55 block">Tanpa keterangan</span>
                </div>
                <i data-lucide="alert-circle" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR (V2 NO-LABEL, h-[34px], LUCIDE ICON PREFIX) -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <form action="{{ route('presensi.index') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="tanggal" value="{{ $tanggal }}"
                           class="flatpickr-date w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 cursor-pointer focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="lg:col-span-3 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                    <select name="kategori" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        <option value="">Semua Kategori</option>
                        <option value="staff_kantor" @selected($kategori === 'staff_kantor')>Staff Kantor</option>
                        <option value="content_creator" @selected($kategori === 'content_creator')>Content Creator</option>
                    </select>
                </div>
                <div class="lg:col-span-4 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau NIK..."
                           class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-3 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                    </button>
                    @if($kategori || $q || $tanggal !== now()->toDateString())
                        <a href="{{ route('presensi.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- 4. FULL-WIDTH DETAIL CARDS (CLEAN & COMPACT) -->
    <div class="space-y-2.5">
        <div class="flex items-center justify-between px-1">
            <span class="text-xs font-semibold text-slate-700 flex items-center gap-1.5">
                <i data-lucide="fingerprint" class="w-4 h-4" style="color: {{ $themeColor1 }};"></i>
                <span>Catatan Kehadiran ({{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y') }})</span>
            </span>
            <span class="text-xs font-mono-num text-slate-500">{{ $presensi->total() }} data</span>
        </div>

        @forelse($presensi as $p)
            @php
                $pt = $poinTelatMap[$p->karyawan_id] ?? ['total_menit' => 0, 'poin' => 0, 'rupiah' => 0];
                $jamBaku = ($p->karyawan?->kategori_kerja === 'content_creator') ? '09:00' : '08:00';
                $durasiText = '—';
                if ($p->jam_masuk && $p->jam_pulang) {
                    $m1 = \Carbon\Carbon::parse($p->tanggal->toDateString() . ' ' . $p->jam_masuk);
                    $m2 = \Carbon\Carbon::parse($p->tanggal->toDateString() . ' ' . $p->jam_pulang);
                    $mins = $m1->diffInMinutes($m2);
                    $durasiText = floor($mins / 60) . 'j ' . ($mins % 60) . 'm';
                }
                $telatBadge = $p->menit_telat === 0
                    ? 'Tepat waktu ✨'
                    : ($p->menit_telat <= 5 ? "Telat {$p->menit_telat} mnt 😅" : "Telat {$p->menit_telat} mnt 😬");
            @endphp
            <div class="w-full rounded-xl bg-white border border-slate-200/80 shadow-2xs hover:border-slate-300 transition p-4 space-y-3">
                {{-- Row 1: Identitas, Status, Tanggal & Aksi --}}
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2.5 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg overflow-hidden bg-slate-100 border border-slate-200/80 shrink-0 flex items-center justify-center">
                            @if($p->foto_masuk)
                                <a href="{{ asset('storage/' . $p->foto_masuk) }}" target="_blank" title="Lihat Selfie Masuk">
                                    <img src="{{ asset('storage/' . $p->foto_masuk) }}" class="w-9 h-9 object-cover">
                                </a>
                            @else
                                <i data-lucide="user" class="w-4 h-4 text-slate-400"></i>
                            @endif
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-xs font-bold text-slate-900">{{ $p->karyawan->nama_lengkap ?? '-' }}</span>
                                <span class="text-[11px] font-mono-num text-slate-400">{{ $p->karyawan->nik ?? '-' }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold {{ $p->status === 'hadir' ? 'bg-emerald-50 text-emerald-700' : ($p->status === 'alpha' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ str_replace('_', ' ', ucfirst($p->status)) }}
                                </span>
                                @if(in_array($p->status, ['hadir', 'setengah_hari'], true))
                                    <span class="px-2 py-0.5 rounded-md text-[10.5px] font-medium {{ $p->menit_telat > 0 ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $telatBadge }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                {{ $p->karyawan->jabatan->nama_jabatan ?? '-' }} · {{ $p->karyawan->divisi->nama_divisi ?? '-' }} · Baku {{ $jamBaku }} WIB
                                @if($p->keterangan) · {{ $p->keterangan }} @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 self-end sm:self-center">
                        <span class="text-[11px] font-medium text-slate-600 bg-slate-50 px-2.5 py-1 rounded-md border border-slate-200/70">
                            {{ $p->tanggal->translatedFormat('D, d M Y') }}
                        </span>
                        @php $cb = $p->karyawan?->cabang ?? $defaultCabang; @endphp
                        <button type="button"
                                class="h-7 px-2.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold inline-flex items-center gap-1 cursor-pointer transition btnDetailPresensi"
                                data-nama="{{ $p->karyawan->nama_lengkap ?? '-' }}"
                                data-nik="{{ $p->karyawan->nik ?? '-' }}"
                                data-jabatan="{{ $p->karyawan->jabatan->nama_jabatan ?? '-' }}"
                                data-divisi="{{ $p->karyawan->divisi->nama_divisi ?? '-' }}"
                                data-tanggal="{{ $p->tanggal->translatedFormat('l, d F Y') }}"
                                data-masuk="{{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '--:--' }}"
                                data-pulang="{{ $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '--:--' }}"
                                data-telat="{{ $p->menit_telat }}"
                                data-poin="{{ $pt['poin'] }} Poin ({{ $pt['total_menit'] }} mnt)"
                                data-foto-in="{{ $p->foto_masuk ? asset('storage/' . $p->foto_masuk) : '' }}"
                                data-foto-out="{{ $p->foto_pulang ? asset('storage/' . $p->foto_pulang) : '' }}"
                                data-lokasi-in="{{ $p->lokasi_masuk ?? '' }}"
                                data-lokasi-out="{{ $p->lokasi_pulang ?? '' }}"
                                data-jarak="{{ $p->jarak_meter ?? '' }}"
                                data-cabang-nama="{{ $cb->nama_cabang ?? 'Kantor Pusat' }}"
                                data-cabang-lokasi="{{ $cb->lokasi_cabang ?? '-7.327400,108.220700' }}"
                                data-cabang-radius="{{ $cb->radius_cabang ?? 100 }}">
                            <i data-lucide="map-pin" class="w-3 h-3"></i><span>Detail</span>
                        </button>
                        @can('operasional.koreksi_presensi')
                        <button type="button"
                            class="btnEditPresensi h-7 px-2.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 text-[11px] font-semibold inline-flex items-center gap-1 transition cursor-pointer"
                            data-url="{{ route('presensi.update', $p->id) }}"
                            data-nama="{{ $p->karyawan->nama_lengkap ?? '-' }}"
                            data-nik="{{ $p->karyawan->nik ?? '-' }}"
                            data-kategori="{{ ($p->karyawan->kategori_kerja ?? '') === 'content_creator' ? 'Content Creator' : 'Staff Kantor' }}"
                            data-karyawan="{{ $p->karyawan_id }}"
                            data-tanggal="{{ $p->tanggal ? \Carbon\Carbon::parse($p->tanggal)->format('Y-m-d') : '' }}"
                            data-status="{{ $p->status }}"
                            data-masuk="{{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '' }}"
                            data-pulang="{{ $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '' }}"
                            data-ist-out="{{ $p->jam_istirahat_keluar ? substr($p->jam_istirahat_keluar, 0, 5) : '' }}"
                            data-ist-in="{{ $p->jam_istirahat_masuk ? substr($p->jam_istirahat_masuk, 0, 5) : '' }}"
                            data-ket="{{ $p->keterangan }}">
                            <i data-lucide="pencil" class="w-3 h-3"></i><span>Koreksi</span>
                        </button>
                        @endcan
                        <form action="{{ route('presensi.destroy', $p) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-7 h-7 rounded-md text-slate-400 hover:bg-rose-50 hover:text-rose-600 inline-flex items-center justify-center cursor-pointer transition" title="Hapus">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Row 2: Strip Data Lengkap dalam 1 Baris (Lebih Pendek, Padding Lega) --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 sm:gap-0 sm:divide-x sm:divide-slate-100 text-xs">
                    <div class="sm:pr-3">
                        <div class="text-[11px] text-slate-400 font-medium">Jam Masuk</div>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-sm font-semibold text-slate-900 font-mono-num">{{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '—' }}</span>
                            @if($p->foto_masuk)
                                <a href="{{ asset('storage/' . $p->foto_masuk) }}" target="_blank" class="text-[11px] text-blue-600 hover:underline">Selfie ↗</a>
                            @endif
                        </div>
                    </div>

                    <div class="sm:px-3">
                        <div class="text-[11px] text-slate-400 font-medium">Istirahat</div>
                        <div class="text-xs font-semibold text-slate-700 font-mono-num mt-1">
                            {{ $p->jam_istirahat_keluar ? substr($p->jam_istirahat_keluar, 0, 5) : '—' }} – {{ $p->jam_istirahat_masuk ? substr($p->jam_istirahat_masuk, 0, 5) : '—' }}
                        </div>
                    </div>

                    <div class="sm:px-3">
                        <div class="text-[11px] text-slate-400 font-medium">Jam Pulang</div>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-sm font-semibold text-slate-900 font-mono-num">{{ $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '—' }}</span>
                            @if($p->is_pulang_cepat_tanpa_izin)
                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 text-[10px] font-bold">Pulang Cepat</span>
                            @endif
                            @if($p->foto_pulang)
                                <a href="{{ asset('storage/' . $p->foto_pulang) }}" target="_blank" class="text-[11px] text-blue-600 hover:underline">Selfie ↗</a>
                            @endif
                        </div>
                    </div>

                    <div class="sm:px-3">
                        <div class="text-[11px] text-slate-400 font-medium">Poin Telat ({{ $bulan }})</div>
                        <div class="mt-0.5 flex items-baseline gap-1.5 flex-wrap">
                            <span class="text-sm font-semibold font-mono-num {{ $pt['poin'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $pt['poin'] }} Poin
                            </span>
                            <span class="text-[11px] text-slate-500 font-mono-num">
                                ({{ $pt['total_menit'] }}m{{ $pt['poin'] > 0 ? ' · -Rp ' . number_format($pt['rupiah'], 0, ',', '.') : ' 👌' }})
                            </span>
                        </div>
                    </div>

                    <div class="sm:pl-3 col-span-2 sm:col-span-1">
                        <div class="text-[11px] text-slate-400 font-medium">Lokasi GPS</div>
                        <div class="mt-0.5 truncate">
                            @if($p->lokasi_masuk)
                                <a href="https://maps.google.com/?q={{ $p->lokasi_masuk }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-mono-num text-blue-600 hover:underline">
                                    <i data-lucide="map-pin" class="w-3 h-3 shrink-0"></i>
                                    <span class="truncate">{{ $p->lokasi_masuk }}</span>
                                </a>
                            @else
                                <span class="text-[11px] text-slate-400">Tanpa GPS</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-xl bg-white border border-slate-200/80 py-10 text-center text-slate-400 text-xs">
                Belum ada data absensi pada periode ini.
            </div>
        @endforelse
    </div>
    <div>{{ $presensi->links() }}</div>

    @if(($ccWeeklySummary ?? collect())->isNotEmpty())
        <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse whitespace-nowrap">
                    <thead>
                        <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                            <th colspan="{{ count($weeks) + 3 }}" class="px-3.5 py-2">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="video" class="w-3.5 h-3.5"></i> Rekap Mingguan Content Creator (Target Minimal {{ $ccTargetMinggu }} Hari/Minggu)</span>
                                    <span class="text-[11px] text-white/85">
                                        @php
                                            $parsialLabel = match($ccParsialMode ?? 'prorata') {
                                                'abaikan_parsial' => 'Abaikan Minggu Parsial',
                                                'gabung_lintas_bulan' => 'Gabung Lintas Bulan',
                                                default => 'Prorata Minggu Parsial',
                                            };
                                        @endphp
                                        Senin–Minggu · {{ $parsialLabel }} · {{ ($ccKompensasi ?? false) ? 'Kompensasi Aktif' : 'Hitung Terpisah' }}
                                    </span>
                                </div>
                            </th>
                        </tr>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                            <th class="py-2 px-3">Nama Content Creator</th>
                            @foreach($weeks as $w)
                                <th class="py-2 px-3 text-center">
                                    {{ $w['label'] }}
                                    @if($w['target'] !== null && $w['target'] !== $ccTargetMinggu)
                                        <span class="opacity-75 font-normal">(T:{{ $w['target'] }})</span>
                                    @endif
                                </th>
                            @endforeach
                            <th class="py-2 px-3 text-center">Kurang</th>
                            <th class="py-2 px-3 text-center">Lebih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($ccWeeklySummary as $row)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $row['karyawan']->nama_lengkap }}</td>
                                @foreach($row['mingguan'] as $m)
                                    <td class="py-1.5 px-3 text-center font-mono-num">
                                        @if($m['selisih'] === null)
                                            <span class="px-2 py-0.5 rounded font-semibold bg-slate-50 text-slate-400" title="{{ $m['is_future'] ? 'Minggu belum berjalan' : 'Minggu parsial diabaikan' }}">
                                                {{ $m['hadir'] }} hr
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded font-bold {{ $m['selisih'] < 0 ? 'bg-rose-50 text-rose-700' : ($m['selisih'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">
                                                {{ $m['hadir'] }}/{{ $m['target'] }} hr
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="py-1.5 px-3 text-center font-mono-num font-bold {{ $row['total_kurang'] > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $row['total_kurang'] }} hr</td>
                                <td class="py-1.5 px-3 text-center font-mono-num font-bold {{ $row['total_lebih'] > 0 ? 'text-emerald-600' : 'text-slate-400' }}">+{{ $row['total_lebih'] }} hr</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- MODAL CATAT ABSENSI -->
<div class="modal fade" id="modalPresensi" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 id="modalPresensiTitle" class="modal-title text-sm font-bold text-slate-900 mb-0">Catat Absensi Kantor / Content Creator</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form id="formPresensi" action="{{ route('presensi.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="pr_method" value="POST">
                    <div id="pr_karyawan_profile" class="hidden rounded-xl border border-slate-200/80 bg-slate-50/80 px-3.5 py-2.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div id="pr_prof_init" class="w-9 h-9 rounded-lg flex items-center justify-center text-white text-xs font-bold shrink-0" style="background-color: {{ $themeColor1 }};">KR</div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate" id="pr_prof_nama">-</div>
                                <div class="text-[11px] text-slate-500 font-mono-num" id="pr_prof_nik">NIK: -</div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white border border-slate-200 text-slate-600 shrink-0" id="pr_prof_kat">Staff</span>
                    </div>
                    <div class="field-group" id="pr_karyawan_wrap">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Karyawan <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="karyawan_id" id="pr_karyawan" data-required="Pilih karyawan terlebih dahulu" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            <option value="">-- Pilih Karyawan --</option>
                            @foreach($karyawanList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_lengkap }} ({{ in_array($k->kategori_kerja, ['content_creator', 'cc'], true) ? 'CC ' . ($ccJamMasuk ?? '09:00') : 'Manajemen ' . ($staffJamMasuk ?? '08:00') }})</option>
                            @endforeach
                        </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal" id="pr_tanggal" value="{{ date('Y-m-d') }}" data-required="Tanggal wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i></div>
                                <select name="status" id="pr_status" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="hadir">Hadir</option>
                                <option value="setengah_hari">Setengah Hari</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="cuti">Cuti</option>
                                <option value="alpha">Alpha</option>
                            </select>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Masuk</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jam_masuk" id="pr_masuk" value="08:00" maxlength="5" inputmode="numeric" placeholder="00:00" class="mask-time w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Pulang</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jam_pulang" id="pr_pulang" value="17:00" maxlength="5" inputmode="numeric" placeholder="00:00" class="mask-time w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Istirahat Keluar</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="coffee" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jam_istirahat_keluar" id="pr_ist_out" value="12:00" maxlength="5" inputmode="numeric" placeholder="00:00" class="mask-time w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Istirahat Masuk</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="coffee" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jam_istirahat_masuk" id="pr_ist_in" value="13:00" maxlength="5" inputmode="numeric" placeholder="00:00" class="mask-time w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 bg-white">
                            </div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="keterangan" id="pr_ket" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Absensi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL ABSENSI + LEAFLET -->
<div class="modal fade" id="modalDetailPresensi" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div>
                    <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="det_nama">Detail Presensi</h5>
                    <p class="text-[11px] text-slate-500 mb-0" id="det_sub">-</p>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="rounded-xl border border-slate-200/80 p-3 bg-slate-50/50">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-2">
                            <span>Foto Selfie Masuk</span>
                            <span class="font-mono-num text-emerald-700" id="det_masuk">--:--</span>
                        </div>
                        <div id="det_foto_in_box" class="w-full h-44 rounded-lg bg-slate-100 flex items-center justify-center overflow-hidden text-xs text-slate-400">Tidak ada foto</div>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 p-3 bg-slate-50/50">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-2">
                            <span>Foto Selfie Pulang</span>
                            <span class="font-mono-num text-rose-700" id="det_pulang">--:--</span>
                        </div>
                        <div id="det_foto_out_box" class="w-full h-44 rounded-lg bg-slate-100 flex items-center justify-center overflow-hidden text-xs text-slate-400">Belum ada foto</div>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3 text-xs rounded-xl border border-slate-200/80 p-3 bg-white">
                    <div>
                        <div class="text-slate-400 font-medium">Cabang &amp; Radius</div>
                        <div class="font-bold text-slate-900 mt-0.5" id="det_cabang">-</div>
                    </div>
                    <div>
                        <div class="text-slate-400 font-medium">Jarak dari Kantor</div>
                        <div class="font-mono-num font-bold text-slate-900 mt-0.5" id="det_jarak">-</div>
                    </div>
                    <div>
                        <div class="text-slate-400 font-medium">Telat &amp; Poin</div>
                        <div class="font-mono-num font-bold text-rose-600 mt-0.5" id="det_poin">-</div>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                        <span>Peta Lokasi Presensi &amp; Radius Kantor</span>
                        <span class="text-[11px] font-mono-num text-slate-500" id="det_coord">-</span>
                    </div>
                    <div id="detailPresensiMap" class="w-full h-56 rounded-xl border border-slate-200 z-0"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    function setFpPrVal(id, val) {
        const el = document.getElementById(id);
        if (el && el._flatpickr) {
            el._flatpickr.setDate(val || '', false);
        } else if (el) {
            el.value = val || '';
        }
    }

    $('[data-bs-target="#modalPresensi"]').on('click', function () {
        $('#modalPresensiTitle').text('Catat Absensi Kantor / Content Creator');
        $('#formPresensi').attr('action', '{{ route('presensi.store') }}');
        $('#pr_method').val('POST');
        $('#pr_karyawan_profile').addClass('hidden');
        $('#pr_karyawan_wrap').show();
        $('#pr_karyawan').prop('disabled', false).val('').trigger('change');
        setFpPrVal('pr_tanggal', '{{ date('Y-m-d') }}');
        $('#pr_status').val('hadir').trigger('change');
        setFpPrVal('pr_masuk', '{{ $staffJamMasuk ?? '08:00' }}');
        setFpPrVal('pr_pulang', '{{ $staffJamPulang ?? '17:00' }}');
        setFpPrVal('pr_ist_out', '{{ $staffIstKeluar ?? '12:00' }}');
        setFpPrVal('pr_ist_in', '{{ $staffIstMasuk ?? '13:00' }}');
        $('#pr_ket').val('');
    });

    $(document).on('click', '.btnEditPresensi', function () {
        const d = $(this).data();
        const nama = String(d.nama || '-');
        const initials = nama.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || 'KR';
        $('#modalPresensiTitle').text('Koreksi Data Presensi');
        $('#formPresensi').attr('action', d.url);
        $('#pr_method').val('PUT');
        $('#pr_prof_init').text(initials);
        $('#pr_prof_nama').text(nama);
        $('#pr_prof_nik').text('NIK: ' + (d.nik || '-'));
        $('#pr_prof_kat').text(d.kategori || 'Staff');
        $('#pr_karyawan_profile').removeClass('hidden');
        $('#pr_karyawan').val(d.karyawan).prop('disabled', true).trigger('change');
        $('#pr_karyawan_wrap').hide();
        setFpPrVal('pr_tanggal', d.tanggal || '');
        $('#pr_status').val(d.status || 'hadir').trigger('change');
        setFpPrVal('pr_masuk', d.masuk || '');
        setFpPrVal('pr_pulang', d.pulang || '');
        setFpPrVal('pr_ist_out', d.istOut || '');
        setFpPrVal('pr_ist_in', d.istIn || '');
        $('#pr_ket').val(d.ket || '');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPresensi')).show();
    });

    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Hapus data presensi?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: 'Ya, Hapus!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });

    let detMap = null;
    $('.btnDetailPresensi').on('click', function () {
        const d = $(this).data();
        $('#det_nama').text(d.nama + ' (' + d.nik + ')');
        $('#det_sub').text(d.jabatan + ' · ' + d.divisi + ' · ' + d.tanggal);
        $('#det_masuk').text(d.masuk + ' WIB');
        $('#det_pulang').text(d.pulang + ' WIB');
        $('#det_cabang').text(d.cabangNama + ' (' + d.cabangRadius + 'm)');
        $('#det_jarak').text(d.jarak !== '' ? d.jarak + ' meter' : 'Tidak ada GPS');
        $('#det_poin').text(d.telat + ' mnt · ' + d.poin);
        $('#det_coord').text(d.lokasiIn || 'Tanpa koordinat');

        $('#det_foto_in_box').html(d.fotoIn ? `<img src="${d.fotoIn}" class="w-full h-full object-cover">` : '<span>Tidak ada foto</span>');
        $('#det_foto_out_box').html(d.fotoOut ? `<img src="${d.fotoOut}" class="w-full h-full object-cover">` : '<span>Belum ada foto</span>');

        new bootstrap.Modal(document.getElementById('modalDetailPresensi')).show();

        setTimeout(() => {
            if (detMap) { detMap.remove(); detMap = null; }
            const cab = String(d.cabangLokasi || '-7.327400,108.220700').split(',').map(Number);
            detMap = L.map('detailPresensiMap').setView(cab, 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(detMap);
            L.marker(cab).addTo(detMap).bindPopup(d.cabangNama);
            L.circle(cab, { radius: parseInt(d.cabangRadius) || 100, color: '{{ $themeColor1 }}', fillOpacity: 0.15 }).addTo(detMap);

            if (d.lokasiIn && String(d.lokasiIn).includes(',')) {
                const usr = String(d.lokasiIn).split(',').map(Number);
                L.circleMarker(usr, { radius: 8, color: '#2563eb', fillColor: '#3b82f6', fillOpacity: 1, weight: 2 }).addTo(detMap).bindPopup('Lokasi Check-In Karyawan');
                detMap.fitBounds([cab, usr], { padding: [30, 30], maxZoom: 17 });
            }
        }, 250);
    });
</script>
@endpush
