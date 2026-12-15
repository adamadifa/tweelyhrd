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

        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalGeneratePotongGaji"
                    class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs shadow-2xs cursor-pointer transition">
                <i data-lucide="scissors" class="w-3.5 h-3.5 text-emerald-600"></i><span>Generate Potong Gaji</span>
            </button>
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalPinjaman"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs cursor-pointer"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Pinjaman</span>
            </button>
        </div>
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
                        <th colspan="8" class="px-3.5 py-2">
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
                        <th class="py-2 px-3 text-center">Tenor / Progress</th>
                        <th class="py-2 px-3 text-right">Sisa Pinjaman</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($pinjaman as $p)
                        @php
                            $cicilanPayload = $p->cicilan->map(fn ($c) => [
                                'id' => $c->id,
                                'cicilan_ke' => $c->cicilan_ke,
                                'periode_bulan' => $c->periode_bulan ?: ($c->tanggal_bayar?->format('Y-m') ?? ''),
                                'nominal' => (int) $c->nominal,
                                'status' => $c->status ?? 'lunas',
                                'tanggal_bayar' => $c->tanggal_bayar?->format('d/m/Y'),
                                'keterangan' => $c->keterangan ?? '',
                                'lunas_url' => route('pinjaman.cicilan.lunas', $c),
                                'batal_lunas_url' => route('pinjaman.cicilan.batal-lunas', $c),
                            ])->values();
                            $totalBln = $p->cicilan->count();
                            $lunasBln = $p->cicilan->where('status', 'lunas')->count();
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-1.5 px-3 font-mono-num">{{ $p->tanggal_pinjam->format('d/m/Y') }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $p->karyawan->nama_lengkap ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num">Rp {{ number_format($p->jumlah_pinjaman, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-right font-mono-num">Rp {{ number_format($p->cicilan_per_bulan, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num">
                                @if($totalBln > 0)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10.5px] font-bold">{{ $lunasBln }}/{{ $totalBln }} bln</span>
                                @else
                                    <span class="text-slate-400 text-[10.5px]">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold {{ $p->sisa_pinjaman > 0 ? 'text-rose-600' : 'text-emerald-600' }}">Rp {{ number_format($p->sisa_pinjaman, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $p->status === 'lunas' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ ucfirst($p->status) }}</span>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <a href="{{ route('pinjaman.show', $p) }}"
                                       class="px-2 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10.5px] inline-flex items-center gap-1 transition"
                                       title="Detail Rencana, Realisasi &amp; Histori">
                                        <i data-lucide="eye" class="w-3 h-3"></i><span>Detail</span>
                                    </a>
                                    <button type="button"
                                            class="px-2 h-6 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-[10.5px] cursor-pointer inline-flex items-center gap-1 btnRincianCicilan"
                                            data-id="{{ $p->id }}"
                                            data-karyawan="{{ $p->karyawan->nama_lengkap ?? '-' }}"
                                            data-jumlah="{{ (int) $p->jumlah_pinjaman }}"
                                            data-sisa="{{ (int) $p->sisa_pinjaman }}"
                                            data-update-url="{{ route('pinjaman.jadwal.update', $p) }}"
                                            data-items='@json($cicilanPayload)'>
                                        <i data-lucide="calendar-range" class="w-3 h-3"></i><span>Rincian</span>
                                    </button>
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
                        <tr><td colspan="8" class="py-10 text-center text-slate-400 text-xs">Belum ada data pinjaman karyawan.</td></tr>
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
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Pinjam <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal_pinjam" value="{{ date('Y-m-d') }}" data-required="Tanggal wajib diisi" class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Mulai Cicilan Bulan <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar-range" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="mulai_cicilan_bulan" value="{{ date('Y-m') }}" required class="flatpickr-month w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah Pinjaman (Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="jumlah_pinjaman" id="pj_jumlah" data-required="Jumlah pinjaman wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Berapa Kali Cicilan (Bulan) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                                <input type="number" name="tenor_bulan" id="pj_tenor" value="1" min="1" max="120" required class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>
                    <div id="pj_preview_cicilan" class="rounded-lg bg-slate-50 border border-slate-200/80 px-3 py-2 text-[11px] text-slate-600 font-medium">
                        Masukkan jumlah pinjaman &amp; berapa kali cicilan untuk melihat estimasi per bulan.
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
                            <input type="text" name="keterangan" value="" placeholder="Otomatis terisi rincian alokasi cicilan (opsional)" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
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
<!-- MODAL GENERATE POTONG GAJI -->
<div class="modal fade" id="modalGeneratePotongGaji" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center">
                        <i data-lucide="scissors" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Generate Pembayaran Potong Gaji</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Lunasi otomatis sisa cicilan karyawan pada bulan gaji terpilih</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('pinjaman.generate-potong-gaji') }}" method="POST" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5 text-[11px] text-slate-600">
                        Sistem akan mengambil seluruh <strong>sisa tagihan cicilan</strong> (Terjadwal / Sebagian) pada bulan gaji di bawah, mencatat pembayaran berstatus <strong>Potong Gaji</strong>, dan menandai cicilan bulan tersebut <strong>Lunas</strong>.
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Periode Bulan Gaji <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar-range" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="periode_bulan" value="{{ date('Y-m') }}" required class="flatpickr-month w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Bayar / Gajian <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="tanggal_bayar" value="{{ date('Y-m-d') }}" required class="flatpickr-date w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                            </div>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="scissors" class="w-3.5 h-3.5"></i><span>Generate Potong Gaji</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL RINCIAN & PENYESUAIAN CICILAN PER BULAN -->
<div class="modal fade" id="modalRincianCicilan" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 860px;">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-2xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="calendar-range" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Rincian &amp; Penyesuaian Cicilan Per Bulan</h5>
                        <p class="text-[11px] text-slate-500 mb-0" id="rcSubtitle">-</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white space-y-3.5">
                <div class="rounded-xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-100 text-xs">
                        <div class="px-4 py-3 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Pinjaman</div>
                                <div class="text-base font-black font-mono-num text-slate-900 mt-0.5" id="rcTotalPinjaman">Rp 0</div>
                            </div>
                            <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                <i class="ti ti-wallet text-base"></i>
                            </span>
                        </div>
                        <div class="px-4 py-3 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Sudah Lunas</div>
                                <div class="text-base font-black font-mono-num text-emerald-700 mt-0.5" id="rcTotalLunas">Rp 0</div>
                            </div>
                            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <i class="ti ti-circle-check text-base"></i>
                            </span>
                        </div>
                        <div class="px-4 py-3 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-rose-600">Sisa Pinjaman</div>
                                <div class="text-base font-black font-mono-num text-rose-700 mt-0.5" id="rcSisa">Rp 0</div>
                            </div>
                            <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                                <i class="ti ti-receipt text-base"></i>
                            </span>
                        </div>
                    </div>
                    <div class="px-4 py-2 bg-slate-50/70 border-t border-slate-100 flex items-center gap-3">
                        <div class="flex-1 h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                            <div id="rcProgressBar" class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: 0%;"></div>
                        </div>
                        <span id="rcProgressPct" class="text-[10.5px] font-mono-num font-bold text-slate-500 shrink-0">0% Lunas</span>
                    </div>
                </div>

                <form id="formJadwalCicilan" action="" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="rounded-xl border border-slate-200 overflow-hidden">
                        <div class="max-h-72 overflow-y-auto overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead class="sticky top-0 z-20 bg-slate-50 border-b border-slate-200 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-600">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">Ke</th>
                                        <th class="py-2.5 px-3 w-44">Bulan</th>
                                        <th class="py-2.5 px-3 w-40">Nominal</th>
                                        <th class="py-2.5 px-3">Keterangan</th>
                                        <th class="py-2.5 px-3 w-24 text-center">Status</th>
                                        <th class="py-2.5 px-3 w-28 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="rcTableBody" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <button type="button" id="btnAddCicilanRow" class="h-[32px] px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold inline-flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Bulan</span>
                        </button>
                        <div id="rcBalanceInfo" class="font-mono-num font-bold text-slate-700"></div>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" id="btnSaveJadwalCicilan" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Penyesuaian</span>
                        </button>
                    </div>
                </form>

                <form id="formTandaiLunasHidden" action="" method="POST" class="hidden">@csrf</form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    const fmtRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const parseDigits = (v) => parseInt(String(v || '').replace(/[^0-9]/g, ''), 10) || 0;

    function updatePjPreview() {
        const jml = parseDigits($('#pj_jumlah').val());
        const tenor = Math.max(1, parseInt($('#pj_tenor').val(), 10) || 1);
        const box = $('#pj_preview_cicilan');
        if (jml <= 0) {
            box.text('Masukkan jumlah pinjaman & berapa kali cicilan untuk melihat estimasi per bulan.');
            return;
        }
        const perBln = Math.floor(jml / tenor);
        const sisa = jml - (perBln * (tenor - 1));
        if (perBln === sisa || tenor === 1) {
            box.html(`Rencana: <strong class="text-slate-900 font-mono-num">${fmtRp(perBln)}</strong> / bulan &times; <strong class="font-mono-num">${tenor}</strong> bulan`);
        } else {
            box.html(`Rencana: <strong class="text-slate-900 font-mono-num">${fmtRp(perBln)}</strong> &times; ${tenor - 1} bln, bulan terakhir <strong class="text-slate-900 font-mono-num">${fmtRp(sisa)}</strong>`);
        }
    }
    $(document).on('input keyup change', '#pj_jumlah, #pj_tenor', updatePjPreview);

    let rcTargetTotal = 0;
    let rcLunasTotal = 0;
    let rcRowIdx = 0;

    function refreshRcBalance() {
        let schedSum = 0;
        $('#rcTableBody .rc-nom-input').each(function () {
            schedSum += parseDigits($(this).val());
        });
        const total = rcLunasTotal + schedSum;
        const diff = rcTargetTotal - total;
        const info = $('#rcBalanceInfo');
        const btn = $('#btnSaveJadwalCicilan');
        if (diff === 0) {
            info.removeClass('text-rose-600').addClass('text-emerald-600')
                .text(`Total Jadwal: ${fmtRp(total)} (Sesuai Pinjaman)`);
            btn.prop('disabled', false).removeClass('opacity-50');
        } else {
            info.removeClass('text-emerald-600').addClass('text-rose-600')
                .text(`Total Jadwal: ${fmtRp(total)} · Selisih: ${diff > 0 ? '+' : ''}${fmtRp(diff)}`);
            btn.prop('disabled', true).addClass('opacity-50');
        }
    }

    function initRcMonthPickers(scope) {
        if (typeof flatpickr === 'undefined' || typeof monthSelectPlugin === 'undefined') return;
        const localeOpt = typeof fpLocale !== 'undefined' ? fpLocale : undefined;
        $(scope || '#rcTableBody').find('input.rc-month-picker').each(function () {
            if (!this._flatpickr) {
                flatpickr(this, {
                    locale: localeOpt,
                    plugins: [new monthSelectPlugin({ shorthand: true, dateFormat: 'Y-m', altFormat: 'F Y' })],
                });
            }
        });
    }

    function buildTerjadwalRowHtml(idx, keLabel, bulan, nominal, ket, lunasUrl) {
        const lunasBtn = lunasUrl
            ? `<button type="button" class="btnTandaiLunas inline-flex items-center gap-1 px-2.5 h-7 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10.5px] font-bold cursor-pointer shadow-2xs transition" data-url="${lunasUrl}" title="Tandai Lunas"><i class="ti ti-check text-xs"></i><span>Lunas</span></button>`
            : '';
        return `
            <tr class="rc-sched-row hover:bg-slate-50/60 transition">
                <td class="py-2 px-3 text-center font-mono-num font-bold text-slate-500">${keLabel}</td>
                <td class="py-2 px-3">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i class="ti ti-calendar text-sm"></i></div>
                        <input type="text" name="items[${idx}][periode_bulan]" value="${bulan || ''}" required placeholder="YYYY-MM"
                               class="rc-month-picker w-full h-[34px] pl-8 pr-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white cursor-pointer focus:outline-hidden focus:border-[var(--theme-color-1)]">
                    </div>
                </td>
                <td class="py-2 px-3">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-[11px] font-bold text-slate-400">Rp</span>
                        <input type="text" name="items[${idx}][nominal]" value="${Number(nominal || 0).toLocaleString('id-ID')}" required
                               class="rc-nom-input w-full h-[34px] pl-8 pr-2.5 text-xs font-mono-num font-bold text-right rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:border-[var(--theme-color-1)]">
                    </div>
                </td>
                <td class="py-2 px-3">
                    <input type="text" name="items[${idx}][keterangan]" value="${$('<div>').text(ket || '').html()}" placeholder="Catatan cicilan"
                           class="w-full h-[34px] px-2.5 text-xs rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:border-[var(--theme-color-1)]">
                </td>
                <td class="py-2 px-3 text-center">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">Terjadwal</span>
                </td>
                <td class="py-2 px-3 text-center">
                    <div class="inline-flex items-center gap-1">
                        ${lunasBtn}
                        <button type="button" class="btnRemoveRcRow w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/70 inline-flex items-center justify-center cursor-pointer transition" title="Hapus Bulan"><i class="ti ti-trash text-xs"></i></button>
                    </div>
                </td>
            </tr>
        `;
    }

    function appendTerjadwalRow(bulan, nominal, ket) {
        const idx = rcRowIdx++;
        const $tr = $(buildTerjadwalRowHtml(idx, '-', bulan, nominal, ket, null));
        $('#rcTableBody').append($tr);
        initRcMonthPickers($tr);
        refreshRcBalance();
    }

    $(document).on('input', '.rc-nom-input', function () {
        const digits = parseDigits($(this).val());
        $(this).val(digits > 0 ? digits.toLocaleString('id-ID') : '');
        refreshRcBalance();
    });

    $(document).on('click', '.btnRemoveRcRow', function () {
        $(this).closest('tr').remove();
        refreshRcBalance();
    });

    $('#btnAddCicilanRow').on('click', function () {
        const lastMonth = $('#rcTableBody input.rc-month-picker').last().val() || '{{ date("Y-m") }}';
        const parts = lastMonth.split('-').map(Number);
        const dt = new Date(parts[0], (parts[1] || 1), 1);
        const nextMonth = dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0');
        appendTerjadwalRow(nextMonth, 0, '');
    });

    $(document).on('click', '.btnTandaiLunas, .btnBatalLunas', function () {
        const url = $(this).data('url');
        $('#formTandaiLunasHidden').attr('action', url).submit();
    });

    $(document).on('click', '.btnRincianCicilan', function () {
        const d = $(this).data();
        const items = typeof d.items === 'string' ? JSON.parse(d.items) : (d.items || []);
        rcTargetTotal = Number(d.jumlah || 0);
        rcLunasTotal = 0;
        rcRowIdx = 0;
        const maxLunasKe = items.reduce((mx, x) => x.status === 'lunas' ? Math.max(mx, Number(x.cicilan_ke || 0)) : mx, 0);

        $('#rcSubtitle').text(d.karyawan || '-');
        $('#rcTotalPinjaman').text(fmtRp(rcTargetTotal));
        $('#rcSisa').text(fmtRp(d.sisa || 0));
        $('#formJadwalCicilan').attr('action', d.updateUrl);

        const tbody = $('#rcTableBody').empty();
        items.forEach((it, i) => {
            if (it.status === 'lunas') {
                rcLunasTotal += Number(it.nominal || 0);
                const canCancel = Number(it.cicilan_ke || 0) === maxLunasKe && it.batal_lunas_url;
                const aksiLunas = canCancel
                    ? `<button type="button" class="btnBatalLunas inline-flex items-center gap-1 px-2.5 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200/70 text-[10.5px] font-bold cursor-pointer transition" data-url="${it.batal_lunas_url}" title="Batalkan Status Lunas"><i class="ti ti-rotate-2 text-xs"></i><span>Batal</span></button>`
                    : '<span class="text-[10px] text-slate-400">Terkunci</span>';
                tbody.append(`
                    <tr class="bg-emerald-50/30">
                        <td class="py-2 px-3 text-center font-mono-num font-bold text-slate-600">${it.cicilan_ke || (i + 1)}</td>
                        <td class="py-2 px-3 font-mono-num font-bold text-slate-800">${it.periode_bulan || '-'}</td>
                        <td class="py-2 px-3 font-mono-num font-bold text-emerald-700 text-right">${fmtRp(it.nominal)}</td>
                        <td class="py-2 px-3 text-slate-600">${$('<div>').text(it.keterangan || '-').html()}${it.tanggal_bayar ? ' <span class="text-[10px] text-slate-400">(' + it.tanggal_bayar + ')</span>' : ''}</td>
                        <td class="py-2 px-3 text-center"><span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Lunas</span></td>
                        <td class="py-2 px-3 text-center">${aksiLunas}</td>
                    </tr>
                `);
            } else {
                const idx = rcRowIdx++;
                tbody.append(buildTerjadwalRowHtml(idx, it.cicilan_ke || (i + 1), it.periode_bulan, it.nominal, it.keterangan, it.lunas_url));
            }
        });

        $('#rcTotalLunas').text(fmtRp(rcLunasTotal));
        const pct = rcTargetTotal > 0 ? Math.min(100, Math.round((rcLunasTotal / rcTargetTotal) * 100)) : 0;
        $('#rcProgressBar').css('width', pct + '%');
        $('#rcProgressPct').text(pct + '% Lunas');
        initRcMonthPickers('#rcTableBody');
        refreshRcBalance();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRincianCicilan'), { backdrop: 'static', keyboard: false }).show();
    });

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
