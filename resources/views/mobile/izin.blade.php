@extends('layouts.mobile.modern')

@section('title', 'Pengajuan Izin & Cuti')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white active:scale-95 transition-all">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@section('content')
<div class="px-2.5 pt-2.5 pb-24">
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-2 rounded-xl text-xs font-semibold mb-3">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold mb-3">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-[16px] p-4 shadow-sm border border-gray-100 mb-4">
        <h6 class="font-bold text-sm text-gray-800 mb-3">Form Pengajuan Izin / Cuti</h6>
        <form action="{{ route('mobile.izin.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Jenis Izin / Cuti</label>
                <select name="master_cuti_id" class="w-full h-10 px-3 text-xs rounded-xl border border-gray-200 bg-white font-semibold" required>
                    @foreach($masterCutiList as $mc)
                        <option value="{{ $mc->id }}">{{ $mc->nama_cuti }} ({{ $mc->kode_cuti }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" value="{{ date('Y-m-d') }}" class="w-full h-10 px-3 text-xs rounded-xl border border-gray-200 bg-white" required>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" value="{{ date('Y-m-d') }}" class="w-full h-10 px-3 text-xs rounded-xl border border-gray-200 bg-white" required>
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Durasi</label>
                <select name="durasi_tipe" class="w-full h-10 px-3 text-xs rounded-xl border border-gray-200 bg-white font-semibold">
                    <option value="penuh">1 Hari Penuh</option>
                    <option value="setengah_hari">½ Hari Kerja</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-xs font-bold text-gray-700 cursor-pointer">
                <input type="checkbox" name="ada_surat_dokter" value="1"> <span>Melampirkan Surat Dokter</span>
            </label>
            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Alasan</label>
                <textarea name="alasan" rows="2" class="w-full p-2.5 text-xs rounded-xl border border-gray-200 bg-white" placeholder="Keterangan singkat..."></textarea>
            </div>
            <button type="submit" class="w-full h-11 rounded-xl text-white text-xs font-bold shadow-sm" style="background-color: {{ $t['primary'] }};">
                Kirim Pengajuan
            </button>
        </form>
    </div>

    <h6 class="font-bold text-xs text-gray-700 mb-2">Riwayat Pengajuan Saya</h6>
    @forelse($izinList as $iz)
        <div class="bg-white rounded-[14px] p-3 shadow-sm border border-gray-100 mb-2 text-xs">
            <div class="flex justify-between items-center">
                <span class="font-bold text-gray-800">{{ $iz->masterCuti->nama_cuti ?? $iz->jenis }}</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $iz->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : ($iz->status === 'ditolak' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ ucfirst($iz->status) }}</span>
            </div>
            <div class="text-[11px] text-gray-400 mt-0.5">{{ $iz->tanggal_mulai->format('d/m/Y') }} – {{ $iz->tanggal_selesai->format('d/m/Y') }} ({{ $iz->durasi_tipe === 'setengah_hari' ? '½ Hari' : 'Penuh' }})</div>
            @if($iz->peringatan_sop)
                <div class="text-rose-600 font-semibold text-[10.5px] mt-1">{{ $iz->peringatan_sop }}</div>
            @endif
        </div>
    @empty
        <div class="text-center text-gray-400 py-6 text-xs">Belum ada pengajuan izin/cuti.</div>
    @endforelse
</div>
@endsection
