@extends('layouts.mobile.modern')

@section('title', 'Slip Gaji & Poin')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white active:scale-95 transition-all">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@section('content')
<div class="px-2.5 pt-2.5 pb-24">
    <h6 class="font-bold text-xs text-gray-700 mb-2">Slip Gaji Saya</h6>
    @forelse($slips as $s)
        <div class="bg-white rounded-[16px] p-3.5 shadow-sm border border-gray-100 mb-2.5 flex justify-between items-center text-xs">
            <div>
                <div class="font-bold text-gray-800">{{ $s->period->nama_periode ?? $s->period->kode_periode }}</div>
                <div class="text-[11px] text-gray-500 mt-0.5">Take Home Pay: <strong class="text-gray-900">Rp {{ number_format($s->gaji_bersih, 0, ',', '.') }}</strong></div>
                <div class="text-[10px] text-gray-400">KPI: {{ $s->nilai_kpi ?? '-' }} · {{ strtoupper($s->status) }}</div>
            </div>
            <a href="{{ route('payroll.pdf', $s) }}" target="_blank" class="px-3 py-1.5 rounded-xl text-white font-bold text-[11px]" style="background-color: {{ $t['primary'] }};">
                PDF
            </a>
        </div>
    @empty
        <div class="bg-white rounded-[14px] p-4 shadow-sm border border-gray-100 text-center text-gray-400 text-xs mb-4">Belum ada slip gaji tersedia.</div>
    @endforelse

    <h6 class="font-bold text-xs text-gray-700 mt-4 mb-2">Catatan Negative Point</h6>
    @forelse($poinList as $p)
        <div class="bg-white rounded-[14px] p-3 shadow-sm border border-gray-100 mb-2 flex justify-between items-center text-xs">
            <div>
                <div class="font-bold text-gray-800">{{ $p->tanggal->format('d/m/Y') }} · {{ strtoupper(str_replace('_', ' ', $p->sumber)) }}</div>
                <div class="text-[10.5px] text-gray-400">{{ $p->keterangan ?? '-' }}</div>
            </div>
            <div class="text-right text-rose-600 font-bold">
                {{ $p->poin }} Poin
                <div class="text-[10px]">-Rp {{ number_format($p->nilai_rupiah, 0, ',', '.') }}</div>
            </div>
        </div>
    @empty
        <div class="text-gray-400 text-xs mb-4">Tidak ada negative point.</div>
    @endforelse

    <h6 class="font-bold text-xs text-gray-700 mt-4 mb-2">Pinjaman / Kasbon</h6>
    @forelse($pinjamanList as $pj)
        <div class="bg-white rounded-[14px] p-3 shadow-sm border border-gray-100 mb-2 flex justify-between items-center text-xs">
            <div>
                <div class="font-bold text-gray-800">Total: Rp {{ number_format($pj->nominal_awal, 0, ',', '.') }}</div>
                <div class="text-[10.5px] text-gray-400">Status: {{ strtoupper($pj->status) }}</div>
            </div>
            <div class="font-bold text-gray-900">Sisa: Rp {{ number_format($pj->sisa_pinjaman, 0, ',', '.') }}</div>
        </div>
    @empty
        <div class="text-gray-400 text-xs">Tidak ada pinjaman aktif.</div>
    @endforelse
</div>
@endsection
