@extends('layouts.app')
@section('titlepage', 'Detail Pinjaman & Histori Pembayaran')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $kar = $pinjaman->karyawan;
    $namaKar = $kar?->nama_lengkap ?? '-';
    $initials = collect(explode(' ', trim($namaKar)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'K';
    $totalBulan = $rencanaList->count();
    $bulanLunas = $rencanaList->where('status', 'lunas')->count();
@endphp

@section('content')
<div class="w-full space-y-4">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div class="flex items-center gap-3 min-w-0">
            @if($kar?->foto)
                <img src="{{ asset('storage/' . $kar->foto) }}" alt="{{ $namaKar }}"
                     class="w-12 h-12 rounded-2xl object-cover border border-slate-200 shadow-2xs shrink-0">
            @else
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center font-black text-sm border border-slate-200/80 bg-white shadow-2xs shrink-0"
                     style="color: {{ $themeColor1 }};">
                    {{ $initials }}
                </div>
            @endif
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight truncate mb-0">{{ $namaKar }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold border {{ $pinjaman->status === 'lunas' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                        {{ ucfirst($pinjaman->status) }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5 mb-0 flex flex-wrap items-center gap-2">
                    <span>{{ $kar?->nik ?? '-' }}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span>{{ $kar?->divisi?->nama_divisi ?? '-' }}</span>
                    @if($kar?->jabatan)
                        <span class="text-slate-300">&bull;</span>
                        <span>{{ $kar->jabatan->nama_jabatan }}</span>
                    @endif
                    <span class="text-slate-300">&bull;</span>
                    <span class="font-mono-num">Tgl Pinjam: {{ $pinjaman->tanggal_pinjam->format('d/m/Y') }}</span>
                </p>
            </div>
        </div>

        <div class="flex flex-col md:items-end gap-2 shrink-0">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <a href="{{ route('pinjaman.index') }}" class="hover:text-slate-700 transition">Pinjaman</a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Detail</span>
            </nav>
            <div class="flex items-center gap-2">
                <a href="{{ route('pinjaman.index') }}"
                   class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i><span>Kembali</span>
                </a>
                @if($pinjaman->status === 'aktif')
                    <button type="button" data-bs-toggle="modal" data-bs-target="#modalBayarDetail"
                            class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs cursor-pointer hover:opacity-90 transition"
                            style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Catat Pembayaran</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Pinjaman</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($totalPinjaman, 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">{{ $pinjaman->keterangan ?: 'Kasbon karyawan' }}</span>
                </div>
                <i data-lucide="wallet" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Realisasi Terbayar</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($totalLunas, 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/70 font-mono-num block">{{ $persenLunas }}% sudah lunas</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Sisa Tagihan</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/60 block">Terjadwal: Rp {{ number_format($totalTerjadwal, 0, ',', '.') }}</span>
                </div>
                <i data-lucide="trending-down" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Progress Tenor</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $bulanLunas }} / {{ $totalBulan }} Bln</span>
                    <span class="text-[10px] text-white/60 block">Mulai {{ $pinjaman->mulai_cicilan_bulan ?: $pinjaman->tanggal_pinjam->format('Y-m') }}</span>
                </div>
                <i data-lucide="calendar-range" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
        <div class="h-1.5 w-full bg-black/15">
            <div class="h-full bg-emerald-300 transition-all duration-300" style="width: {{ $persenLunas }}%;"></div>
        </div>
    </div>

    <!-- 3 & 4. RENCANA & REALISASI + HISTORI PEMBAYARAN (SEBELAHAN) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
        <!-- 3. TABEL RENCANA & REALISASI CICILAN PER BULAN -->
        <div class="xl:col-span-8 rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="6" class="px-3.5 py-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="calendar-check-2" class="w-3.5 h-3.5 text-white/85"></i> Rencana &amp; Realisasi Cicilan Per Bulan</span>
                                <span class="text-[11px] font-mono-num text-white/80">{{ $totalBulan }} Periode</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-12">Ke</th>
                        <th class="py-2 px-3">Periode Bulan</th>
                        <th class="py-2 px-3 text-right">Rencana Tagihan</th>
                        <th class="py-2 px-3 text-right">Realisasi Bayar</th>
                        <th class="py-2 px-3 text-right">Sisa Bulan Ini</th>
                        <th class="py-2 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                    @forelse($rencanaList as $row)
                        @php
                            $isLunas = $row->status === 'lunas';
                            $isSebagian = $row->status === 'sebagian';
                            $rencanaNom = (int) $row->nominal;
                            $realisasiNom = $isLunas ? $rencanaNom : (int) ($row->nominal_terbayar ?? 0);
                            $sisaRow = max(0, $rencanaNom - $realisasiNom);
                            $periodeLabel = $row->periode_bulan
                                ? \Carbon\Carbon::parse($row->periode_bulan . '-01')->translatedFormat('F Y')
                                : ($row->tanggal_bayar?->translatedFormat('F Y') ?? '-');
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition {{ $isLunas ? 'bg-emerald-50/20' : '' }}">
                            <td class="py-2 px-3 text-center font-mono-num font-bold text-slate-500">{{ $row->cicilan_ke ?: $loop->iteration }}</td>
                            <td class="py-2 px-3 font-bold text-slate-900">{{ $periodeLabel }}</td>
                            <td class="py-2 px-3 text-right font-mono-num font-semibold text-slate-800">Rp {{ number_format($rencanaNom, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono-num font-bold {{ $realisasiNom > 0 ? 'text-emerald-700' : 'text-slate-400' }}">
                                Rp {{ number_format($realisasiNom, 0, ',', '.') }}
                            </td>
                            <td class="py-2 px-3 text-right font-mono-num font-bold {{ $sisaRow > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                Rp {{ number_format($sisaRow, 0, ',', '.') }}
                            </td>
                            <td class="py-2 px-3 text-center">
                                @if($isLunas)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Lunas
                                    </span>
                                @elseif($isSebagian)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span> Sebagian
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Terjadwal
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400 text-xs">Belum ada rencana cicilan bulanan.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rencanaList->isNotEmpty())
                <tfoot>
                    <tr class="bg-slate-50 border-t-2 border-slate-200 text-xs font-black text-slate-900">
                        <td colspan="2" class="py-2.5 px-3 text-right uppercase tracking-wider text-[11px] text-slate-500">Total Akumulasi</td>
                        <td class="py-2.5 px-3 text-right font-mono-num">Rp {{ number_format($rencanaList->sum('nominal'), 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono-num text-emerald-700">Rp {{ number_format($totalLunas, 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-mono-num text-rose-600">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

        <!-- 4. HISTORI PEMBAYARAN -->
        <div class="xl:col-span-4 rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <i data-lucide="history" class="w-4 h-4"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-xs font-extrabold text-slate-900 mb-0 truncate">Histori Pembayaran Cicilan</h3>
                        <p class="text-[11px] text-slate-500 mb-0 truncate">Riwayat cicilan yang sudah lunas</p>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-mono-num font-bold shrink-0">
                    {{ $historiPembayaran->count() }}x
                </span>
            </div>

            @if($historiPembayaran->isEmpty())
                <div class="py-10 px-4 text-center text-slate-400 text-xs">
                    <i data-lucide="receipt" class="w-7 h-7 mx-auto mb-1.5 opacity-40"></i>
                    <div class="font-semibold text-slate-600">Belum ada histori pembayaran</div>
                    <div class="text-[11px] mt-0.5">Pembayaran yang ditandai lunas atau dicatat manual akan muncul di sini.</div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                                <th class="py-2 px-3">Tanggal &amp; Keterangan</th>
                                <th class="py-2 px-3 text-right">Nominal</th>
                                <th class="py-2 px-3 text-center">Status</th>
                                <th class="py-2 px-3 text-center w-14">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach($historiPembayaran as $hist)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2 px-3">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-mono-num font-bold text-slate-800">{{ $hist->tanggal_bayar?->format('d/m/Y') ?? '-' }}</span>
                                            @if(($hist->sumber ?? 'manual') === 'potong_gaji')
                                                <span class="px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/70 text-[9.5px] font-bold">Potong Gaji</span>
                                            @else
                                                <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 text-[9.5px] font-bold">Manual</span>
                                            @endif
                                        </div>
                                        <div class="text-[10.5px] text-slate-500 mt-0.5">
                                            @if(!empty($hist->cicilan_ke))
                                                Ke-{{ $hist->cicilan_ke }} ({{ $hist->periode_bulan ?? '-' }}){{ $hist->keterangan ? ' · ' . $hist->keterangan : '' }}
                                            @else
                                                {{ $hist->keterangan ?: 'Pembayaran cicilan' }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono-num font-bold text-emerald-700 whitespace-nowrap">Rp {{ number_format($hist->nominal, 0, ',', '.') }}</td>
                                    <td class="py-2 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Lunas</span>
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        @if($loop->first && $hist instanceof \App\Models\PinjamanPembayaran)
                                            <form action="{{ route('pinjaman.pembayaran.destroy', $hist) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/70 inline-flex items-center justify-center cursor-pointer" title="Hapus Pembayaran Terakhir">
                                                    <i class="ti ti-trash text-xs"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[10px] text-slate-400">Terkunci</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- MODAL CATAT PEMBAYARAN MANUAL -->
@if($pinjaman->status === 'aktif')
<div class="modal fade" id="modalBayarDetail" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Catat Pembayaran Cicilan</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('pinjaman.cicilan', $pinjaman) }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Bayar <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal_bayar" value="{{ date('Y-m-d') }}" required class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nominal (Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="nominal" value="{{ min($pinjaman->cicilan_per_bulan, $sisaTagihan) }}" required class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200">
                            </div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <input type="text" name="keterangan" value="" placeholder="Otomatis terisi rincian alokasi cicilan (opsional)" class="w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200">
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Pembayaran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('myscript')
<script>
    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: 'Hapus pembayaran ini?',
            text: 'Alokasi ke rencana cicilan akan disesuaikan ulang.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
        }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
</script>
@endpush
