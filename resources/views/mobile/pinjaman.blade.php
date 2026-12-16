@extends('layouts.mobile.modern')

@section('title', 'Pinjaman & Kasbon')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white active:scale-95 transition-all">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@php
    $primary = $t['primary'] ?? '#C2185B';
    $totalAwal = $pinjamanList->sum('nominal_awal');
    $totalSisa = $pinjamanList->sum('sisa_pinjaman');
    $totalTerbayar = max(0, $totalAwal - $totalSisa);
    $allPembayaran = $pinjamanList->flatMap(function ($pj) {
        return $pj->pembayaran->map(function ($pb) use ($pj) {
            $pb->pinjaman_label = 'Pinjaman Rp ' . number_format($pj->nominal_awal, 0, ',', '.');
            return $pb;
        });
    })->sortByDesc(fn($pb) => ($pb->tanggal_bayar ?? '') . '-' . str_pad((string) $pb->id, 6, '0', STR_PAD_LEFT))->values();
@endphp

@section('content')
<div class="px-3 pt-3 pb-24 space-y-3 min-h-[82vh]" x-data="{ tab: 'pinjaman', openId: {{ $pinjamanList->first()->id ?? 'null' }} }">

    <!-- Gradient Summary Card -->
    <div class="rounded-2xl p-4 text-white shadow-md"
         style="background: linear-gradient(135deg, {{ $primary }} 0%, #9D174D 100%);">
        <div class="flex items-center justify-between gap-3 mb-3.5">
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-wider text-white/75 mb-0.5">Fasilitas Karyawan</p>
                <h5 class="text-sm font-extrabold text-white tracking-tight mb-0">Pinjaman &amp; Kasbon</h5>
            </div>
            <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                <ion-icon name="wallet-outline" class="text-lg text-white"></ion-icon>
            </div>
        </div>

        <div class="rounded-xl bg-white/15 border border-white/15 p-3 mb-2.5 flex items-center justify-between">
            <div>
                <span class="text-[10px] font-semibold text-white/80 block">Total Sisa Tagihan</span>
                <span class="text-xl font-black text-white tracking-tight">Rp {{ number_format($totalSisa, 0, ',', '.') }}</span>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-white/15 border border-white/15 text-[10px] font-bold text-white">
                {{ $pinjamanList->count() }} Pinjaman
            </span>
        </div>

        <div class="rounded-xl bg-white/15 border border-white/15 grid grid-cols-2 divide-x divide-white/20 text-center py-2">
            <div class="px-2">
                <span class="block text-sm font-black text-white leading-tight">Rp {{ number_format($totalAwal, 0, ',', '.') }}</span>
                <span class="text-[10px] font-semibold text-white/80 block mt-0.5">Total Pinjaman</span>
            </div>
            <div class="px-2">
                <span class="block text-sm font-black text-white leading-tight">Rp {{ number_format($totalTerbayar, 0, ',', '.') }}</span>
                <span class="text-[10px] font-semibold text-white/80 block mt-0.5">Sudah Terbayar</span>
            </div>
        </div>
    </div>

    <!-- Segmented Tabs -->
    <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/60">
        <button type="button" @click="tab = 'pinjaman'"
                :class="tab === 'pinjaman' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'text-slate-500 font-semibold'"
                class="py-1.5 rounded-lg text-[11px] transition cursor-pointer text-center">
            Daftar Pinjaman ({{ $pinjamanList->count() }})
        </button>
        <button type="button" @click="tab = 'histori'"
                :class="tab === 'histori' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'text-slate-500 font-semibold'"
                class="py-1.5 rounded-lg text-[11px] transition cursor-pointer text-center">
            Histori Bayar ({{ $allPembayaran->count() }})
        </button>
    </div>

    <!-- TAB 1: List Pinjaman -->
    <div x-show="tab === 'pinjaman'" class="space-y-2.5">
        @forelse($pinjamanList as $pj)
            @php
                $terbayar = max(0, $pj->nominal_awal - $pj->sisa_pinjaman);
                $pct = $pj->nominal_awal > 0 ? min(100, round(($terbayar / $pj->nominal_awal) * 100)) : 0;
                $isLunas = $pj->status === 'lunas' || $pj->sisa_pinjaman <= 0;
                $stCls = $isLunas
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80'
                    : 'bg-amber-50 text-amber-700 border-amber-200/80';
            @endphp
            <div class="bg-white rounded-xl border border-slate-200/75 shadow-2xs overflow-hidden">
                <button type="button" @click="openId = openId === {{ $pj->id }} ? null : {{ $pj->id }}"
                        class="w-full text-left p-3.5 space-y-2.5 cursor-pointer">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0"
                                 style="background: {{ $primary }}12; color: {{ $primary }}; border-color: {{ $primary }}30;">
                                <ion-icon name="cash-outline" class="text-base"></ion-icon>
                            </div>
                            <div class="min-w-0">
                                <h6 class="text-xs font-bold text-slate-900 truncate mb-0.5">
                                    Rp {{ number_format($pj->nominal_awal, 0, ',', '.') }}
                                </h6>
                                <div class="text-[10.5px] text-slate-500">
                                    {{ $pj->tanggal_pinjam ? $pj->tanggal_pinjam->translatedFormat('d M Y') : '-' }}
                                    @if($pj->keterangan)
                                        · {{ $pj->keterangan }}
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $stCls }}">
                                {{ $isLunas ? 'Lunas' : 'Aktif' }}
                            </span>
                            <ion-icon name="chevron-down-outline" class="text-slate-400 text-sm transition-transform"
                                      :class="openId === {{ $pj->id }} ? 'rotate-180' : ''"></ion-icon>
                        </div>
                    </div>

                    <!-- Progress -->
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-[10.5px]">
                            <span class="text-slate-500">Terbayar {{ $pct }}%</span>
                            <span class="font-bold text-slate-800">Sisa: Rp {{ number_format($pj->sisa_pinjaman, 0, ',', '.') }}</span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full transition-all"
                                 style="width: {{ $pct }}%; background-color: {{ $isLunas ? '#10b981' : $primary }};"></div>
                        </div>
                    </div>
                </button>

                <!-- Expandable Detail Cicilan & Histori -->
                <div x-show="openId === {{ $pj->id }}" x-cloak class="border-t border-slate-100 bg-slate-50/60 p-3.5 space-y-3">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Rencana Cicilan</div>
                        @if($pj->cicilan->isNotEmpty())
                            <div class="bg-white rounded-lg border border-slate-200/70 divide-y divide-slate-100">
                                @foreach($pj->cicilan as $cc)
                                    @php
                                        $ccNom = (int) ($cc->nominal ?? 0);
                                        $ccTerbayar = (int) ($cc->nominal_terbayar ?? 0);
                                        $ccLunas = $ccTerbayar >= $ccNom && $ccNom > 0 || $cc->status === 'lunas';
                                    @endphp
                                    <div class="px-2.5 py-2 flex items-center justify-between text-[11px]">
                                        <div>
                                            <span class="font-semibold text-slate-800">Ke-{{ $cc->cicilan_ke }}</span>
                                            <span class="text-slate-400 ml-1">({{ $cc->periode_bulan }})</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-slate-800">Rp {{ number_format($ccNom, 0, ',', '.') }}</span>
                                            <span class="px-1.5 py-0.2 rounded text-[9.5px] font-bold {{ $ccLunas ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                                {{ $ccLunas ? 'Lunas' : 'Jadwal' }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-[11px] text-slate-400">Belum ada jadwal cicilan.</div>
                        @endif
                    </div>

                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Histori Pembayaran</div>
                        @if($pj->pembayaran->isNotEmpty())
                            <div class="bg-white rounded-lg border border-slate-200/70 divide-y divide-slate-100">
                                @foreach($pj->pembayaran as $pb)
                                    <div class="px-2.5 py-2 flex items-center justify-between gap-2 text-[11px]">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-800 flex items-center gap-1.5">
                                                <span>{{ \Carbon\Carbon::parse($pb->tanggal_bayar)->translatedFormat('d M Y') }}</span>
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ ($pb->sumber ?? 'manual') === 'potong_gaji' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-600' }}">
                                                    {{ ($pb->sumber ?? 'manual') === 'potong_gaji' ? 'Potong Gaji' : 'Manual' }}
                                                </span>
                                            </div>
                                            @if($pb->keterangan)
                                                <div class="text-[10px] text-slate-400 truncate">{{ $pb->keterangan }}</div>
                                            @endif
                                        </div>
                                        <span class="font-bold text-emerald-600 shrink-0">+Rp {{ number_format($pb->nominal, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-[11px] text-slate-400">Belum ada riwayat pembayaran.</div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl p-8 text-center border border-slate-200/75 shadow-2xs space-y-1.5">
                <div class="w-11 h-11 rounded-xl mx-auto flex items-center justify-center bg-slate-100 text-slate-400">
                    <ion-icon name="wallet-outline" class="text-2xl"></ion-icon>
                </div>
                <h6 class="text-xs font-bold text-slate-800 mb-0">Tidak ada pinjaman aktif</h6>
                <p class="text-[11px] text-slate-400 mb-0">Anda tidak memiliki catatan pinjaman atau kasbon.</p>
            </div>
        @endforelse
    </div>

    <!-- TAB 2: Histori Pembayaran -->
    <div x-show="tab === 'histori'" x-cloak class="space-y-2">
        @forelse($allPembayaran as $pb)
            <div class="bg-white rounded-xl p-3 border border-slate-200/75 shadow-2xs space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center shrink-0">
                            <ion-icon name="checkmark-circle-outline" class="text-base"></ion-icon>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5 flex-wrap">
                                <span>{{ \Carbon\Carbon::parse($pb->tanggal_bayar)->translatedFormat('d M Y') }}</span>
                                <span class="px-1.5 py-0.2 rounded text-[9.5px] font-bold {{ ($pb->sumber ?? 'manual') === 'potong_gaji' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ($pb->sumber ?? 'manual') === 'potong_gaji' ? 'Potong Gaji' : 'Bayar Manual' }}
                                </span>
                            </div>
                            <div class="text-[10.5px] text-slate-500 mt-0.5">{{ $pb->pinjaman_label }}</div>
                        </div>
                    </div>
                    <span class="text-xs font-extrabold text-emerald-600 shrink-0">
                        +Rp {{ number_format($pb->nominal, 0, ',', '.') }}
                    </span>
                </div>
                @if($pb->keterangan)
                    <div class="text-[11px] text-slate-600 pt-1.5 border-t border-slate-100 leading-relaxed">
                        {{ $pb->keterangan }}
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl p-8 text-center border border-slate-200/75 shadow-2xs space-y-1.5">
                <div class="w-11 h-11 rounded-xl mx-auto flex items-center justify-center bg-slate-100 text-slate-400">
                    <ion-icon name="receipt-outline" class="text-2xl"></ion-icon>
                </div>
                <h6 class="text-xs font-bold text-slate-800 mb-0">Belum ada histori pembayaran</h6>
                <p class="text-[11px] text-slate-400 mb-0">Riwayat cicilan yang sudah dibayar akan tampil di sini.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
