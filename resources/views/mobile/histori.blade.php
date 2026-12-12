@extends('layouts.mobile.modern')

@section('title', 'Riwayat Presensi')

@section('header_left')
    <a href="{{ route('mobile.presensi') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 text-white active:scale-95 transition">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@section('content')
<div class="px-3 pt-3 pb-24 space-y-2.5">
    @if($karyawan?->isHostLive())
        @forelse($sesiList as $sl)
            @php
                $isLive = $sl->jam_checkout === null;
                $rep = $sl->report;
                $detailPayload = [
                    'tanggal' => $sl->tanggal->translatedFormat('l, d F Y'),
                    'title' => 'Shift ' . ($sl->shift->shift_ke ?? '-') . ' · ' . strtoupper($sl->platform),
                    'jam' => ($sl->jam_checkin?->format('H:i') ?? '--:--') . ' – ' . ($sl->jam_checkout?->format('H:i') ?? 'Live') . ' WIB',
                    'durasi' => ($isLive ? 'Berjalan' : $sl->durasi_menit_aktual . ' mnt') . ($sl->menit_telat > 0 ? ' · Telat ' . $sl->menit_telat . 'm' : ' · Tepat'),
                    'upah' => $isLive ? 'Menunggu Pulang' : 'Rp ' . number_format($sl->upah_terhitung, 0, ',', '.'),
                    'statusLabel' => $isLive ? 'Sedang Live' : str_replace('_', ' ', ucfirst($sl->status_selesai)),
                    'statusClass' => $isLive ? 'bg-emerald-100 text-emerald-700' : ($sl->status_selesai === 'penuh' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-700'),
                    'fotoIn' => $sl->foto_checkin ? asset('storage/' . $sl->foto_checkin) : null,
                    'fotoOut' => $sl->foto_checkout ? asset('storage/' . $sl->foto_checkout) : null,
                    'hasReport' => (bool) $rep,
                    'repStatus' => $rep ? ucfirst($rep->status) : null,
                    'repStatusClass' => $rep?->status === 'disetujui' ? 'bg-emerald-100 text-emerald-700' : ($rep?->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'),
                    'qty' => $rep ? number_format($rep->qty_terjual, 0) : '0',
                    'qtyEfektif' => $rep ? number_format($rep->qty_efektif, 1) : '0',
                    'tap' => $rep ? number_format($rep->tap_layar) : '0',
                    'isCohost' => (bool) $rep?->is_cohost,
                    'screenshot' => $rep?->screenshot ? asset('storage/' . $rep->screenshot) : null,
                ];
            @endphp
            <button type="button"
                    onclick='openHostSesiDetail(@json($detailPayload))'
                    class="w-full text-left bg-white hover:bg-slate-50 active:scale-[0.99] transition rounded-2xl p-3.5 border border-slate-200/80 shadow-xs flex justify-between items-center text-xs cursor-pointer">
                <div class="flex items-center gap-3 min-w-0">
                    @if($sl->foto_checkin)
                        <img src="{{ asset('storage/' . $sl->foto_checkin) }}" class="w-11 h-11 rounded-xl object-cover border border-slate-200 shrink-0">
                    @else
                        <div class="w-11 h-11 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 shrink-0"><ion-icon name="radio-outline" class="text-lg"></ion-icon></div>
                    @endif
                    <div class="min-w-0">
                        <div class="font-semibold text-slate-900 truncate">{{ $sl->tanggal->format('d M Y') }} · Shift {{ $sl->shift->shift_ke ?? '-' }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5 truncate">{{ strtoupper($sl->platform) }} · {{ $isLive ? 'Sedang Live' : $sl->durasi_menit_aktual . ' menit' }} @if($rep) · {{ $rep->qty_terjual }} qty @endif</div>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <div class="font-semibold text-emerald-700 tabular-nums">{{ $isLive ? '-' : 'Rp ' . number_format($sl->upah_terhitung, 0, ',', '.') }}</div>
                    <ion-icon name="chevron-forward-outline" class="text-sm text-slate-300"></ion-icon>
                </div>
            </button>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center text-slate-400 text-xs border border-slate-200/80">Belum ada sesi live tercatat.</div>
        @endforelse
    @else
        @forelse($historiPresensi as $hp)
            <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-xs flex justify-between items-center text-xs">
                <div class="flex items-center gap-3">
                    @if($hp->foto_masuk)
                        <img src="{{ asset('storage/' . $hp->foto_masuk) }}" class="w-11 h-11 rounded-xl object-cover border border-slate-200">
                    @else
                        <div class="w-11 h-11 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400"><ion-icon name="person-outline" class="text-lg"></ion-icon></div>
                    @endif
                    <div>
                        <div class="font-semibold text-slate-900">{{ $hp->tanggal->format('d M Y') }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            Masuk {{ substr($hp->jam_masuk ?? '--:--', 0, 5) }} · Pulang {{ substr($hp->jam_pulang ?? '--:--', 0, 5) }}
                        </div>
                    </div>
                </div>
                <div class="text-right">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-medium text-[11px]">{{ ucfirst($hp->status) }}</span>
                    @if($hp->menit_telat > 0)
                        <div class="text-rose-600 font-medium text-[10.5px] mt-1 tabular-nums">Telat {{ $hp->menit_telat }} mnt</div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center text-slate-400 text-xs border border-slate-200/80">Belum ada histori presensi.</div>
        @endforelse
    @endif
</div>
@include('layouts.mobile.host-sesi-detail-modal')
@endsection
