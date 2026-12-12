@extends('layouts.app')
@section('titlepage', 'Master Permission Sistem')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalPermissions = $permissions->count();
    $usedPermissions = $permissions->where('roles_count', '>', 0)->count();
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="key-round" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Master Permission</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola daftar permission modul yang dapat di-assign ke setiap role</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Pengaturan</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Permissions</span>
            </nav>
            <div class="flex items-center gap-2">
                <form action="{{ route('permissions.sync') }}" method="POST" class="inline-flex m-0">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition cursor-pointer">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i><span>Sync Standar Sistem</span>
                    </button>
                </form>
                <button type="button" id="btnAddPermission"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Permission</span>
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
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Permission</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalPermissions }}</span>
                    <span class="text-[10px] text-white/55 block">Permission terdaftar</span>
                </div>
                <i data-lucide="key-round" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Digunakan Role</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $usedPermissions }}</span>
                    <span class="text-[10px] text-white/55 block">Aktif terhubung ke role</span>
                </div>
                <i data-lucide="shield-check" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Guard Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">web</span>
                    <span class="text-[10px] text-white/55 block">Laravel Spatie Permission</span>
                </div>
                <i data-lucide="lock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
        <form action="{{ route('permissions.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
            <div class="sm:col-span-10 relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode permission (contoh: payroll.manage)..."
                       class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
            </div>
            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                </button>
                @if($q)
                    <a href="{{ route('permissions.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div class="space-y-2">
        @forelse($permissions as $p)
            @php $meta = $catalogLabels[$p->name] ?? null; @endphp
            <div class="group bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <div class="lg:col-span-5 pb-2 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 border"
                             style="background-color: {{ $themeColor1 }}12; border-color: {{ $themeColor1 }}25; color: {{ $themeColor1 }};">
                            <i data-lucide="key-round" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[12.5px] font-bold font-mono-num text-slate-900 truncate mb-0">{{ $p->name }}</h3>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5 mb-0">
                                {{ $meta ? $meta['label'] : 'Permission Custom' }}
                            </p>
                        </div>
                    </div>

                    <div class="lg:col-span-5 py-2 lg:py-0 lg:px-4 flex items-center gap-2">
                        @if($meta)
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold">
                                {{ $meta['group'] }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 text-[10.5px] font-bold">
                                Custom
                            </span>
                        @endif
                        <span class="text-[11px] text-slate-500">
                            Dipakai <strong class="font-mono-num text-slate-800">{{ $p->roles_count }}</strong> role
                        </span>
                    </div>

                    <div class="lg:col-span-2 pt-2 lg:pt-0 lg:pl-4 flex items-center justify-end gap-1.5">
                        <button type="button"
                                class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditPermission"
                                data-id="{{ $p->id }}"
                                data-name="{{ $p->name }}"
                                title="Edit Permission">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </button>
                        <form action="{{ route('permissions.destroy', $p) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus Permission">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="key-round" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada permission</h4>
                <p class="text-xs text-slate-400 mt-0.5">Klik "Sync Standar Sistem" atau "Tambah Permission".</p>
            </div>
        @endforelse
    </div>
</div>

<!-- MODAL TAMBAH / EDIT PERMISSION -->
<div class="modal fade" id="modalPermission" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content rounded-2xl border-0 shadow-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="key-round" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="text-sm font-black text-slate-900 mb-0" id="modalPermissionTitle">Tambah Permission</h5>
                        <p class="text-[11px] text-slate-400 mb-0">Gunakan format modul.aksi (contoh: laporan.export)</p>
                    </div>
                </div>
                <button type="button" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-5 bg-white">
                <form id="formPermission" method="POST" action="{{ route('permissions.store') }}" class="space-y-3" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="permissionMethod" value="POST">

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Permission <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="key-round" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="name" id="p_name" data-required="Nama permission wajib diisi" placeholder="contoh: payroll.export"
                                   class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Permission</span>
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
    $('#btnAddPermission').on('click', () => {
        $('#modalPermissionTitle').text('Tambah Permission');
        $('#formPermission').attr('action', '{{ route('permissions.store') }}');
        $('#permissionMethod').val('POST');
        $('#formPermission')[0].reset();
        window.TweelyForm.clearAll('#formPermission');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPermission'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '.btnEditPermission', function () {
        const d = $(this).data();
        $('#modalPermissionTitle').text('Edit Permission');
        $('#formPermission').attr('action', '/pengaturan/permissions/' + d.id);
        $('#permissionMethod').val('PUT');
        $('#p_name').val(d.name);
        window.TweelyForm.clearAll('#formPermission');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPermission'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
