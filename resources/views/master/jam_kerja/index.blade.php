@extends('layouts.app')
@section('titlepage', 'Master Jam Kerja (Shift)')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalShift = $jamKerjaList->count();
    $aktifShift = $jamKerjaList->where('is_aktif', true)->count();
    $lintasHariCount = $jamKerjaList->where('lintas_hari', true)->count();
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="clock" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Master Jam Kerja (Shift)</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola preset shift kerja beserta jam istirahat &amp; dukungan shift lintas hari untuk penjadwalan karyawan</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Master Data</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Jam Kerja (Shift)</span>
            </nav>
            <div class="flex items-center gap-2">
                <a href="{{ route('jadwal-kerja.index') }}"
                   class="inline-flex items-center gap-1.5 h-[34px] px-3.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs transition">
                    <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i><span>Atur Jadwal Karyawan</span>
                </a>
                <button type="button" id="btnAddJamKerja"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Shift</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Shift</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalShift }}</span>
                    <span class="text-[10px] text-white/55 block">Preset jam kerja terdaftar</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Shift Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $aktifShift }}</span>
                    <span class="text-[10px] text-white/55 block">Tersedia untuk penjadwalan</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Lintas Hari</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $lintasHariCount }}</span>
                    <span class="text-[10px] text-white/55 block">Shift malam (pulang H+1)</span>
                </div>
                <i data-lucide="moon-star" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. DATA TABLE -->
    <div class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="8" class="px-3.5 py-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold flex items-center gap-2"><i data-lucide="clock" class="w-3.5 h-3.5 text-white/80"></i> Daftar Master Jam Kerja (Shift)</span>
                                <span class="text-[11px] font-mono-num text-white/80">Total: {{ $totalShift }} Shift</span>
                            </div>
                        </th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3 text-center w-12">No</th>
                        <th class="py-2 px-3">Kode</th>
                        <th class="py-2 px-3">Nama Shift</th>
                        <th class="py-2 px-3">Jam Masuk – Pulang</th>
                        <th class="py-2 px-3">Jam Istirahat</th>
                        <th class="py-2 px-3">Mode</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                    @forelse($jamKerjaList as $jk)
                    <tr class="hover:bg-slate-50/80 transition-colors {{ !$jk->is_aktif ? 'opacity-60' : '' }}">
                        <td class="py-2 px-3 text-center font-mono-num text-slate-500">{{ $loop->iteration }}</td>
                        <td class="py-2 px-3 font-mono-num font-bold text-slate-800">{{ $jk->kode }}</td>
                        <td class="py-2 px-3">
                            <div class="font-semibold text-slate-900">{{ $jk->nama }}</div>
                            @if($jk->keterangan)
                                <div class="text-[11px] text-slate-500 whitespace-normal max-w-md">{{ $jk->keterangan }}</div>
                            @endif
                        </td>
                        <td class="py-2 px-3 font-mono-num font-semibold text-slate-800">
                            {{ substr($jk->jam_masuk, 0, 5) }} – {{ substr($jk->jam_pulang, 0, 5) }} WIB
                        </td>
                        <td class="py-2 px-3 font-mono-num text-slate-600">
                            @if($jk->jam_istirahat_keluar && $jk->jam_istirahat_masuk)
                                {{ substr($jk->jam_istirahat_keluar, 0, 5) }} – {{ substr($jk->jam_istirahat_masuk, 0, 5) }} WIB
                            @else
                                <span class="text-slate-400 italic">Tidak diatur</span>
                            @endif
                        </td>
                        <td class="py-2 px-3">
                            @if($jk->lintas_hari)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    <i data-lucide="moon" class="w-3 h-3"></i> Lintas Hari (H+1)
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                    <i data-lucide="sun" class="w-3 h-3"></i> Hari Sama
                                </span>
                            @endif
                        </td>
                        <td class="py-2 px-3 text-center">
                            <form action="{{ route('jam-kerja.toggle', $jk) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" title="Klik untuk ubah status"
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold cursor-pointer transition {{ $jk->is_aktif ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $jk->is_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $jk->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="py-2 px-3 text-center">
                            @if(($jk->presensi_count ?? 0) > 0)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-[10px] font-bold text-amber-700"
                                      title="Sudah dipakai di {{ $jk->presensi_count }} data presensi; tidak dapat diubah atau dihapus">
                                    <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                                </span>
                            @else
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            class="btn-edit-jk inline-flex items-center justify-center w-7 h-7 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                                            title="Edit Shift"
                                            data-id="{{ $jk->id }}"
                                            data-kode="{{ $jk->kode }}"
                                            data-nama="{{ $jk->nama }}"
                                            data-jam_masuk="{{ substr($jk->jam_masuk, 0, 5) }}"
                                            data-jam_pulang="{{ substr($jk->jam_pulang, 0, 5) }}"
                                            data-jam_istirahat_keluar="{{ $jk->jam_istirahat_keluar ? substr($jk->jam_istirahat_keluar, 0, 5) : '' }}"
                                            data-jam_istirahat_masuk="{{ $jk->jam_istirahat_masuk ? substr($jk->jam_istirahat_masuk, 0, 5) : '' }}"
                                            data-lintas_hari="{{ $jk->lintas_hari ? '1' : '0' }}"
                                            data-keterangan="{{ $jk->keterangan ?? '' }}">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <form action="{{ route('jam-kerja.destroy', $jk) }}" method="POST" class="inline form-delete-jk">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center justify-center w-7 h-7 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus Shift">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center text-slate-400">
                            <i data-lucide="clock" class="w-8 h-8 mx-auto mb-2 opacity-40"></i>
                            <div class="font-semibold text-slate-600">Belum ada data Master Jam Kerja</div>
                            <div class="text-[11px] mt-0.5">Klik tombol "Tambah Shift" untuk menambahkan preset jam kerja.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH / EDIT JAM KERJA -->
<div id="modalJamKerja" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </span>
                <h3 id="modalJamKerjaTitle" class="text-sm font-black text-slate-900">Tambah Shift Jam Kerja</h3>
            </div>
            <button type="button" id="btnCloseModalJk" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="formJamKerja" action="{{ route('jam-kerja.store') }}" method="POST" class="v2-validate p-5 space-y-3.5">
            @csrf
            <input type="hidden" name="_method" id="jkMethod" value="POST">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode Shift <span class="text-rose-500">*</span></label>
                    <input type="text" name="kode" id="jkKode" required maxlength="30" placeholder="JK-PAGI"
                           class="w-full h-[36px] px-3 text-xs font-mono font-bold uppercase rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Shift <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama" id="jkNama" required maxlength="100" placeholder="Shift Pagi Reguler"
                           class="w-full h-[36px] px-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Masuk (HH:MM) <span class="text-rose-500">*</span></label>
                    <input type="text" name="jam_masuk" id="jkMasuk" required placeholder="08:00"
                           class="mask-time w-full h-[36px] px-3 text-xs font-mono font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Pulang (HH:MM) <span class="text-rose-500">*</span></label>
                    <input type="text" name="jam_pulang" id="jkPulang" required placeholder="17:00"
                           class="mask-time w-full h-[36px] px-3 text-xs font-mono font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Istirahat Keluar <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="text" name="jam_istirahat_keluar" id="jkIstKeluar" placeholder="12:00"
                           class="mask-time w-full h-[36px] px-3 text-xs font-mono rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Istirahat Masuk <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="text" name="jam_istirahat_masuk" id="jkIstMasuk" placeholder="13:00"
                           class="mask-time w-full h-[36px] px-3 text-xs font-mono rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
            </div>

            <div class="flex items-center gap-2.5 p-2.5 rounded-lg bg-slate-50 border border-slate-200/80">
                <input type="checkbox" name="lintas_hari" id="jkLintasHari" value="1"
                       class="w-4 h-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                <label for="jkLintasHari" class="text-xs text-slate-700 cursor-pointer select-none">
                    <span class="font-bold block">Shift Lintas Hari (Overnight)</span>
                    <span class="text-[11px] text-slate-500">Aktifkan jika jam pulang melewati tengah malam (contoh 22:00 – 06:00).</span>
                </label>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                <input type="text" name="keterangan" id="jkKeterangan" maxlength="255" placeholder="Catatan opsional mengenai shift ini"
                       class="w-full h-[36px] px-3 text-xs rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" id="btnCancelModalJk" class="h-[34px] px-4 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold shadow-xs hover:opacity-90 cursor-pointer inline-flex items-center gap-1.5"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Shift</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modalJamKerja');
    const form = document.getElementById('formJamKerja');
    const title = document.getElementById('modalJamKerjaTitle');
    const methodInput = document.getElementById('jkMethod');

    const storeUrl = @json(route('jam-kerja.store'));
    const updateUrlTpl = @json(route('jam-kerja.update', ['jamKerja' => '__ID__']));

    const openModal = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };
    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    document.getElementById('btnAddJamKerja')?.addEventListener('click', () => {
        title.textContent = 'Tambah Shift Jam Kerja';
        form.action = storeUrl;
        methodInput.value = 'POST';
        document.getElementById('jkKode').value = '';
        document.getElementById('jkNama').value = '';
        document.getElementById('jkMasuk').value = '08:00';
        document.getElementById('jkPulang').value = '17:00';
        document.getElementById('jkIstKeluar').value = '';
        document.getElementById('jkIstMasuk').value = '';
        document.getElementById('jkLintasHari').checked = false;
        document.getElementById('jkKeterangan').value = '';
        openModal();
    });

    document.querySelectorAll('.btn-edit-jk').forEach(btn => {
        btn.addEventListener('click', () => {
            title.textContent = 'Edit Shift Jam Kerja';
            form.action = updateUrlTpl.replace('__ID__', btn.dataset.id);
            methodInput.value = 'PUT';
            document.getElementById('jkKode').value = btn.dataset.kode || '';
            document.getElementById('jkNama').value = btn.dataset.nama || '';
            document.getElementById('jkMasuk').value = btn.dataset.jam_masuk || '';
            document.getElementById('jkPulang').value = btn.dataset.jam_pulang || '';
            document.getElementById('jkIstKeluar').value = btn.dataset.jam_istirahat_keluar || '';
            document.getElementById('jkIstMasuk').value = btn.dataset.jam_istirahat_masuk || '';
            document.getElementById('jkLintasHari').checked = btn.dataset.lintas_hari === '1';
            document.getElementById('jkKeterangan').value = btn.dataset.keterangan || '';
            openModal();
        });
    });

    document.getElementById('btnCloseModalJk')?.addEventListener('click', closeModal);
    document.getElementById('btnCancelModalJk')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

    document.querySelectorAll('.form-delete-jk').forEach(delForm => {
        delForm.addEventListener('submit', (e) => {
            e.preventDefault();
            Swal.fire({
                title: 'Hapus Shift Jam Kerja?',
                text: 'Shift yang dihapus tidak bisa dipakai lagi untuk jadwal baru.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '{{ $themeColor1 }}',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
            }).then((res) => {
                if (res.isConfirmed) delForm.submit();
            });
        });
    });
});
</script>
@endpush
