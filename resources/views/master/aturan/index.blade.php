@extends('layouts.app')
@section('titlepage', 'Pusat Aturan Dinamis (SOP)')

@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

@section('content')
<div class="w-full space-y-3.5" x-data="{ activeTab: '{{ $tab }}' }">

    <!-- 1. PAGE HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pt-1">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i data-lucide="sliders-horizontal" class="w-5 h-5" style="color: {{ $themeColor1 }};"></i>
                <span>Pusat Aturan Dinamis (SOP)</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Semua aturan perusahaan bersifat dinamis: dapat ditambah, diubah, dihapus, diaktifkan, atau dinonaktifkan kapan saja
            </p>
        </div>

        <nav class="flex items-center text-xs text-slate-400 font-medium">
            <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1"><i data-lucide="home" class="w-3.5 h-3.5"></i><span>Dashboard</span></a>
            <span class="mx-2 text-slate-300">/</span>
            <span class="font-bold text-slate-800">Aturan Dinamis</span>
        </nav>
    </div>

    <!-- 2. STATISTIC STRIP -->
    <div class="relative overflow-hidden rounded-xl text-white shadow-xs"
         style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
        <div class="grid grid-cols-2 lg:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Kebijakan Sistem</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['kebijakan_aktif'] }} / {{ $kebijakan->count() }}</span>
                    <span class="text-[10px] text-white/55 block">Parameter SOP dinamis</span>
                </div>
                <i data-lucide="settings-2" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Aturan Telat Aktif</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['telat_aktif'] }} / {{ $telat->count() }}</span>
                    <span class="text-[10px] text-white/55 block">Tier poin keterlambatan</span>
                </div>
                <i data-lucide="clock" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Master Pelanggaran</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['pelanggaran_aktif'] }} / {{ $pelanggaran->count() }}</span>
                    <span class="text-[10px] text-white/55 block">Jenis negative point</span>
                </div>
                <i data-lucide="alert-triangle" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Kategori Cuti &amp; Izin</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['cuti_aktif'] }} / {{ $cuti->count() }}</span>
                    <span class="text-[10px] text-white/55 block">Kuota &amp; aturan potong gaji</span>
                </div>
                <i data-lucide="calendar-off" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
            <div class="p-3 sm:p-3.5 flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-white/75 block">Aturan Bonus &amp; Potongan</span>
                    <span class="text-lg sm:text-xl font-black font-mono-num block">{{ $stats['kompensasi_aktif'] }} / {{ $kompensasi->count() }}</span>
                    <span class="text-[10px] text-white/55 block">Tarif dinamis payroll</span>
                </div>
                <i data-lucide="coins" class="w-9 h-9 text-white/[0.14]"></i>
            </div>
        </div>
    </div>

    <!-- 3. TAB SWITCHER + ADD BUTTON -->
    <div class="rounded-xl bg-white border border-slate-200/80 p-3 shadow-2xs flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80 gap-0.5">
            @foreach(['kebijakan' => 'Kebijakan Sistem', 'telat' => 'Aturan Telat', 'pelanggaran' => 'Master Pelanggaran', 'cuti' => 'Master Cuti & Izin', 'kompensasi' => 'Bonus & Potongan'] as $key => $label)
                <button type="button" @click="activeTab = '{{ $key }}'"
                        :class="activeTab === '{{ $key }}' ? 'text-white shadow-2xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                        :style="activeTab === '{{ $key }}' ? 'background-color: {{ $themeColor1 }};' : ''"
                        class="px-3 py-1.5 rounded-lg text-xs transition cursor-pointer">{{ $label }}</button>
            @endforeach
        </div>

        <div>
            <button x-show="activeTab === 'telat'" type="button" id="btnAddTelat" class="h-[34px] px-4 text-white font-bold rounded-lg text-xs inline-flex items-center gap-1.5 cursor-pointer" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Aturan Telat</span>
            </button>
            <div x-show="activeTab === 'pelanggaran'" class="flex items-center gap-2">
                <button type="button" id="btnManageKategoriPel" class="h-[34px] px-3.5 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 font-bold rounded-lg text-xs inline-flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="tags" class="w-3.5 h-3.5 text-slate-500"></i><span>Kelola Kategori</span>
                </button>
                <button type="button" id="btnAddPelanggaran" class="h-[34px] px-4 text-white font-bold rounded-lg text-xs inline-flex items-center gap-1.5 cursor-pointer" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Pelanggaran</span>
                </button>
            </div>
            <button x-show="activeTab === 'cuti'" type="button" id="btnAddCuti" class="h-[34px] px-4 text-white font-bold rounded-lg text-xs inline-flex items-center gap-1.5 cursor-pointer" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Kategori Cuti</span>
            </button>
            <button x-show="activeTab === 'kompensasi'" type="button" id="btnAddKompensasi" class="h-[34px] px-4 text-white font-bold rounded-lg text-xs inline-flex items-center gap-1.5 cursor-pointer" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i><span>Tambah Aturan Kompensasi</span>
            </button>
        </div>
    </div>

    <!-- TAB 0: KEBIJAKAN SISTEM -->
    <div x-show="activeTab === 'kebijakan'" class="space-y-4" style="display: none;"
         x-data="{ searchKb: '', activeGrup: 'all' }">
        <form action="{{ route('aturan.kebijakan.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @php
                $grupMeta = [
                    'absensi' => ['label' => 'Kebijakan Absensi Reguler', 'icon' => 'fingerprint', 'badge' => 'bg-sky-50 text-sky-600 border-sky-200/70', 'pill' => 'Absensi'],
                    'content_creator' => ['label' => 'Kebijakan Content Creator', 'icon' => 'video', 'badge' => 'bg-violet-50 text-violet-600 border-violet-200/70', 'pill' => 'Content Creator'],
                    'host_live' => ['label' => 'Kebijakan Host Live', 'icon' => 'radio', 'badge' => 'bg-pink-50 text-pink-600 border-pink-200/70', 'pill' => 'Host Live'],
                    'izin_cuti' => ['label' => 'Kebijakan Izin, Sakit & Cuti', 'icon' => 'calendar-off', 'badge' => 'bg-amber-50 text-amber-600 border-amber-200/70', 'pill' => 'Izin & Cuti'],
                    'payroll_kpi' => ['label' => 'Kebijakan Payroll & KPI', 'icon' => 'calculator', 'badge' => 'bg-emerald-50 text-emerald-600 border-emerald-200/70', 'pill' => 'Payroll & KPI'],
                ];
                $groupedKebijakan = $kebijakan->groupBy('grup');
            @endphp

            <!-- Search & Quick Group Filter Bar -->
            <div class="rounded-2xl bg-white border border-slate-200/80 shadow-2xs p-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <div class="relative flex-1 max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    </div>
                    <input type="text" x-model="searchKb" placeholder="Cari parameter atau key kebijakan..."
                           class="w-full h-[36px] pl-9 pr-3 text-xs font-medium rounded-xl border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)]">
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="activeGrup = 'all'"
                            :class="activeGrup === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                            class="h-[30px] px-3 rounded-full text-[11px] font-bold border transition cursor-pointer">
                        Semua ({{ $kebijakan->count() }})
                    </button>
                    @foreach($groupedKebijakan as $gKey => $gItems)
                        @php $gm = $grupMeta[$gKey] ?? ['pill' => ucfirst(str_replace('_', ' ', $gKey))]; @endphp
                        <button type="button" @click="activeGrup = '{{ $gKey }}'"
                                :class="activeGrup === '{{ $gKey }}' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                class="h-[30px] px-3 rounded-full text-[11px] font-bold border transition cursor-pointer">
                            {{ $gm['pill'] ?? $gKey }}
                        </button>
                    @endforeach
                    <button type="submit" class="h-[32px] px-4 rounded-xl text-white text-xs font-bold shadow-xs hover:opacity-95 inline-flex items-center gap-1.5 cursor-pointer ml-1"
                            style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span>
                    </button>
                </div>
            </div>

            @foreach($groupedKebijakan as $grupKey => $items)
                @php
                    $meta = $grupMeta[$grupKey] ?? [
                        'label' => ucfirst(str_replace('_', ' ', $grupKey)),
                        'icon' => 'sliders-horizontal',
                        'badge' => 'bg-slate-100 text-slate-600 border-slate-200',
                    ];
                @endphp
                <div x-show="(activeGrup === 'all' || activeGrup === '{{ $grupKey }}')"
                     class="rounded-2xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl border flex items-center justify-center shrink-0 {{ $meta['badge'] }}">
                                <i data-lucide="{{ $meta['icon'] }}" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-800 mb-0">{{ $meta['label'] }}</h3>
                                <span class="text-[10.5px] text-slate-400">Aturan dinamis untuk modul {{ strtolower($meta['pill'] ?? $grupKey) }}</span>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200/80 text-[10.5px] font-mono-num font-bold text-slate-600">
                            {{ $items->count() }} parameter
                        </span>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach($items as $kb)
                            @php
                                $searchBlob = strtolower($kb->label . ' ' . $kb->key . ' ' . ($kb->keterangan ?? ''));
                                $isBoolOn = in_array((string) $kb->nilai, ['1', 'true'], true) && $kb->is_aktif;
                            @endphp
                            <div x-show="!searchKb || {{ Js::from($searchBlob) }}.includes(searchKb.toLowerCase().trim())"
                                 class="px-4 py-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 hover:bg-slate-50/60 transition">

                                <!-- Left: Title, Key Pill & Description -->
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs sm:text-[12.5px] font-bold text-slate-800">{{ $kb->label }}</span>
                                        <span class="px-1.5 py-0.5 rounded-md bg-slate-100 border border-slate-200/60 text-slate-500 font-mono-num text-[10px]">{{ $kb->key }}</span>
                                    </div>
                                    @if($kb->keterangan)
                                        <p class="text-[11px] text-slate-500 mb-0 leading-relaxed">{{ $kb->keterangan }}</p>
                                    @endif
                                </div>

                                <!-- Right: Unified Control (Zero Ambiguity) -->
                                <div class="flex items-center justify-between lg:justify-end gap-2.5 shrink-0 lg:min-w-[340px]">
                                    @if($kb->tipe === 'boolean')
                                        <div x-data="{ on: {{ $isBoolOn ? 'true' : 'false' }} }" class="flex items-center gap-2.5 ml-auto">
                                            <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold border transition"
                                                  :class="on ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-slate-100 text-slate-500 border-slate-200'"
                                                  x-text="on ? 'Aktif' : 'Nonaktif'"></span>
                                            <label class="relative inline-flex items-center cursor-pointer select-none mb-0">
                                                <input type="checkbox" name="nilai[{{ $kb->id }}]" value="1" x-model="on" class="sr-only">
                                                <div class="w-10 h-5 rounded-full transition-colors duration-200 flex items-center px-0.5"
                                                     :class="on ? 'bg-emerald-500' : 'bg-slate-300'">
                                                    <div class="w-4 h-4 rounded-full bg-white shadow-xs transition-transform duration-200"
                                                         :class="on ? 'translate-x-5' : 'translate-x-0'"></div>
                                                </div>
                                            </label>
                                        </div>
                                    @else
                                        <div class="flex-1 lg:w-64">
                                            @if($kb->tipe === 'select')
                                                <div class="relative">
                                                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="list-filter" class="w-3.5 h-3.5"></i></div>
                                                    <select name="nilai[{{ $kb->id }}]" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-xl border border-slate-200">
                                                        @foreach($kb->opsi ?? [] as $optVal => $optLbl)
                                                            <option value="{{ $optVal }}" @selected((string) $kb->nilai === (string) $optVal)>{{ $optLbl }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @elseif($kb->tipe === 'integer')
                                                <div class="relative">
                                                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                                                    <input type="number" name="nilai[{{ $kb->id }}]" value="{{ $kb->nilai }}" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                                                </div>
                                            @elseif(str_contains($kb->key, 'jam_') || str_ends_with($kb->key, '_mulai') || str_ends_with($kb->key, '_berakhir'))
                                                <div class="relative">
                                                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                                                    <input type="text" name="nilai[{{ $kb->id }}]" value="{{ $kb->nilai }}" maxlength="5" inputmode="numeric" placeholder="00:00" class="mask-time w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                                                </div>
                                            @else
                                                <div class="relative">
                                                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="type" class="w-3.5 h-3.5"></i></div>
                                                    <input type="text" name="nilai[{{ $kb->id }}]" value="{{ $kb->nilai }}" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">
                                                </div>
                                            @endif
                                        </div>

                                        <div x-data="{ pakai: {{ $kb->is_aktif ? 'true' : 'false' }} }" class="flex items-center gap-1.5 shrink-0" title="Aktifkan parameter ini (jika nonaktif akan pakai nilai bawaan sistem)">
                                            <label class="relative inline-flex items-center cursor-pointer select-none mb-0">
                                                <input type="checkbox" name="aktif_ids[]" value="{{ $kb->id }}" x-model="pakai" class="sr-only">
                                                <div class="w-9 h-5 rounded-full transition-colors duration-200 flex items-center px-0.5"
                                                     :class="pakai ? 'bg-emerald-500' : 'bg-slate-300'">
                                                    <div class="w-4 h-4 rounded-full bg-white shadow-xs transition-transform duration-200"
                                                         :class="pakai ? 'translate-x-4' : 'translate-x-0'"></div>
                                                </div>
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="sticky bottom-3 z-20 rounded-2xl bg-white/95 backdrop-blur border border-slate-200/90 shadow-lg px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] text-slate-500 flex items-center gap-1.5">
                    <i data-lucide="info" class="w-3.5 h-3.5 text-slate-400"></i>
                    <span>Pastikan klik <strong>Simpan Semua Kebijakan</strong> setelah mengubah parameter.</span>
                </span>
                <button type="submit" class="h-[36px] px-5 rounded-xl text-white text-xs font-bold shadow-xs hover:opacity-95 inline-flex items-center gap-1.5 cursor-pointer"
                        style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Semua Kebijakan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 1: ATURAN KETERLAMBATAN -->
    <div x-show="activeTab === 'telat'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2"><span class="text-xs font-bold flex items-center gap-2"><i data-lucide="clock" class="w-3.5 h-3.5"></i> Aturan Poin Keterlambatan (Akumulasi Bulanan)</span></th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Nama Aturan</th>
                        <th class="py-2 px-3 text-center">Rentang Menit</th>
                        <th class="py-2 px-3 text-center">Poin Dasar</th>
                        <th class="py-2 px-3 text-center">Kelipatan Tambahan</th>
                        <th class="py-2 px-3">Berlaku Untuk</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($telat as $t)
                        <tr class="hover:bg-slate-50/80 {{ !$t->is_aktif ? 'opacity-55' : '' }}">
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $t->nama_aturan }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ $t->menit_min }} – {{ $t->menit_max ?? '∞' }} mnt</td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold text-rose-600">{{ $t->poin }} poin</td>
                            <td class="py-1.5 px-3 text-center font-mono-num">{{ $t->kelipatan_menit ? "+{$t->poin_per_kelipatan} poin / {$t->kelipatan_menit} mnt" : '-' }}</td>
                            <td class="py-1.5 px-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10.5px]">{{ $t->berlaku_untuk }}</span></td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('aturan.toggle', ['telat', $t->id]) }}" method="POST" class="inline-flex m-0 p-0">@csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10.5px] font-bold cursor-pointer {{ $t->is_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                        {{ $t->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditTelat"
                                            data-id="{{ $t->id }}" data-nama="{{ $t->nama_aturan }}" data-min="{{ $t->menit_min }}" data-max="{{ $t->menit_max }}"
                                            data-poin="{{ $t->poin }}" data-kel="{{ $t->kelipatan_menit }}" data-pkel="{{ $t->poin_per_kelipatan }}" data-untuk="{{ $t->berlaku_untuk }}"><i data-lucide="pencil" class="w-3 h-3"></i></button>
                                    <form action="{{ route('aturan.telat.destroy', $t) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: MASTER PELANGGARAN -->
    <div x-show="activeTab === 'pelanggaran'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2"><span class="text-xs font-bold flex items-center gap-2"><i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Master Jenis Pelanggaran &amp; Negative Point (17 Jenis Resmi HRD)</span></th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Kode</th>
                        <th class="py-2 px-3">Kategori</th>
                        <th class="py-2 px-3">Nama Pelanggaran</th>
                        <th class="py-2 px-3 text-center">Poin Default</th>
                        <th class="py-2 px-3">Keterangan</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($pelanggaran as $p)
                        @php
                            $kp = $kategoriPelanggaranMap->get($p->kategori_pelanggaran);
                            $kpLabel = $kp?->nama_kategori ?? str_replace('_', ' ', ucfirst($p->kategori_pelanggaran));
                            $kpCls = $kp?->badgeClasses() ?? 'bg-slate-100 text-slate-700';
                        @endphp
                        <tr class="hover:bg-slate-50/80 {{ !$p->is_aktif ? 'opacity-55' : '' }}">
                            <td class="py-1.5 px-3 font-mono-num font-bold text-slate-800">{{ $p->kode }}</td>
                            <td class="py-1.5 px-3"><span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $kpCls }}">{{ $kpLabel }}</span></td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $p->nama_pelanggaran }}</td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold text-rose-600">{{ $p->poin_default }} poin</td>
                            <td class="py-1.5 px-3 text-slate-500">{{ $p->keterangan ?? '-' }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('aturan.toggle', ['pelanggaran', $p->id]) }}" method="POST" class="inline-flex m-0 p-0">@csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10.5px] font-bold cursor-pointer {{ $p->is_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                        {{ $p->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditPelanggaran"
                                            data-id="{{ $p->id }}" data-kode="{{ $p->kode }}" data-kategori="{{ $p->kategori_pelanggaran }}" data-nama="{{ $p->nama_pelanggaran }}" data-poin="{{ $p->poin_default }}" data-ket="{{ $p->keterangan }}"><i data-lucide="pencil" class="w-3 h-3"></i></button>
                                    <form action="{{ route('aturan.pelanggaran.destroy', $p) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 3: MASTER CUTI -->
    <div x-show="activeTab === 'cuti'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="8" class="px-3.5 py-2"><span class="text-xs font-bold flex items-center gap-2"><i data-lucide="calendar-off" class="w-3.5 h-3.5"></i> Master Kategori Cuti &amp; Izin</span></th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Kode</th>
                        <th class="py-2 px-3">Nama Cuti / Izin</th>
                        <th class="py-2 px-3 text-center">Kategori</th>
                        <th class="py-2 px-3 text-center">Kuota (Hari)</th>
                        <th class="py-2 px-3 text-center">Potong Gaji</th>
                        <th class="py-2 px-3 text-center">Cek Bentrok Divisi</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($cuti as $c)
                        <tr class="hover:bg-slate-50/80 {{ !$c->is_aktif ? 'opacity-55' : '' }}">
                            <td class="py-1.5 px-3 font-mono-num font-bold text-slate-800">{{ $c->kode_cuti }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $c->nama_cuti }}</td>
                            <td class="py-1.5 px-3 text-center"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10.5px] uppercase">{{ $c->kategori ?? 'cuti' }}</span></td>
                            <td class="py-1.5 px-3 text-center font-mono-num font-bold">{{ $c->kuota_hari }} hari</td>
                            <td class="py-1.5 px-3 text-center">{{ $c->potong_gaji ? 'Ya' : 'Tidak' }}</td>
                            <td class="py-1.5 px-3 text-center">{{ $c->cek_bentrok_sedivisi ? 'Ya' : 'Tidak' }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('aturan.toggle', ['cuti', $c->id]) }}" method="POST" class="inline-flex m-0 p-0">@csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10.5px] font-bold cursor-pointer {{ $c->is_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                        {{ $c->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditCuti"
                                            data-id="{{ $c->id }}" data-kode="{{ $c->kode_cuti }}" data-nama="{{ $c->nama_cuti }}" data-kategori="{{ $c->kategori ?? 'cuti' }}" data-kuota="{{ $c->kuota_hari }}"
                                            data-potong="{{ $c->potong_gaji ? 1 : 0 }}" data-bentrok="{{ $c->cek_bentrok_sedivisi ? 1 : 0 }}" data-dokter="{{ $c->wajib_surat_dokter ? 1 : 0 }}"><i data-lucide="pencil" class="w-3 h-3"></i></button>
                                    <form action="{{ route('aturan.cuti.destroy', $c) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 4: ATURAN KOMPENSASI (BONUS & POTONGAN) -->
    <div x-show="activeTab === 'kompensasi'" class="rounded-xl bg-white border border-slate-200/80 shadow-2xs overflow-hidden" style="display: none;">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap">
                <thead>
                    <tr class="text-white" style="background-color: {{ $themeColor1 }};">
                        <th colspan="7" class="px-3.5 py-2"><span class="text-xs font-bold flex items-center gap-2"><i data-lucide="coins" class="w-3.5 h-3.5"></i> Aturan Bonus, Tip &amp; Potongan Dinamis</span></th>
                    </tr>
                    <tr class="text-[11px] font-bold uppercase tracking-wider text-white/90" style="background-color: {{ $themeColor2 }};">
                        <th class="py-2 px-3">Kode</th>
                        <th class="py-2 px-3">Nama Aturan</th>
                        <th class="py-2 px-3 text-center">Jenis</th>
                        <th class="py-2 px-3 text-right">Nominal</th>
                        <th class="py-2 px-3">Satuan / Toleransi</th>
                        <th class="py-2 px-3 text-center">Status</th>
                        <th class="py-2 px-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($kompensasi as $km)
                        <tr class="hover:bg-slate-50/80 {{ !$km->is_aktif ? 'opacity-55' : '' }}">
                            <td class="py-1.5 px-3 font-mono-num font-bold text-slate-800">{{ $km->kode }}</td>
                            <td class="py-1.5 px-3 font-semibold text-slate-800">{{ $km->nama_aturan }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $km->jenis === 'potongan' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">{{ ucfirst($km->jenis) }}</span>
                            </td>
                            <td class="py-1.5 px-3 text-right font-mono-num font-bold">Rp {{ number_format($km->nominal, 0, ',', '.') }}</td>
                            <td class="py-1.5 px-3 text-slate-500">{{ $km->satuan ?? '-' }} {{ $km->toleransi > 0 ? "(Toleransi: {$km->toleransi})" : '' }}</td>
                            <td class="py-1.5 px-3 text-center">
                                <form action="{{ route('aturan.toggle', ['kompensasi', $km->id]) }}" method="POST" class="inline-flex m-0 p-0">@csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10.5px] font-bold cursor-pointer {{ $km->is_aktif ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                        {{ $km->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-1.5 px-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" class="w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditKomp"
                                            data-id="{{ $km->id }}" data-kode="{{ $km->kode }}" data-nama="{{ $km->nama_aturan }}" data-jenis="{{ $km->jenis }}"
                                            data-nominal="{{ $km->nominal }}" data-satuan="{{ $km->satuan }}" data-toleransi="{{ $km->toleransi }}" data-ket="{{ $km->keterangan }}"><i data-lucide="pencil" class="w-3 h-3"></i></button>
                                    <form action="{{ route('aturan.kompensasi.destroy', $km) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                        <button type="submit" class="w-6 h-6 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TELAT -->
<div class="modal fade" id="modalTelat" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalTelatTitle">Tambah Aturan Telat</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('aturan.telat.store') }}" method="POST" id="formTelat" class="space-y-3 v2-validate" novalidate>
                    @csrf<input type="hidden" name="_method" id="telatMethod" value="POST">
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Aturan <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400"><i data-lucide="clock" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_aturan" id="tl_nama" data-required="Nama aturan wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200"></div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Menit Min <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="timer" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="menit_min" id="tl_min" data-required="Wajib diisi" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Menit Max (Kosong=∞)</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="timer-off" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="menit_max" id="tl_max" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Poin <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="award" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="poin" id="tl_poin" data-required="Wajib diisi" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kelipatan (Mnt)</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="repeat" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="kelipatan_menit" id="tl_kel" min="1" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Poin / Kelipatan</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="plus-circle" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="poin_per_kelipatan" id="tl_pkel" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Berlaku Untuk</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="users" class="w-3.5 h-3.5"></i></div>
                            <select name="berlaku_untuk" id="tl_untuk" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="semua">Semua</option><option value="staff_kantor">Staff Kantor</option><option value="content_creator">Content Creator</option><option value="host_live">Host Live</option>
                            </select></div>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PELANGGARAN -->
<div class="modal fade" id="modalPelanggaran" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalPelTitle">Tambah Pelanggaran</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('aturan.pelanggaran.store') }}" method="POST" id="formPel" class="space-y-3 v2-validate" novalidate>
                    @csrf<input type="hidden" name="_method" id="pelMethod" value="POST">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="kode" id="pl_kode" data-required="Kode wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num uppercase font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Poin Default <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="award" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="poin_default" id="pl_poin" data-required="Poin wajib diisi" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Kategori Pelanggaran <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                        <select name="kategori_pelanggaran" id="pl_kat" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200">
                            @foreach($kategoriPelanggaran->where('is_aktif', true) as $kpOpt)
                                <option value="{{ $kpOpt->kode }}">{{ $kpOpt->nama_kategori }}</option>
                            @endforeach
                        </select></div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Pelanggaran <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_pelanggaran" id="pl_nama" data-required="Nama wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200"></div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="keterangan" id="pl_ket" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200"></div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KELOLA KATEGORI PELANGGARAN -->
<div class="modal fade" id="modalKategoriPelanggaran" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shadow-xs" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                        <i data-lucide="tags" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-sm font-bold text-slate-900 mb-0">Kelola Kategori Pelanggaran</h5>
                        <p class="text-[11px] text-slate-500 mb-0">Tambah atau nonaktifkan kategori jenis pelanggaran</p>
                    </div>
                </div>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white space-y-4">
                <form action="{{ route('aturan.kategori-pelanggaran.store') }}" method="POST" id="formKategoriPel" class="space-y-3 v2-validate" novalidate>
                    @csrf
                    <input type="hidden" name="_method" id="katPelMethod" value="POST">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="kode" id="kp_kode" data-required="Kode wajib diisi" placeholder="operasional" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num lowercase rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Warna Badge</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="palette" class="w-3.5 h-3.5"></i></div>
                            <select name="warna_badge" id="kp_warna" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="rose">Rose</option>
                                <option value="amber">Amber</option>
                                <option value="emerald">Emerald</option>
                                <option value="sky">Sky</option>
                                <option value="violet">Violet</option>
                                <option value="slate">Slate</option>
                            </select></div>
                        </div>
                        <div class="field-group sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tag" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_kategori" id="kp_nama" data-required="Nama wajib diisi" placeholder="Contoh: Operasional Gudang" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" id="btnResetKatPel" class="hidden h-[34px] px-3.5 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs font-bold cursor-pointer">Batal Edit</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i><span id="btnKatPelLabel">Tambah Kategori</span>
                        </button>
                    </div>
                </form>

                <div class="border-t border-slate-100 pt-3 divide-y divide-slate-100 max-h-60 overflow-y-auto">
                    @foreach($kategoriPelanggaran as $kpItem)
                        <div class="py-2 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $kpItem->badgeClasses() }}">{{ $kpItem->nama_kategori }}</span>
                                <span class="text-[11px] font-mono-num text-slate-400">{{ $kpItem->kode }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <form action="{{ route('aturan.toggle', ['kategori_pelanggaran', $kpItem->id]) }}" method="POST" class="inline-flex m-0 p-0">@csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-bold cursor-pointer {{ $kpItem->is_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $kpItem->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                                <button type="button" class="w-6 h-6 rounded bg-amber-50 hover:bg-amber-100 text-amber-600 flex items-center justify-center cursor-pointer btnEditKategoriPel"
                                        data-id="{{ $kpItem->id }}" data-kode="{{ $kpItem->kode }}" data-nama="{{ $kpItem->nama_kategori }}" data-warna="{{ $kpItem->warna_badge }}" title="Edit Kategori">
                                    <i data-lucide="pencil" class="w-3 h-3"></i>
                                </button>
                                <form action="{{ route('aturan.kategori-pelanggaran.destroy', $kpItem) }}" method="POST" class="inline-flex m-0 p-0 delete-confirm-form">@csrf @method('DELETE')
                                    <button type="submit" class="w-6 h-6 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer" title="Hapus Kategori"><i data-lucide="trash-2" class="w-3 h-3"></i></button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CUTI -->
<div class="modal fade" id="modalCuti" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalCutiTitle">Tambah Kategori Cuti</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('aturan.cuti.store') }}" method="POST" id="formCuti" class="space-y-3 v2-validate" novalidate>
                    @csrf<input type="hidden" name="_method" id="cutiMethod" value="POST">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode Cuti <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="kode_cuti" id="ct_kode" data-required="Kode wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num uppercase font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kuota Hari <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar-days" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="kuota_hari" id="ct_kuota" data-required="Kuota wajib diisi" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Cuti <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar-off" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nama_cuti" id="ct_nama" data-required="Nama wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kategori <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tag" class="w-3.5 h-3.5"></i></div>
                            <select name="kategori" id="ct_kat" class="select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200">
                                <option value="cuti">Cuti</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                            </select></div>
                        </div>
                    </div>
                    <div class="space-y-1.5 text-xs font-bold text-slate-700">
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="potong_gaji" id="ct_potong" value="1"><span>Potong Gaji Harian</span></label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="cek_bentrok_sedivisi" id="ct_bentrok" value="1" checked><span>Cek Bentrok Teman Sedivisi</span></label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="wajib_surat_dokter" id="ct_dokter" value="1"><span>Wajib Surat Dokter</span></label>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KOMPENSASI -->
<div class="modal fade" id="modalKomp" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border border-slate-200/80 shadow-2xl rounded-xl bg-white overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200/80 flex items-center justify-between">
                <h5 class="modal-title text-sm font-bold text-slate-900 mb-0" id="modalKompTitle">Tambah Aturan Kompensasi</h5>
                <button type="button" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 flex items-center justify-center cursor-pointer" data-bs-dismiss="modal"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <div class="modal-body p-5 bg-white">
                <form action="{{ route('aturan.kompensasi.store') }}" method="POST" id="formKomp" class="space-y-3 v2-validate" novalidate>
                    @csrf<input type="hidden" name="_method" id="kompMethod" value="POST">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kode <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="hash" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="kode" id="km_kode" data-required="Kode wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num uppercase font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="tag" class="w-3.5 h-3.5"></i></div>
                            <select name="jenis" id="km_jenis" class="select2 w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200">
                                <option value="bonus">Bonus</option><option value="potongan">Potongan</option><option value="tunjangan">Tunjangan</option><option value="lainnya">Lainnya</option>
                            </select></div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Aturan <span class="text-rose-500">*</span></label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="coins" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="nama_aturan" id="km_nama" data-required="Nama wajib diisi" class="w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200"></div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nominal (Rp) <span class="text-rose-500">*</span></label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="banknote" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="nominal" id="km_nom" data-required="Nominal wajib diisi" class="money w-full h-[36px] pl-8 pr-3 text-xs font-mono-num font-bold rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Satuan</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="scale" class="w-3.5 h-3.5"></i></div>
                            <input type="text" name="satuan" id="km_satuan" placeholder="per pcs" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200"></div>
                        </div>
                        <div class="field-group">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Toleransi</label>
                            <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="shield-check" class="w-3.5 h-3.5"></i></div>
                            <input type="number" name="toleransi" id="km_tol" value="0" min="0" class="w-full h-[36px] pl-8 pr-3 text-xs font-mono-num rounded-lg border border-slate-200"></div>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Keterangan</label>
                        <div class="relative"><div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                        <input type="text" name="keterangan" id="km_ket" class="w-full h-[36px] pl-8 pr-3 text-xs rounded-lg border border-slate-200"></div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="h-[34px] px-4 rounded-lg text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer" style="background-color: {{ $themeColor1 }};"><i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script>
    $('#btnAddTelat').on('click', () => { $('#modalTelatTitle').text('Tambah Aturan Telat'); $('#formTelat').attr('action', '{{ route('aturan.telat.store') }}'); $('#telatMethod').val('POST'); $('#formTelat')[0].reset(); new bootstrap.Modal(modalTelat).show(); });
    $('.btnEditTelat').on('click', function () { const d = $(this).data(); $('#modalTelatTitle').text('Edit Aturan Telat'); $('#formTelat').attr('action', '/pengaturan/aturan/telat/' + d.id); $('#telatMethod').val('PUT'); $('#tl_nama').val(d.nama); $('#tl_min').val(d.min); $('#tl_max').val(d.max); $('#tl_poin').val(d.poin); $('#tl_kel').val(d.kel); $('#tl_pkel').val(d.pkel); $('#tl_untuk').val(d.untuk).trigger('change'); new bootstrap.Modal(modalTelat).show(); });

    function resetKatPelForm() {
        $('#formKategoriPel').attr('action', '{{ route('aturan.kategori-pelanggaran.store') }}');
        $('#katPelMethod').val('POST');
        $('#kp_kode, #kp_nama').val('');
        $('#kp_warna').val('rose').trigger('change');
        $('#btnKatPelLabel').text('Tambah Kategori');
        $('#btnResetKatPel').addClass('hidden');
    }
    $('#btnManageKategoriPel').on('click', () => { resetKatPelForm(); bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKategoriPelanggaran'), { backdrop: 'static', keyboard: false }).show(); });
    $('#btnResetKatPel').on('click', resetKatPelForm);
    $(document).on('click', '.btnEditKategoriPel', function () {
        const d = $(this).data();
        $('#formKategoriPel').attr('action', '/pengaturan/aturan/kategori-pelanggaran/' + d.id);
        $('#katPelMethod').val('PUT');
        $('#kp_kode').val(d.kode);
        $('#kp_nama').val(d.nama);
        $('#kp_warna').val(d.warna || 'rose').trigger('change');
        $('#btnKatPelLabel').text('Simpan Perubahan');
        $('#btnResetKatPel').removeClass('hidden');
    });
    $('#btnAddPelanggaran').on('click', () => { $('#modalPelTitle').text('Tambah Pelanggaran'); $('#formPel').attr('action', '{{ route('aturan.pelanggaran.store') }}'); $('#pelMethod').val('POST'); $('#formPel')[0].reset(); $('#pl_kat').val('{{ $kategoriPelanggaran->first()?->kode ?? 'staff_kantor' }}').trigger('change'); bootstrap.Modal.getOrCreateInstance(modalPelanggaran, { backdrop: 'static', keyboard: false }).show(); });
    $('.btnEditPelanggaran').on('click', function () { const d = $(this).data(); $('#modalPelTitle').text('Edit Pelanggaran'); $('#formPel').attr('action', '/pengaturan/aturan/pelanggaran/' + d.id); $('#pelMethod').val('PUT'); $('#pl_kode').val(d.kode); $('#pl_kat').val(d.kategori || 'staff_kantor').trigger('change'); $('#pl_nama').val(d.nama); $('#pl_poin').val(d.poin); $('#pl_ket').val(d.ket); bootstrap.Modal.getOrCreateInstance(modalPelanggaran, { backdrop: 'static', keyboard: false }).show(); });

    $('#btnAddCuti').on('click', () => { $('#modalCutiTitle').text('Tambah Kategori Cuti'); $('#formCuti').attr('action', '{{ route('aturan.cuti.store') }}'); $('#cutiMethod').val('POST'); $('#formCuti')[0].reset(); $('#ct_kat').val('cuti').trigger('change'); new bootstrap.Modal(modalCuti).show(); });
    $('.btnEditCuti').on('click', function () { const d = $(this).data(); $('#modalCutiTitle').text('Edit Kategori Cuti'); $('#formCuti').attr('action', '/pengaturan/aturan/cuti/' + d.id); $('#cutiMethod').val('PUT'); $('#ct_kode').val(d.kode); $('#ct_nama').val(d.nama); $('#ct_kat').val(d.kategori || 'cuti').trigger('change'); $('#ct_kuota').val(d.kuota); $('#ct_potong').prop('checked', d.potong == 1); $('#ct_bentrok').prop('checked', d.bentrok == 1); $('#ct_dokter').prop('checked', d.dokter == 1); new bootstrap.Modal(modalCuti).show(); });

    $('#btnAddKompensasi').on('click', () => { $('#modalKompTitle').text('Tambah Aturan Kompensasi'); $('#formKomp').attr('action', '{{ route('aturan.kompensasi.store') }}'); $('#kompMethod').val('POST'); $('#formKomp')[0].reset(); new bootstrap.Modal(modalKomp).show(); });
    $('.btnEditKomp').on('click', function () { const d = $(this).data(); $('#modalKompTitle').text('Edit Aturan Kompensasi'); $('#formKomp').attr('action', '/pengaturan/aturan/kompensasi/' + d.id); $('#kompMethod').val('PUT'); $('#km_kode').val(d.kode); $('#km_nama').val(d.nama); $('#km_jenis').val(d.jenis).trigger('change'); window.setMoneyVal('#km_nom', d.nominal); $('#km_satuan').val(d.satuan); $('#km_tol').val(d.toleransi); $('#km_ket').val(d.ket); bootstrap.Modal.getOrCreateInstance(modalKomp, { backdrop: 'static', keyboard: false }).show(); });
</script>
@endpush
