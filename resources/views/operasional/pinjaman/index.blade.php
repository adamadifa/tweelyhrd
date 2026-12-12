@extends('layouts.app')
@section('titlepage', 'Pinjaman & Kasbon')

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
                <i data-lucide="wallet" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Pinjaman / Kasbon Karyawan</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola saldo pinjaman, cicilan bulanan, dan sisa pinjaman untuk slip gaji</p>
        </div>

        <button type="button" data-bs-toggle="modal" data-bs-target="#modalPinjaman"
                class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs cursor-pointer self-start md:self-auto"
                style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Pinjaman</span>
        </button>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Pinjaman Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['aktif'] }}</span>
                    <span class="text-[10px] text-white/55 block">Sedang dicicil</span>
                </div>
                <i data-lucide="wallet" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Pinjaman</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_pinjaman'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/55 block">Akumulasi semua pinjaman</span>
                </div>
                <i data-lucide="banknote" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Sisa Belum Lunas</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">Rp {{ number_format($stats['total_sisa'], 0, ',', '.') }}</span>
                    <span class="text-[10px] text-white/55 block">Outstanding saat ini</span>
                </div>
                <i data-lucide="trending-down" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Sudah Lunas</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['lunas'] }}</span>
                    <span class="text-[10px] text-white/55 block">Sisa Rp 0</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. TABLE -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="wallet" class="w-3.5 h-3.5 text-white/80"></i> Daftar Pinjaman Karyawan</span>
                                <span class="text-[11px] font-mono-num text-white/80">Total: {{ $pinjaman->total() }} Data</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Tanggal</th>
                        <th class="py-2 px-3">Karyawan</th>
                        <th class="py-2 px-3 text-right">Jumlah Pinjaman</th>
                        <th class="py-2 px-3 text-right">Cicilan / Bln</th>
                        <th class="py-2 px-3 text-right">Sisa Pinjaman</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($pinjaman as $p)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num">{{ $p->tanggal_pinjam->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $p->karyawan->nama_lengkap ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num">Rp {{ number_format($p->jumlah_pinjaman, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num">Rp {{ number_format($p->cicilan_per_bulan, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold {{ $p->sisa_pinjaman > 0 ? 'text-rose-600' : 'text-emerald-600' }}">Rp {{ number_format($p->sisa_pinjaman, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $p->status === 'lunas' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ ucfirst($p->status) }}</span>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    @if($p->status === 'aktif')
                                        <button type="button" class="px-2 h-6 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[10.5px] cursor-pointer btnCicil"
                                                data-id="{{ $p->id }}" data-nominal="{{ min($p->cicilan_per_bulan, $p->sisa_pinjaman) }}">Cicil</button>
                                    @endif
                                    <form action="{{ route('pinjaman.destroy', $p) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-400 text-xs">Belum ada data pinjaman karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>{{ $pinjaman->links() }}</div>
</div>

<!-- MODAL TAMBAH PINJAMAN -->
<div class="modal fade" id="modalPinjaman" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Tambah Pinjaman / Kasbon</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('pinjaman.store') }}" method="POST" class="space-y-3 v2-validate" novalidate>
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
                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal_pinjam" value="{{ date('Y-m-d') }}" data-required="Tanggal wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah (Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jumlah_pinjaman" data-required="Jumlah pinjaman wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Cicilan / Bln <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="wallet" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="cicilan_per_bulan" data-required="Cicilan per bulan wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="keterangan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL BAYAR CICILAN -->
<div class="modal fade" id="modalCicil" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Catat Pembayaran Cicilan</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="" method="POST" id="formCicil" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Bayar <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal_bayar" value="{{ date('Y-m-d') }}" data-required="Tanggal bayar wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nominal (Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="nominal" id="cc_nominal" data-required="Nominal cicilan wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="keterangan" value="Cicilan bulanan" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold cursor-pointer" style="background-color: {{ $themeColor1 }};">Catat Cicilan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $('.btnCicil').on('click', function () {
        const d = $(this).data();
        $('#formCicil').attr('action', '/operasional/pinjaman/' + d.id + '/cicilan');
        window.setMoneyVal('#cc_nominal', d.nominal);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCicil'), { backdrop: 'static', keyboard: false }).show();
    });
    $('.delete-confirm-form').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        Swal.fire({ title: 'Hapus pinjaman ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#e11d48', confirmButtonText: 'Ya, Hapus!' }).then((r) => { if (r.isConfirmed) form.submit(); });
    });
</script>
@endpush
