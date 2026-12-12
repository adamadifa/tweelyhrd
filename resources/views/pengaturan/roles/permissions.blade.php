@extends('layouts.app')
@section('titlepage', 'Set Permission Role: ' . $role->name)

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $isSuper = $role->name === 'Super Admin';
@endphp

@section('content')
<div class="w-full space-y-3.5">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="sliders-horizontal" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Set Permission: {{ $role->name }}</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Centang modul dan fitur yang boleh diakses oleh role <strong>{{ $role->name }}</strong></p>
        </div>

        <div class="flex flex-col md:items-end gap-2">
            <nav class="flex items-center text-xs text-slate-400 font-medium">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
                <span class="mx-2 text-slate-300">/</span>
                <a href="{{ route('roles.index') }}" class="hover:text-slate-700 transition">Role</a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="font-bold text-slate-800">Set Permission</span>
            </nav>
            <a href="{{ route('roles.index') }}"
               class="inline-flex items-center gap-1.5 h-[34px] px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i><span>Kembali ke Data Role</span>
            </a>
        </div>
    </div>

    @if($isSuper)
        <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 flex items-center gap-3 text-xs text-amber-900">
            <i data-lucide="crown" class="w-5 h-5 text-amber-600 shrink-0"></i>
            <div>
                <strong class="font-bold">Info Super Admin:</strong> Role <strong>Super Admin</strong> memiliki bypass otomatis ke seluruh modul sistem melalui <code>Gate::before</code>. Centang di bawah tetap dapat disimpan untuk kebutuhan referensi matriks.
            </div>
        </div>
    @endif

    <form action="{{ route('roles.permissions.update', $role) }}" method="POST" class="space-y-3.5">
        @csrf
        @method('PUT')

        <!-- TOOLBAR PILIH SEMUA -->
        <div class="rounded-xl bg-white border border-slate-200/80 px-4 py-3 shadow-2xs flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs text-slate-600">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 font-bold text-slate-800">
                    <i data-lucide="check-square" class="w-3.5 h-3.5" style="color: {{ $themeColor1 }};"></i>
                    <span id="selectedCount">{{ count($assigned) }}</span> Permission Dipilih
                </span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="btnCheckAll" class="h-[32px] px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="check-check" class="w-3.5 h-3.5 text-emerald-600"></i><span>Pilih Semua</span>
                </button>
                <button type="button" id="btnUncheckAll" class="h-[32px] px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="square" class="w-3.5 h-3.5 text-slate-400"></i><span>Kosongkan</span>
                </button>
                @can('roles.manage')
                    <button type="submit" class="h-[32px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-xs hover:opacity-90 cursor-pointer"
                            style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Permission</span>
                    </button>
                @endcan
            </div>
        </div>

        <!-- GROUPED PERMISSION MATRIX -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            @foreach($groups as $groupKey => $group)
                <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-2xs flex flex-col">
                    <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background-color: {{ $themeColor1 }}15; color: {{ $themeColor1 }};">
                                <i data-lucide="{{ $group['icon'] }}" class="w-3.5 h-3.5"></i>
                            </div>
                            <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-0">{{ $group['label'] }}</h3>
                        </div>
                        <button type="button" class="btn-toggle-group text-[11px] font-bold hover:underline cursor-pointer" data-group="{{ $groupKey }}" style="color: {{ $themeColor1 }};">
                            Pilih Grup
                        </button>
                    </div>
                    <div class="p-3 divide-y divide-slate-100">
                        @foreach($group['items'] as $permName => $permLabel)
                            @php $existsInDb = $dbPermissions->has($permName); @endphp
                            @if($existsInDb)
                                <label class="flex items-center justify-between gap-3 py-2 px-2 rounded-lg hover:bg-slate-50 cursor-pointer transition">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-800">{{ $permLabel }}</div>
                                        <div class="text-[10.5px] font-mono-num text-slate-400">{{ $permName }}</div>
                                    </div>
                                    <input type="checkbox"
                                           name="permissions[]"
                                           value="{{ $permName }}"
                                           data-group="{{ $groupKey }}"
                                           {{ in_array($permName, $assigned, true) ? 'checked' : '' }}
                                           class="perm-checkbox w-4 h-4 rounded border-slate-300 text-[var(--theme-color-1)] focus:ring-[var(--theme-color-1)] shrink-0">
                                </label>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        @can('roles.manage')
            <div class="flex justify-end">
                <button type="submit" class="h-[36px] px-5 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-xs hover:opacity-90 cursor-pointer"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="save" class="w-4 h-4"></i><span>Simpan Perubahan Permission</span>
                </button>
            </div>
        @endcan
    </form>
</div>
@endsection

@push('myscript')
<script>
    function refreshSelectedCount() {
        $('#selectedCount').text($('.perm-checkbox:checked').length);
    }

    $(document).on('change', '.perm-checkbox', refreshSelectedCount);

    $('#btnCheckAll').on('click', () => {
        $('.perm-checkbox').prop('checked', true);
        refreshSelectedCount();
    });

    $('#btnUncheckAll').on('click', () => {
        $('.perm-checkbox').prop('checked', false);
        refreshSelectedCount();
    });

    $(document).on('click', '.btn-toggle-group', function () {
        const g = $(this).data('group');
        const boxes = $('.perm-checkbox[data-group="' + g + '"]');
        const allChecked = boxes.length > 0 && boxes.filter(':checked').length === boxes.length;
        boxes.prop('checked', !allChecked);
        refreshSelectedCount();
    });
</script>
@endpush
