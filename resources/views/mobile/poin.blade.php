@extends('layouts.mobile.modern')

@section('title', 'Poin Negatif')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white active:scale-95 transition-all">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@php
    $primary = $t['primary'] ?? '#C2185B';
    $totalKejadian = $poinList->count();
    $totalPoin = $poinList->sum('poin');
    $totalRupiah = $poinList->sum('nilai_rupiah');
@endphp

@section('content')
<div class="px-3 pt-3 pb-24 space-y-3 min-h-[82vh]">

    <!-- Gradient Summary Card -->
    <div class="rounded-2xl p-4 text-white shadow-md"
         style="background: linear-gradient(135deg, #E11D48 0%, #9F1239 100%);">
        <div class="flex items-center justify-between gap-3 mb-3.5">
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-wider text-white/75 mb-0.5">Kedisiplinan</p>
                <h5 class="text-sm font-extrabold text-white tracking-tight mb-0">Catatan Poin Negatif</h5>
            </div>
            <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                <ion-icon name="alert-circle-outline" class="text-lg text-white"></ion-icon>
            </div>
        </div>

        <div class="rounded-xl bg-white/15 border border-white/15 grid grid-cols-3 divide-x divide-white/20 text-center py-2.5">
            <div class="px-1">
                <span class="block text-lg font-black text-white leading-tight">{{ $totalKejadian }}</span>
                <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Catatan</span>
            </div>
            <div class="px-1">
                <span class="block text-lg font-black text-white leading-tight">{{ $totalPoin }}</span>
                <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Total Poin</span>
            </div>
            <div class="px-1">
                <span class="block text-sm font-black text-white leading-tight mt-0.5">Rp {{ number_format($totalRupiah, 0, ',', '.') }}</span>
                <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Potongan</span>
            </div>
        </div>
    </div>

    <!-- Filter Bulan -->
    <form method="GET" action="{{ route('mobile.poin') }}"
          class="bg-white rounded-xl p-2.5 border border-slate-200/75 shadow-2xs flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-xs font-semibold text-slate-600 pl-1">
            <ion-icon name="calendar-outline" class="text-sm text-rose-500"></ion-icon>
            <span>Periode</span>
        </div>
        <div class="flex items-center gap-1.5 flex-1 justify-end">
            <select name="bulan" onchange="this.form.submit()"
                    class="h-8.5 px-2.5 text-xs font-semibold text-slate-800 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none cursor-pointer">
                <option value="all" {{ $bulan === 'all' ? 'selected' : '' }}>Semua Bulan</option>
                @foreach($availableMonths as $m)
                    <option value="{{ $m }}" {{ $bulan === $m ? 'selected' : '' }}>
                        {{ \Carbon\Carbon::createFromFormat('Y-m', $m)->translatedFormat('F Y') }}
                    </option>
                @endforeach
            </select>
            @if($bulan !== 'all')
                <a href="{{ route('mobile.poin') }}"
                   class="h-8.5 px-2.5 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-semibold inline-flex items-center">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Section Label -->
    <div class="flex items-center justify-between px-0.5 pt-1">
        <span class="text-xs font-bold text-slate-800">Riwayat Catatan</span>
        <span class="text-[10.5px] font-medium text-slate-400">
            {{ $bulan === 'all' ? '30 data terakhir' : \Carbon\Carbon::createFromFormat('Y-m', $bulan)->translatedFormat('F Y') }}
        </span>
    </div>

    <!-- List Poin Negatif -->
    <div class="space-y-2">
        @forelse($poinList as $p)
            <div class="bg-white rounded-xl p-3 border border-slate-200/75 shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-rose-50 border border-rose-200/70 text-rose-600 flex items-center justify-center shrink-0">
                            <ion-icon name="warning-outline" class="text-base"></ion-icon>
                        </div>
                        <div class="min-w-0">
                            <h6 class="text-xs font-bold text-slate-900 truncate mb-0.5">
                                {{ strtoupper(str_replace('_', ' ', $p->sumber)) }}
                            </h6>
                            <div class="text-[10.5px] text-slate-500">
                                {{ $p->tanggal->translatedFormat('d M Y') }}
                            </div>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80">
                            {{ $p->poin }} Poin
                        </span>
                        <div class="text-[11px] font-bold text-rose-600 mt-0.5">
                            -Rp {{ number_format($p->nilai_rupiah, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                @if($p->keterangan)
                    <div class="text-[11px] text-slate-600 pt-1.5 border-t border-slate-100 leading-relaxed">
                        {{ $p->keterangan }}
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl p-8 text-center border border-slate-200/75 shadow-2xs space-y-1.5">
                <div class="w-11 h-11 rounded-xl mx-auto flex items-center justify-center bg-emerald-50 text-emerald-500">
                    <ion-icon name="checkmark-done-outline" class="text-2xl"></ion-icon>
                </div>
                <h6 class="text-xs font-bold text-slate-800 mb-0">Tidak ada poin negatif</h6>
                <p class="text-[11px] text-slate-400 mb-0">Catatan kedisiplinan Anda bersih tanpa pelanggaran.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
