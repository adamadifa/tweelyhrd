@extends('layouts.mobile.modern')

@section('title', 'Slip Gaji')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white active:scale-95 transition-all">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@php
    $primary = $t['primary'] ?? '#C2185B';
    $latestSlip = $slips->first();
    $totalSlip = $slips->count();

    $slipsPayload = $slips->map(function ($s) {
        $pendapatan = [];
        if ($s->mode_gaji === 'bulanan') {
            $pendapatan[] = [
                'nama' => 'Gaji Pokok',
                'ket' => null,
                'subtotal' => (int) ($s->gaji_pokok ?? 0),
            ];
        }
        foreach ($s->items->where('tipe', 'pendapatan') as $item) {
            $pendapatan[] = [
                'nama' => $item->nama_item,
                'ket' => $item->keterangan,
                'subtotal' => (int) $item->subtotal,
            ];
        }

        $potongan = [];
        foreach ($s->items->where('tipe', 'potongan') as $item) {
            $potongan[] = [
                'nama' => $item->nama_item,
                'ket' => $item->keterangan,
                'subtotal' => (int) $item->subtotal,
            ];
        }

        return [
            'id' => $s->id,
            'periode' => $s->period->nama_periode ?? $s->period->kode_periode,
            'status' => strtoupper((string) $s->status),
            'is_paid' => in_array(strtolower((string) $s->status), ['paid', 'final', 'disetujui']),
            'mode' => $s->mode_gaji === 'per_shift_host' ? 'Per Shift Host Live' : 'Bulanan',
            'kpi' => $s->nilai_kpi ?? '-',
            'total_pendapatan' => (int) (($s->gaji_pokok ?? 0) + ($s->tunjangan ?? 0) + ($s->total_pendapatan_lain ?? 0)),
            'total_potongan' => (int) ($s->total_potongan ?? 0),
            'penyesuaian_nominal' => (int) ($s->penyesuaian_nominal ?? 0),
            'penyesuaian_alasan' => $s->penyesuaian_alasan ?? '-',
            'gaji_bersih' => (int) ($s->gaji_bersih ?? 0),
            'sisa_pinjaman' => (int) ($s->sisa_pinjaman ?? 0),
            'pdf_url' => route('mobile.slip.pdf', $s),
            'pendapatan' => $pendapatan,
            'potongan' => $potongan,
        ];
    })->values();
@endphp

@section('content')
<div class="px-3 pt-3 pb-24 min-h-[82vh]"
     x-data="{
        screen: 'list',
        selectedSlip: null,
        slips: @js($slipsPayload),
        openSlip(id) {
            const found = this.slips.find(s => s.id === id);
            if (!found) return;
            this.selectedSlip = found;
            this.screen = 'detail';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        rupiah(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        }
     }">

    <!-- ==================== SCREEN 1: CARD LIST SLIP GAJI ==================== -->
    <div x-show="screen === 'list'" x-transition.opacity.duration.150ms class="space-y-3">

        <!-- Compact & Elegant Summary Card -->
        <div class="rounded-2xl p-4 text-white shadow-md"
             style="background: linear-gradient(135deg, {{ $primary }} 0%, #9D174D 100%);">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-white/75 block">Take Home Pay Terakhir</span>
                    <div class="text-2xl font-black text-white tracking-tight leading-tight mt-0.5 tabular-nums">
                        Rp {{ number_format($latestSlip->gaji_bersih ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                @if($latestSlip)
                    <span class="px-2.5 py-1 rounded-lg bg-white/15 border border-white/15 text-[10.5px] font-bold text-white shrink-0">
                        {{ $latestSlip->period->nama_periode ?? $latestSlip->period->kode_periode }}
                    </span>
                @endif
            </div>

            <div class="mt-3 pt-2.5 border-t border-white/15 flex items-center justify-between text-[11px] text-white/85">
                <div class="flex items-center gap-1.5">
                    <ion-icon name="documents-outline" class="text-xs text-white/75"></ion-icon>
                    <span>Total Slip: <strong class="text-white">{{ $totalSlip }}</strong></span>
                </div>
                <div class="flex items-center gap-1.5">
                    <ion-icon name="ribbon-outline" class="text-xs text-white/75"></ion-icon>
                    <span>KPI Terakhir: <strong class="text-white">{{ $latestSlip->nilai_kpi ?? '-' }}</strong></span>
                </div>
            </div>
        </div>

        <!-- Section Label -->
        <div class="flex items-center justify-between px-0.5 pt-1">
            <span class="text-xs font-bold text-slate-800">Riwayat Slip Gaji</span>
            <span class="text-[10.5px] font-medium text-slate-400">Ketuk untuk lihat slip</span>
        </div>

        <!-- Card List -->
        <div class="space-y-2">
            @forelse($slips as $s)
                @php
                    $st = strtolower((string) $s->status);
                    $stCls = in_array($st, ['paid', 'final', 'disetujui'])
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80'
                        : 'bg-amber-50 text-amber-700 border-amber-200/80';
                @endphp
                <button type="button" @click="openSlip({{ $s->id }})"
                        class="w-full text-left bg-white rounded-xl p-3.5 border border-slate-200/75 shadow-2xs space-y-2.5 active:scale-[0.99] transition cursor-pointer">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center shrink-0">
                                <ion-icon name="receipt-outline" class="text-base"></ion-icon>
                            </div>
                            <div class="min-w-0">
                                <h6 class="text-xs font-bold text-slate-900 truncate mb-0.5">
                                    {{ $s->period->nama_periode ?? $s->period->kode_periode }}
                                </h6>
                                <div class="text-[10.5px] text-slate-500 flex items-center gap-1.5 flex-wrap">
                                    <span>KPI: <strong class="text-slate-700">{{ $s->nilai_kpi ?? '-' }}</strong></span>
                                    <span class="text-slate-300">·</span>
                                    <span class="px-1.5 py-0.2 rounded text-[9.5px] font-bold border {{ $stCls }}">{{ strtoupper($s->status) }}</span>
                                </div>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold shrink-0" style="color: {{ $primary }};">
                            <span>Lihat</span>
                            <ion-icon name="chevron-forward-outline" class="text-xs"></ion-icon>
                        </span>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-[11px] font-medium text-slate-500">Take Home Pay</span>
                        <span class="font-extrabold text-slate-900">Rp {{ number_format($s->gaji_bersih, 0, ',', '.') }}</span>
                    </div>
                </button>
            @empty
                <div class="bg-white rounded-xl p-8 text-center border border-slate-200/75 shadow-2xs space-y-1.5">
                    <div class="w-11 h-11 rounded-xl mx-auto flex items-center justify-center bg-slate-100 text-slate-400">
                        <ion-icon name="document-text-outline" class="text-2xl"></ion-icon>
                    </div>
                    <h6 class="text-xs font-bold text-slate-800 mb-0">Belum ada slip gaji</h6>
                    <p class="text-[11px] text-slate-400 mb-0">Slip gaji akan muncul setelah proses payroll selesai.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- ==================== SCREEN 2: DETAIL SLIP GAJI (DESAIN SLIP RESMI) ==================== -->
    <div x-show="screen === 'detail'" x-cloak x-transition.opacity.duration.150ms class="space-y-3">

        <!-- Top Action Bar -->
        <div class="flex items-center justify-between px-0.5">
            <button type="button" @click="screen = 'list'"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 active:scale-95 transition cursor-pointer">
                <ion-icon name="arrow-back-outline" class="text-base"></ion-icon>
                <span>Daftar Slip</span>
            </button>
            <a :href="selectedSlip?.pdf_url || '#'" target="_blank"
               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-white font-bold text-[11px] active:scale-95 transition"
               style="background-color: {{ $primary }};">
                <ion-icon name="download-outline" class="text-xs"></ion-icon>
                <span>Unduh PDF</span>
            </a>
        </div>

        <!-- Elegant Ticket-Style Slip Document -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-md overflow-hidden" x-show="selectedSlip">

            <!-- Gradient Header -->
            <div class="p-4 text-white"
                 style="background: linear-gradient(135deg, {{ $primary }} 0%, #9D174D 100%);">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[9.5px] font-bold uppercase tracking-widest text-white/75 mb-0.5">{{ $general_setting->nama_perusahaan ?? 'Tweelyforbag' }}</p>
                        <h5 class="text-sm font-black tracking-tight text-white mb-0">Slip Gaji Karyawan</h5>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                        <ion-icon name="receipt-outline" class="text-lg text-white"></ion-icon>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/15 border border-white/15 text-[11px] font-bold text-white">
                        <ion-icon name="calendar-outline" class="text-xs"></ion-icon>
                        <span x-text="selectedSlip?.periode"></span>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider"
                          :class="selectedSlip?.is_paid ? 'bg-emerald-400/25 text-emerald-50 border border-emerald-200/30' : 'bg-amber-400/25 text-amber-50 border border-amber-200/30'"
                          x-text="selectedSlip?.status"></span>
                </div>
            </div>

            <!-- Info Karyawan -->
            <div class="px-4 py-3.5 bg-slate-50/70 grid grid-cols-2 gap-y-2.5 gap-x-3 text-[11px]">
                <div>
                    <span class="text-slate-400 block text-[10px] font-medium">Nama Karyawan</span>
                    <span class="font-bold text-slate-900">{{ $karyawan->nama_lengkap ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[10px] font-medium">NIK</span>
                    <span class="font-semibold text-slate-800">{{ $karyawan->nik ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[10px] font-medium">Divisi / Jabatan</span>
                    <span class="font-semibold text-slate-800">{{ $karyawan->divisi->nama_divisi ?? '-' }} · {{ $karyawan->jabatan->nama_jabatan ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[10px] font-medium">Mode Gaji · KPI</span>
                    <span class="font-semibold text-slate-800" x-text="(selectedSlip?.mode || '-') + ' · KPI ' + (selectedSlip?.kpi ?? '-')"></span>
                </div>
            </div>

            <!-- Notched Ticket Divider -->
            <div class="relative flex items-center">
                <div class="w-4 h-4 rounded-full bg-slate-100 border-r border-slate-200/80 -ml-2 shrink-0"></div>
                <div class="flex-1 border-t border-dashed border-slate-200"></div>
                <div class="w-4 h-4 rounded-full bg-slate-100 border-l border-slate-200/80 -mr-2 shrink-0"></div>
            </div>

            <!-- Rincian Pendapatan -->
            <div class="px-4 py-3.5 space-y-2.5">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-slate-700">Rincian Pendapatan</span>
                </div>
                <div class="space-y-2 text-xs">
                    <template x-for="(item, idx) in (selectedSlip?.pendapatan || [])" :key="'in-' + idx">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-slate-700 font-medium" x-text="item.nama"></div>
                                <div class="text-[10px] text-slate-400" x-show="item.ket" x-text="item.ket"></div>
                            </div>
                            <span class="font-semibold text-slate-900 shrink-0 tabular-nums" x-text="rupiah(item.subtotal)"></span>
                        </div>
                    </template>
                </div>
                <div class="px-2.5 py-2 rounded-lg bg-emerald-50/70 border border-emerald-100 flex items-center justify-between text-xs font-bold">
                    <span class="text-emerald-800">Total Pendapatan</span>
                    <span class="text-emerald-700 tabular-nums" x-text="rupiah(selectedSlip?.total_pendapatan)"></span>
                </div>
            </div>

            <div class="mx-4 border-t border-dashed border-slate-200"></div>

            <!-- Rincian Potongan -->
            <div class="px-4 py-3.5 space-y-2.5">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-slate-700">Rincian Potongan</span>
                </div>
                <div class="space-y-2 text-xs">
                    <template x-if="(selectedSlip?.potongan || []).length === 0">
                        <div class="text-slate-400 text-[11px] italic">Tidak ada potongan pada periode ini.</div>
                    </template>
                    <template x-for="(item, idx) in (selectedSlip?.potongan || [])" :key="'out-' + idx">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-slate-700 font-medium" x-text="item.nama"></div>
                                <div class="text-[10px] text-slate-400" x-show="item.ket" x-text="item.ket"></div>
                            </div>
                            <span class="font-semibold text-rose-600 shrink-0 tabular-nums" x-text="'-' + rupiah(item.subtotal)"></span>
                        </div>
                    </template>
                </div>
                <div class="px-2.5 py-2 rounded-lg bg-rose-50/70 border border-rose-100 flex items-center justify-between text-xs font-bold">
                    <span class="text-rose-800">Total Potongan</span>
                    <span class="text-rose-700 tabular-nums" x-text="'-' + rupiah(selectedSlip?.total_potongan)"></span>
                </div>
            </div>

            <!-- Penyesuaian (jika ada) -->
            <template x-if="selectedSlip && selectedSlip.penyesuaian_nominal !== 0">
                <div class="mx-4 mb-3 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/70 flex items-center justify-between text-xs">
                    <span class="text-slate-600" x-text="'Penyesuaian (' + selectedSlip.penyesuaian_alasan + ')'"></span>
                    <span class="font-bold text-slate-900 tabular-nums"
                          x-text="(selectedSlip.penyesuaian_nominal >= 0 ? '+' : '') + rupiah(selectedSlip.penyesuaian_nominal)"></span>
                </div>
            </template>

            <!-- Notched Ticket Divider -->
            <div class="relative flex items-center">
                <div class="w-4 h-4 rounded-full bg-slate-100 border-r border-slate-200/80 -ml-2 shrink-0"></div>
                <div class="flex-1 border-t border-dashed border-slate-200"></div>
                <div class="w-4 h-4 rounded-full bg-slate-100 border-l border-slate-200/80 -mr-2 shrink-0"></div>
            </div>

            <!-- Take Home Pay Hero Footer -->
            <div class="p-4 bg-slate-50/60 space-y-2.5">
                <div class="rounded-xl p-3.5 text-white flex items-center justify-between shadow-sm"
                     style="background: linear-gradient(135deg, {{ $primary }} 0%, #9D174D 100%);">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-white/80">Take Home Pay</div>
                        <div class="text-[10.5px] text-white/75">Penerimaan Bersih</div>
                    </div>
                    <div class="text-xl font-black tabular-nums text-white" x-text="rupiah(selectedSlip?.gaji_bersih)"></div>
                </div>

                <div class="flex items-center justify-between text-[10.5px] text-slate-500 px-0.5">
                    <span class="inline-flex items-center gap-1 text-emerald-600 font-semibold">
                        <ion-icon name="shield-checkmark-outline" class="text-xs"></ion-icon>
                        Slip Digital Resmi
                    </span>
                    <span x-show="(selectedSlip?.sisa_pinjaman || 0) > 0"
                          x-text="'Sisa Kasbon: ' + rupiah(selectedSlip?.sisa_pinjaman)"></span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
