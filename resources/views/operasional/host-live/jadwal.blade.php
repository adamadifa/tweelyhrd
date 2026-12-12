@extends('layouts.app')
@section('titlepage', 'Jadwal 6 Shift Host Live')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="calendar-clock" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Jadwal 6 Shift Host Live</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Penjadwalan Shopee &amp; TikTok, split shift, serta pencatatan backup jadwal kosong (SOP 4 poin)
            </p>
        </div>

        <button type="button" data-bs-toggle="modal" data-bs-target="#modalJadwalHost"
                class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs cursor-pointer self-start md:self-auto"
                style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Atur Jadwal Shift</span>
        </button>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Terjadwal</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['terjadwal'] }}</span>
                    <span class="text-[10px] text-white/55 block">Tanggal {{ $tanggal }}</span>
                </div>
                <i data-lucide="calendar" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Selesai</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['selesai'] }}</span>
                    <span class="text-[10px] text-white/55 block">Shift terlaksana</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Backup</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['backup'] }}</span>
                    <span class="text-[10px] text-white/55 block">Host lain / kantor / freelancer</span>
                </div>
                <i data-lucide="repeat" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Kosong</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['kosong'] }}</span>
                    <span class="text-[10px] text-white/55 block">Tidak terbackup</span>
                </div>
                <i data-lucide="alert-triangle" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR (V2 NO-LABEL, h-[34px], LUCIDE ICON PREFIX) -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
        <form action="{{ route('host-live.jadwal') }}" method="GET" class="w-full">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                <div class="lg:col-span-5 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="tanggal" value="{{ $tanggal }}" class="flatpickr-date w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                </div>
                <div class="lg:col-span-5 relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tv" class="w-3.5 h-3.5"></i></div>
                    <select name="platform" class="select2 w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        <option value="">Semua Platform</option>
                        <option value="shopee" @selected($platform === 'shopee')>Shopee</option>
                        <option value="tiktok" @selected($platform === 'tiktok')>TikTok</option>
                    </select>
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Tampilkan</span>
                    </button>
                    @if($platform || $tanggal !== now()->format('Y-m-d'))
                        <a href="{{ route('host-live.jadwal') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- 4. TABLE VIEW -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="radio" class="w-3.5 h-3.5 text-white/80"></i> Jadwal Live Tanggal {{ \Carbon\Carbon::parse($tanggal)->format('d/m/Y') }}</span>
                                <span class="text-[11px] font-mono-num text-white/80">Total: {{ $schedules->count() }} Slot</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Platform</th>
                        <th class="py-2 px-3">Shift &amp; Jam</th>
                        <th class="py-2 px-3">Host Utama</th>
                        <th class="py-2 px-3">Backup Oleh</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3">Catatan</th>
                        <th class="py-2 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($schedules as $sc)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 uppercase font-bold">{{ $sc->platform }}</td>
                            <td class="py-1.5 px-3 font-mono-num">Shift {{ $sc->shift->shift_ke ?? '-' }} ({{ substr($sc->shift->jam_mulai ?? '', 0, 5) }}–{{ substr($sc->shift->jam_selesai ?? '', 0, 5) }})</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $sc->karyawan->nama_lengkap ?? '-' }}</td>
                            <td class="py-1.5 px-3">
                                @if($sc->backup_tipe !== 'none')
                                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-bold text-[10.5px]">
                                        {{ str_replace('_', ' ', ucfirst($sc->backup_tipe)) }}{{ $sc->backupOleh ? ': ' . $sc->backupOleh->nama_lengkap : '' }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10.5px]">{{ ucfirst($sc->status) }}</span>
                            </td>
                            <td class="py-1.5 px-3 text-slate-500">{{ $sc->catatan ?? '-' }}</td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="px-2 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold text-[10.5px] cursor-pointer btnBackup"
                                            data-id="{{ $sc->id }}" data-status="{{ $sc->status }}">Backup</button>
                                    <form action="{{ route('host-live.jadwal.destroy', $sc) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-400 text-xs">Belum ada jadwal pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH JADWAL -->
<div class="modal fade" id="modalJadwalHost" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Atur Jadwal Shift Host Live</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('host-live.jadwal.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal" value="{{ $tanggal }}" data-required="Tanggal wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Platform</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tv" class="w-3.5 h-3.5"></i></div>
                                <select name="platform" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="shopee">Shopee</option>
                                <option value="tiktok">TikTok</option>
                            </select>
                            </div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Shift (1–6) <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="radio" class="w-3.5 h-3.5"></i></div>
                            <select name="host_shift_id" data-required="Shift wajib dipilih" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            @foreach($shifts as $s)
                                <option value="{{ $s->id }}">Shift {{ $s->shift_ke }} ({{ substr($s->jam_mulai, 0, 5) }}–{{ substr($s->jam_selesai, 0, 5) }})</option>
                            @endforeach
                        </select>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Host Live <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="karyawan_id" data-required="Pilih Host Live terlebih dahulu" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            <option value="">-- Pilih Host Live --</option>
                            @foreach($hosts as $h)
                                <option value="{{ $h->id }}">{{ $h->nama_lengkap }}</option>
                            @endforeach
                        </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL BACKUP JADWAL -->
<div class="modal fade" id="modalBackup" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Catat Backup / Jadwal Kosong</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="" method="POST" id="formBackup" class="space-y-3">
                    @csrf @method('PUT')
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Tipe Backup</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i></div>
                            <select name="backup_tipe" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="host_lain">Dibackup Host Live Lain</option>
                            <option value="staff_kantor">Dibackup Staff Kantor (Picu 4 Poin Host Lain)</option>
                            <option value="freelancer">Dibackup Freelancer (Picu 4 Poin Host Lain)</option>
                        </select>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Pengganti (Jika Karyawan Internal)</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <select name="backup_oleh_karyawan_id" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="">-- Kosongkan jika Freelancer --</option>
                            @foreach($allStaff as $st)
                                <option value="{{ $st->id }}">{{ $st->nama_lengkap }} ({{ $st->kategori_kerja }})</option>
                            @endforeach
                        </select>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Slot</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i></div>
                            <select name="status" id="bk_status" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            <option value="terjadwal">Terjadwal (Ada Pengganti)</option>
                            <option value="kosong">Kosong</option>
                        </select>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Catatan</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="edit-3" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="catatan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan Backup</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $('.btnBackup').on('click', function () {
        const d = $(this).data();
        $('#formBackup').attr('action', '/operasional/host-live/jadwal/' + d.id + '/backup');
        $('#bk_status').val(d.status);
        new bootstrap.Modal(document.getElementById('modalBackup')).show();
    });
    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Hapus jadwal ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: 'Ya, Hapus!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
</script>
@endpush
