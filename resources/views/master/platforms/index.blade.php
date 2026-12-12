@extends('layouts.app')
@section('titlepage', 'Data Platform Live')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalPlatforms = $platforms->count();
    $aktifPlatforms = $platforms->where('is_aktif', true)->count();
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="tv" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Data Platform Live</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola daftar platform streaming untuk jadwal, presensi sesi, dan laporan Host Live</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Master Data</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Platform Live</span>
            </nav>
            <button type="button" id="btnAddPlatform"
                    class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                    style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Platform</span>
            </button>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Platform</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalPlatforms }}</span>
                    <span class="text-[10px] text-white/55 block">Terdaftar di master data</span>
                </div>
                <i data-lucide="tv" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Platform Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $aktifPlatforms }}</span>
                    <span class="text-[10px] text-white/55 block">Tersedia di presensi &amp; jadwal host</span>
                </div>
                <i data-lucide="check-circle-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
        <form action="{{ route('platforms.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
            <div class="sm:col-span-10 relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari Kode atau Nama Platform..."
                       class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
            </div>
            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                </button>
                @if($q)
                    <a href="{{ route('platforms.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div class="space-y-2">
        @forelse($platforms as $p)
            <div class="group bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150 {{ !$p->is_aktif ? 'opacity-65' : '' }}">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <div class="lg:col-span-5 pb-2 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border"
                             style="background-color: {{ $themeColor1 }}12; border-color: {{ $themeColor1 }}25; color: {{ $themeColor1 }};">
                            <i data-lucide="{{ $p->ikon ?: 'tv' }}" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $p->nama }}</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5 mb-0">
                                Kode: <span class="font-mono-num font-bold text-slate-700">{{ $p->kode }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="lg:col-span-4 py-2 lg:py-0 lg:px-4 flex items-center gap-3 text-xs">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono-num font-bold text-[11px]">
                            Urutan #{{ $p->urutan }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-bold border {{ $p->is_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-slate-100 text-slate-500 border-slate-200/70' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $p->is_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $p->is_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="lg:col-span-3 pt-2 lg:pt-0 lg:pl-4 flex items-center justify-end gap-1.5">
                        <button type="button"
                                class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditPlatform"
                                data-id="{{ $p->id }}"
                                data-kode="{{ $p->kode }}"
                                data-nama="{{ $p->nama }}"
                                data-warna="{{ $p->warna }}"
                                data-ikon="{{ $p->ikon }}"
                                data-urutan="{{ $p->urutan }}"
                                data-aktif="{{ $p->is_aktif ? 1 : 0 }}"
                                title="Edit Platform">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </button>
                        <form action="{{ route('platforms.destroy', $p) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus Platform">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="tv" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada data platform</h4>
                <p class="text-xs text-slate-400 mt-0.5">Klik "Tambah Platform" untuk menambahkan platform live.</p>
            </div>
        @endforelse
    </div>
</div>

<!-- MODAL TAMBAH / EDIT PLATFORM -->
<div class="modal fade" id="modalPlatform" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content rounded-2xl border-0 shadow-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="tv" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="text-sm font-black text-slate-900 mb-0" id="modalPlatformTitle">Tambah Platform</h5>
                        <p class="text-[11px] text-slate-400 mb-0">Atur kode, nama, ikon, dan status platform live</p>
                    </div>
                </div>
                <button type="button" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-5 bg-white">
                <form id="formPlatform" method="POST" action="{{ route('platforms.store') }}" class="space-y-3" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="platformMethod" value="POST">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode Platform <span class="text-rose-500">*</span></label>
                            <input type="text" name="kode" id="pf_kode" data-required="Kode wajib diisi" placeholder="contoh: lazada"
                                   class="w-full h-[36px] px-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Urutan Tampil</label>
                            <input type="number" name="urutan" id="pf_urutan" value="1" min="1"
                                   class="w-full h-[36px] px-3 text-xs font-mono-num font-bold text-right rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Platform <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama" id="pf_nama" data-required="Nama platform wajib diisi" placeholder="contoh: Lazada Live"
                               class="w-full h-[36px] px-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Ikon (Lucide)</label>
                            <input type="text" name="ikon" id="pf_ikon" value="tv" placeholder="tv / shopping-bag / music-2"
                                   class="w-full h-[36px] px-3 text-xs font-mono-num rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                        <div class="field-group flex items-end pb-1">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="is_aktif" id="pf_aktif" value="1" checked class="rounded border-slate-300 text-[var(--theme-color-1)] focus:ring-[var(--theme-color-1)]">
                                <span>Platform Aktif</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Platform</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $('#btnAddPlatform').on('click', () => {
        $('#modalPlatformTitle').text('Tambah Platform');
        $('#formPlatform').attr('action', '{{ route('platforms.store') }}');
        $('#platformMethod').val('POST');
        $('#formPlatform')[0].reset();
        $('#pf_ikon').val('tv');
        $('#pf_urutan').val({{ $platforms->count() + 1 }});
        $('#pf_aktif').prop('checked', true);
        window.TweelyForm.clearAll('#formPlatform');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPlatform'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '.btnEditPlatform', function () {
        const d = $(this).data();
        $('#modalPlatformTitle').text('Edit Platform');
        $('#formPlatform').attr('action', '/master/platforms/' + d.id);
        $('#platformMethod').val('PUT');
        $('#pf_kode').val(d.kode);
        $('#pf_nama').val(d.nama);
        $('#pf_ikon').val(d.ikon || 'tv');
        $('#pf_urutan').val(d.urutan || 1);
        $('#pf_aktif').prop('checked', Number(d.aktif) === 1);
        window.TweelyForm.clearAll('#formPlatform');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPlatform'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
