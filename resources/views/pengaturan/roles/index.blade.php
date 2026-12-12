@extends('layouts.app')
@section('titlepage', 'Data Role & Hak Akses')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalRoles = $roles->count();
    $totalUsersWithRole = $roles->sum('users_count');
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="shield-check" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Data Role &amp; Hak Akses</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola daftar role pengguna dan atur permission akses modul sistem</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Pengaturan</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Role</span>
            </nav>
            @can('roles.manage')
                <button type="button" id="btnAddRole"
                        class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Role</span>
                </button>
            @endcan
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Role</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalRoles }}</span>
                    <span class="text-[10px] text-white/55 block">Role aktif di sistem</span>
                </div>
                <i data-lucide="shield" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Permission</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalPermissions }}</span>
                    <span class="text-[10px] text-white/55 block">Hak akses modul tersedia</span>
                </div>
                <i data-lucide="key-round" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Penugasan Role</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalUsersWithRole }}</span>
                    <span class="text-[10px] text-white/55 block">Akun terikat role</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs">
        <form action="{{ route('roles.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
            <div class="sm:col-span-10 relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari Nama Role..."
                       class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
            </div>
            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i><span>Cari</span>
                </button>
                @if($q)
                    <a href="{{ route('roles.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW -->
    <div class="space-y-2">
        @forelse($roles as $role)
            @php $isSuper = $role->name === 'Super Admin'; @endphp
            <div class="group bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Nama Role -->
                    <div class="lg:col-span-4 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border"
                             style="background-color: {{ $isSuper ? '#fef3c7' : $themeColor1 . '12' }}; border-color: {{ $isSuper ? '#fde68a' : $themeColor1 . '25' }}; color: {{ $isSuper ? '#b45309' : $themeColor1 }};">
                            <i data-lucide="{{ $isSuper ? 'crown' : 'shield' }}" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $role->name }}</h3>
                                @if($isSuper)
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-800 border border-amber-200">Full Access</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 mb-0">
                                Guard: <span class="font-mono-num font-semibold text-slate-700">{{ $role->guard_name }}</span>
                            </p>
                        </div>
                    </div>

                    <!-- Statistik Users & Permissions -->
                    <div class="lg:col-span-5 py-2 lg:py-0 lg:px-4 flex flex-wrap items-center gap-3">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/70 text-[11px] font-semibold text-slate-700">
                            <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400"></i>
                            <span class="font-mono-num font-bold">{{ $role->users_count }}</span> User
                        </div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/70 text-[11px] font-semibold text-slate-700">
                            <i data-lucide="key-round" class="w-3.5 h-3.5 text-slate-400"></i>
                            @if($isSuper)
                                <span class="font-bold text-amber-700">Semua Permission (Bypass)</span>
                            @else
                                <span class="font-mono-num font-bold">{{ $role->permissions_count }}</span> / {{ $totalPermissions }} Permission
                            @endif
                        </div>
                    </div>

                    <!-- Aksi -->
                    <div class="lg:col-span-3 pt-2 lg:pt-0 lg:pl-4 flex items-center justify-end gap-1.5">
                        <a href="{{ route('roles.permissions', $role) }}"
                           class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-lg text-[11px] font-bold border transition cursor-pointer"
                           style="background-color: {{ $themeColor1 }}12; border-color: {{ $themeColor1 }}30; color: {{ $themeColor1 }};"
                           title="Atur Permission Role">
                            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                            <span>Set Permission</span>
                        </a>

                        @can('roles.manage')
                            @if(!$isSuper)
                                <button type="button"
                                        class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditRole"
                                        data-id="{{ $role->id }}"
                                        data-name="{{ $role->name }}"
                                        title="Edit Nama Role">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </button>
                                <form action="{{ route('roles.destroy', $role) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus Role">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="py-12 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="shield" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">Belum ada data role</h4>
                <p class="text-xs text-slate-400 mt-0.5">Klik "Tambah Role" untuk membuat role baru.</p>
            </div>
        @endforelse
    </div>
</div>

<!-- MODAL TAMBAH / EDIT ROLE -->
<div class="modal fade" id="modalRole" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content rounded-2xl border-0 shadow-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="shield" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="text-sm font-black text-slate-900 mb-0" id="modalRoleTitle">Tambah Role</h5>
                        <p class="text-[11px] text-slate-400 mb-0">Buat atau ubah nama role pengguna</p>
                    </div>
                </div>
                <button type="button" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-5 bg-white">
                <form id="formRole" method="POST" action="{{ route('roles.store') }}" class="space-y-3" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="roleMethod" value="POST">

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Role <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="shield" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="name" id="r_name" data-required="Nama role wajib diisi" placeholder="Contoh: Finance, Supervisor"
                                   class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Role</span>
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
    $('#btnAddRole').on('click', () => {
        $('#modalRoleTitle').text('Tambah Role');
        $('#formRole').attr('action', '{{ route('roles.store') }}');
        $('#roleMethod').val('POST');
        $('#formRole')[0].reset();
        window.TweelyForm.clearAll('#formRole');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRole'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '.btnEditRole', function () {
        const d = $(this).data();
        $('#modalRoleTitle').text('Edit Role');
        $('#formRole').attr('action', '/pengaturan/roles/' + d.id);
        $('#roleMethod').val('PUT');
        $('#r_name').val(d.name);
        window.TweelyForm.clearAll('#formRole');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRole'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
