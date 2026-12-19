@extends('layouts.app')
@section('titlepage', 'Manajemen Users')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $totalUsers = $users->count();
    $adminRoles = ['Super Admin', 'Owner', 'CEO', 'HRD', 'Leader'];
    $adminUsers = $users->filter(fn ($u) => $u->hasAnyRole($adminRoles))->values();
    $karyawanUsers = $users->reject(fn ($u) => $u->hasAnyRole($adminRoles))->values();
    $adminCount = $adminUsers->count();
    $karyawanCount = $karyawanUsers->count();
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ activeTab: @js(request('tab', 'admin')) }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="user-cog" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Manajemen Users</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola akun login admin dan karyawan beserta penetapan role akses sistem</p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Pengaturan</span>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Users</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('users.export', ['q' => $q, 'role' => $roleFilter]) }}"
                   class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs shadow-2xs transition">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Export Excel</span>
                </a>
                @can('users.manage')
                    <button type="button" id="btnAddUser"
                            class="inline-flex items-center gap-1.5 h-[34px] px-4 text-white font-bold rounded-lg text-xs shadow-xs transition active:scale-95 cursor-pointer hover:opacity-90"
                            style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah User</span>
                    </button>
                @endcan
            </div>
        </div>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Total Users</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $totalUsers }}</span>
                    <span class="text-[10px] text-white/55 block">Akun terdaftar di sistem</span>
                </div>
                <i data-lucide="users" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Akses Manajemen / Admin</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $adminCount }}</span>
                    <span class="text-[10px] text-white/55 block">Super Admin, Owner, CEO, HRD, Leader</span>
                </div>
                <i data-lucide="shield-check" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Akun Karyawan</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $karyawanCount }}</span>
                    <span class="text-[10px] text-white/55 block">Staff, Content Creator &amp; Host Live</span>
                </div>
                <i data-lucide="id-card" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. TAB SWITCHER & FILTER TOOLBAR -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80">
                <button type="button" @click="activeTab = 'admin'"
                        :class="activeTab === 'admin' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        :style="activeTab === 'admin' ? 'background-color: {{ $themeColor1 }};' : ''"
                        class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    <span>Admin &amp; Manajemen</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono-num font-bold"
                          :class="activeTab === 'admin' ? 'bg-white/20 text-white' : 'bg-white text-slate-600 border border-slate-200/80'">
                        {{ $adminCount }}
                    </span>
                </button>
                <button type="button" @click="activeTab = 'karyawan'"
                        :class="activeTab === 'karyawan' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        :style="activeTab === 'karyawan' ? 'background-color: {{ $themeColor1 }};' : ''"
                        class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer">
                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                    <span>Karyawan</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono-num font-bold"
                          :class="activeTab === 'karyawan' ? 'bg-white/20 text-white' : 'bg-white text-slate-600 border border-slate-200/80'">
                        {{ $karyawanCount }}
                    </span>
                </button>
            </div>
        </div>

        <form action="{{ route('users.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
            <input type="hidden" name="tab" :value="activeTab">
            <div class="sm:col-span-6 relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="search" class="w-3.5 h-3.5"></i></div>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari Nama atau Email User..."
                       class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
            </div>
            <div class="sm:col-span-4 relative">
                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="shield" class="w-3.5 h-3.5"></i></div>
                <select name="role" class="w-full h-[34px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                    <option value="">-- Semua Role --</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->name }}" {{ $roleFilter === $r->name ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="flex-1 h-[34px] px-4 text-white font-bold text-xs rounded-lg shadow-xs hover:opacity-90 inline-flex items-center justify-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i><span>Filter</span>
                </button>
                @if($q || $roleFilter)
                    <a href="{{ route('users.index') }}" class="h-[34px] w-[34px] shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 inline-flex items-center justify-center" title="Reset Filter">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 4. FULL-WIDTH COMPACT CARD LIST VIEW (PER TAB) -->
    @foreach(['admin' => $adminUsers, 'karyawan' => $karyawanUsers] as $tabKey => $tabUsers)
    <div x-show="activeTab === '{{ $tabKey }}'" x-cloak class="space-y-2">
        @forelse($tabUsers as $u)
            @php
                $userRoles = $u->getRoleNames();
                $isSuper = $u->hasRole('Super Admin');
            @endphp
            <div class="group bg-white border border-slate-200/80 rounded-xl px-4 py-2.5 shadow-2xs hover:shadow-sm hover:border-slate-300/90 transition-all duration-150">
                <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100 items-stretch">
                    <!-- Identitas User -->
                    <div class="lg:col-span-5 pb-2.5 lg:pb-0 lg:pr-4 flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-black text-xs border"
                             style="background-color: {{ $isSuper ? '#fef3c7' : $themeColor1 . '12' }}; border-color: {{ $isSuper ? '#fde68a' : $themeColor1 . '25' }}; color: {{ $isSuper ? '#b45309' : $themeColor1 }};">
                            {{ strtoupper(substr($u->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-[13px] font-bold text-slate-900 truncate mb-0">{{ $u->name }}</h3>
                                @if(auth()->id() === $u->id)
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">Anda</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5 mb-0 font-mono-num">
                                @if($u->username)<span class="font-bold text-slate-700">{{ '@' . $u->username }}</span> &bull; @endif{{ $u->email }}
                            </p>
                            @if($u->karyawan)
                                <div class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-semibold text-sky-700 bg-sky-50 border border-sky-200/70 px-1.5 py-0.2 rounded">
                                    <i data-lucide="badge-check" class="w-3 h-3 shrink-0"></i>
                                    <span class="truncate">{{ $u->karyawan->nik }} &mdash; {{ $u->karyawan->nama_lengkap }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Role Badges -->
                    <div class="lg:col-span-5 py-2 lg:py-0 lg:px-4 flex flex-wrap items-center gap-1.5">
                        @forelse($userRoles as $rn)
                            @php
                                $badgeClass = match($rn) {
                                    'Super Admin' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'Owner', 'CEO' => 'bg-purple-50 text-purple-700 border-purple-200',
                                    'HRD' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'Leader' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-bold border {{ $badgeClass }}">
                                <i data-lucide="{{ $rn === 'Super Admin' ? 'crown' : 'shield' }}" class="w-3 h-3"></i>
                                {{ $rn }}
                            </span>
                        @empty
                            <span class="text-[11px] text-slate-400 italic">Belum ada role</span>
                        @endforelse
                    </div>

                    <!-- Aksi -->
                    <div class="lg:col-span-2 pt-2 lg:pt-0 lg:pl-4 flex items-center justify-end gap-1.5">
                        @can('users.manage')
                            @if(auth()->id() !== $u->id)
                                <form action="{{ route('users.login-as', $u) }}" method="POST" class="inline-flex m-0 p-0">
                                    @csrf
                                    <button type="submit"
                                            class="h-7 px-2 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200/70 inline-flex items-center gap-1 text-[10.5px] font-bold transition cursor-pointer"
                                            title="Login sebagai {{ $u->name }}">
                                        <i data-lucide="log-in" class="w-3 h-3"></i>
                                        <span>Login As</span>
                                    </button>
                                </form>
                            @endif
                            <button type="button"
                                    class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200/60 flex items-center justify-center transition cursor-pointer btnEditUser"
                                    data-id="{{ $u->id }}"
                                    data-name="{{ $u->name }}"
                                    data-username="{{ $u->username ?? '' }}"
                                    data-email="{{ $u->email }}"
                                    data-roles='@json($userRoles->values())'
                                    title="Edit User">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                            @if(auth()->id() !== $u->id)
                                <form action="{{ route('users.destroy', $u) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/60 flex items-center justify-center transition cursor-pointer" title="Hapus User">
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
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2"><i data-lucide="users" class="w-5 h-5"></i></div>
                <h4 class="text-sm font-bold text-slate-800">User {{ $tabKey === 'admin' ? 'Admin & Manajemen' : 'Karyawan' }} tidak ditemukan</h4>
                <p class="text-xs text-slate-400 mt-0.5">Ubah filter pencarian atau tambahkan user baru.</p>
            </div>
        @endforelse
    </div>
    @endforeach
</div>

<!-- MODAL TAMBAH / EDIT USER -->
<div class="modal fade" id="modalUser" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content rounded-2xl border-0 shadow-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="user-cog" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="text-sm font-black text-slate-900 mb-0" id="modalUserTitle">Tambah User</h5>
                        <p class="text-[11px] text-slate-400 mb-0">Atur identitas akun dan role akses</p>
                    </div>
                </div>
                <button type="button" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer" data-bs-dismiss="modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-5 bg-white">
                <form id="formUser" method="POST" action="{{ route('users.store') }}" class="space-y-3" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="userMethod" value="POST">

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="name" id="u_name" data-required="Nama wajib diisi" placeholder="Contoh: Salma Fakhiroh"
                                   class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Username Login</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="at-sign" class="w-3.5 h-3.5"></i></div>
                                <input type="text" name="username" id="u_username" placeholder="Contoh: salma (opsional)"
                                       class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Email Login <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="mail" class="w-3.5 h-3.5"></i></div>
                                <input type="email" name="email" id="u_email" data-required="Email wajib diisi" placeholder="email@tweely.id"
                                       class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                            </div>
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">
                            Password <span class="text-rose-500" id="u_pass_req">*</span>
                            <span class="text-[10px] font-normal text-slate-400 hidden" id="u_pass_hint">(Kosongkan jika tidak diubah)</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="lock" class="w-3.5 h-3.5"></i></div>
                            <input type="password" name="password" id="u_password" placeholder="Minimal 6 karakter"
                                   class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1.5">Assign Role <span class="text-rose-500">*</span></label>
                        <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl border border-slate-200" id="u_roles_grid">
                            @foreach($roles as $r)
                                @php $isEmpRole = in_array($r->name, ['Karyawan', 'Host Live'], true); @endphp
                                <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-slate-50 cursor-pointer text-xs font-semibold text-slate-700 {{ $isEmpRole ? 'u-emp-role-opt' : '' }}">
                                    <input type="checkbox" name="roles[]" value="{{ $r->name }}" class="u-role-cb rounded border-slate-300 text-[var(--theme-color-1)] focus:ring-[var(--theme-color-1)]">
                                    <span>{{ $r->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p id="u_emp_role_note" class="text-[10.5px] text-slate-400 mt-1.5 mb-0">
                            Akun <strong>Karyawan</strong> &amp; <strong>Host Live</strong> dibuat lewat tombol <em>Generate Akun</em> di <a href="{{ route('karyawan.index') }}" class="underline font-semibold" style="color: {{ $themeColor1 }};">Data Karyawan</a>.
                        </p>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer hover:opacity-90" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan User</span>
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
    $('#btnAddUser').on('click', () => {
        $('#modalUserTitle').text('Tambah User');
        $('#formUser').attr('action', '{{ route('users.store') }}');
        $('#userMethod').val('POST');
        $('#formUser')[0].reset();
        $('.u-role-cb').prop('checked', false);
        $('.u-emp-role-opt').addClass('hidden');
        $('#u_emp_role_note').removeClass('hidden');
        $('#u_password').attr('data-required', 'Password wajib diisi');
        $('#u_pass_req').removeClass('hidden');
        $('#u_pass_hint').addClass('hidden');
        window.TweelyForm.clearAll('#formUser');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalUser'), { backdrop: 'static', keyboard: false }).show();
    });

    $(document).on('click', '.btnEditUser', function () {
        const d = $(this).data();
        $('#modalUserTitle').text('Edit User');
        $('#formUser').attr('action', '/pengaturan/users/' + d.id);
        $('#userMethod').val('PUT');
        $('#u_name').val(d.name);
        $('#u_username').val(d.username || '');
        $('#u_email').val(d.email);
        $('#u_password').val('').removeAttr('data-required');
        $('#u_pass_req').addClass('hidden');
        $('#u_pass_hint').removeClass('hidden');
        $('.u-emp-role-opt').removeClass('hidden');
        $('#u_emp_role_note').addClass('hidden');
        $('.u-role-cb').prop('checked', false);
        const roles = Array.isArray(d.roles) ? d.roles : [];
        roles.forEach(rn => {
            $('.u-role-cb[value="' + rn + '"]').prop('checked', true);
        });
        window.TweelyForm.clearAll('#formUser');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalUser'), { backdrop: 'static', keyboard: false }).show();
    });
</script>
@endpush
