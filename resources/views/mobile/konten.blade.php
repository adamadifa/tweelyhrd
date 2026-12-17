@extends('layouts.mobile.modern')

@section('title', 'Laporan Video Konten')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/15 text-white active:scale-95 transition">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@php
    $primary = $t['primary'] ?? '#C2185B';
    $monthCarbon = \Carbon\Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
    $prevBulan = $monthCarbon->copy()->subMonth()->format('Y-m');
    $nextBulan = $monthCarbon->copy()->addMonth()->format('Y-m');

    $totalVideo = $videoGroups->count();
    $totalViews = $videoGroups->sum('views');
    $totalLikes = $videoGroups->sum('likes');

    $kategoriList = isset($kontenKategoriRates) && $kontenKategoriRates->where('is_aktif', true)->isNotEmpty()
        ? $kontenKategoriRates->where('is_aktif', true)->pluck('nama_aturan')->values()->all()
        : ['Launching', 'Hardselling', 'Softselling', 'Tweelynodong', 'Bazar'];

    $groupedKatCounts = $videoGroups->groupBy(fn ($v) => strtolower((string) ($v['kategori'] ?? '')));
    $katStats = collect($kategoriList)
        ->merge($videoGroups->pluck('kategori')->filter())
        ->unique(fn ($n) => strtolower((string) $n))
        ->values()
        ->map(fn ($name) => [
            'name' => $name,
            'count' => ($groupedKatCounts->get(strtolower((string) $name))?->count() ?? 0),
        ]);

    $talentMap = $karyawanList->mapWithKeys(fn ($k) => [
        $k->id => [
            'nama' => $k->nama_lengkap,
            'jabatan' => $k->jabatan?->nama_jabatan ?? '',
        ],
    ]);
@endphp

@section('content')
<div class="px-3 pt-3 pb-28 space-y-3 min-h-[82vh]"
     x-data="{
        showSheet: {{ $errors->any() ? 'true' : 'false' }},
        filterKat: 'all',
        katPlan: @js(old('kategori_plan', $kategoriList[0] ?? 'Hardselling')),
        talentSearch: '',
        talentMap: @js($talentMap),
        selectedTalents: @js(collect(old('karyawan_ids', $karyawan ? [$karyawan->id] : []))->map(fn ($id) => (int) $id)->values()->all()),
        editId: null,
        judulVal: @js(old('judul', '')),
        namaTasVal: @js(old('nama_tas', '')),
        viewsVal: @js(old('views', 0)),
        likesVal: @js(old('likes', 0)),
        defaultTanggal: @js(old('tanggal', date('Y-m-d'))),
        defaultKat: @js($kategoriList[0] ?? 'Hardselling'),
        defaultTalents: @js($karyawan ? [(int) $karyawan->id] : []),
        updateUrlBase: @js(url('/m/konten')),
        storeUrl: @js(route('mobile.konten.store')),
        toggleTalent(id) {
            id = Number(id);
            if (this.selectedTalents.includes(id)) {
                this.selectedTalents = this.selectedTalents.filter(x => x !== id);
            } else {
                this.selectedTalents.push(id);
            }
        },
        openCreate() {
            this.editId = null;
            this.katPlan = this.defaultKat;
            this.judulVal = '';
            this.namaTasVal = '';
            this.viewsVal = 0;
            this.likesVal = 0;
            this.talentSearch = '';
            this.selectedTalents = [...this.defaultTalents];
            if (window._fpKontenTanggal) {
                window._fpKontenTanggal.setDate(this.defaultTanggal, true);
            }
            this.showSheet = true;
        },
        openEdit(vg) {
            this.editId = vg.id;
            this.katPlan = vg.kategori || this.defaultKat;
            this.judulVal = vg.judul_only || vg.judul || '';
            this.namaTasVal = vg.nama_tas || '';
            this.viewsVal = vg.views ?? 0;
            this.likesVal = vg.likes ?? 0;
            this.talentSearch = '';
            this.selectedTalents = Array.isArray(vg.talent_ids) ? vg.talent_ids.map(Number) : [...this.defaultTalents];
            if (window._fpKontenTanggal && vg.tanggal_iso) {
                window._fpKontenTanggal.setDate(vg.tanggal_iso, true);
            }
            this.showSheet = true;
        }
     }">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-2 rounded-xl text-xs font-semibold flex items-center gap-2">
            <ion-icon name="checkmark-circle-outline" class="text-base shrink-0"></ion-icon>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold flex items-center gap-2">
            <ion-icon name="alert-circle-outline" class="text-base shrink-0"></ion-icon>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Cute Gradient Summary Card (Rekap per Kategori) -->
    <div class="rounded-2xl p-4 text-white shadow-md"
         style="background: linear-gradient(135deg, {{ $primary }} 0%, #9D174D 100%);">
        <div class="flex items-center justify-between gap-2 mb-3">
            <div>
                <p class="text-[9.5px] font-bold uppercase tracking-wider text-white/75 mb-0.5">Content Creator</p>
                <h5 class="text-sm font-extrabold text-white tracking-tight mb-0">Laporan Video · {{ $monthCarbon->translatedFormat('M Y') }}</h5>
            </div>
            <div class="flex items-center gap-1">
                <a href="{{ route('mobile.konten.pdf', ['bulan' => $bulan]) }}"
                   class="h-7 px-2 rounded-lg bg-white text-slate-900 text-[10px] font-extrabold inline-flex items-center gap-1 shadow-2xs active:scale-95 transition">
                    <ion-icon name="document-text-outline" class="text-xs"></ion-icon>
                    <span>PDF</span>
                </a>
                <a href="{{ route('mobile.konten.excel', ['bulan' => $bulan]) }}"
                   class="h-7 px-2 rounded-lg bg-emerald-500 text-white text-[10px] font-extrabold inline-flex items-center gap-1 shadow-2xs active:scale-95 transition">
                    <ion-icon name="grid-outline" class="text-xs"></ion-icon>
                    <span>Excel</span>
                </a>
                <a href="{{ route('mobile.konten', ['bulan' => $prevBulan]) }}"
                   class="w-7 h-7 rounded-lg bg-white/15 border border-white/15 flex items-center justify-center text-white">
                    <ion-icon name="chevron-back-outline" class="text-xs"></ion-icon>
                </a>
                <a href="{{ route('mobile.konten', ['bulan' => $nextBulan]) }}"
                   class="w-7 h-7 rounded-lg bg-white/15 border border-white/15 flex items-center justify-center text-white">
                    <ion-icon name="chevron-forward-outline" class="text-xs"></ion-icon>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-1.5">
            @foreach($katStats as $ks)
                <button type="button"
                        @click="filterKat = (filterKat === @js($ks['name']) ? 'all' : @js($ks['name']))"
                        :class="filterKat === @js($ks['name']) ? 'bg-white text-slate-900 border-white shadow-xs' : 'bg-white/15 text-white border-white/15'"
                        class="rounded-xl border px-2 py-2 text-center transition cursor-pointer">
                    <span class="block text-base font-black leading-tight tabular-nums">{{ $ks['count'] }}</span>
                    <span class="block text-[9.5px] font-bold truncate mt-0.5"
                          :class="filterKat === @js($ks['name']) ? 'text-slate-600' : 'text-white/85'">
                        {{ $ks['name'] }}
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- Category Filter Pills -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
        <button type="button" @click="filterKat = 'all'"
                :style="filterKat === 'all' ? 'background-color: {{ $primary }}; color: #fff; border-color: {{ $primary }};' : ''"
                :class="filterKat === 'all' ? '' : 'bg-white text-slate-600 border-slate-200'"
                class="px-3 py-1.5 rounded-full border text-[11px] font-bold whitespace-nowrap transition cursor-pointer shrink-0">
            Semua ({{ $totalVideo }})
        </button>
        @foreach($kategoriList as $kat)
            <button type="button" @click="filterKat = '{{ $kat }}'"
                    :style="filterKat === '{{ $kat }}' ? 'background-color: {{ $primary }}; color: #fff; border-color: {{ $primary }};' : ''"
                    :class="filterKat === '{{ $kat }}' ? '' : 'bg-white text-slate-600 border-slate-200'"
                    class="px-3 py-1.5 rounded-full border text-[11px] font-bold whitespace-nowrap transition cursor-pointer shrink-0">
                {{ $kat }}
            </button>
        @endforeach
    </div>

    <!-- List Video Cards -->
    <div class="space-y-2.5">
        @forelse($videoGroups as $vg)
            <div x-show="filterKat === 'all' || filterKat === '{{ $vg['kategori'] }}'"
                 class="bg-white rounded-xl p-3.5 border border-slate-200/75 shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap mb-1">
                            <span class="px-2 py-0.5 rounded-md text-[9.5px] font-bold bg-pink-50 text-pink-700 border border-pink-200/60">
                                {{ $vg['kategori'] }}
                            </span>
                            <span class="text-[10.5px] text-slate-400 font-medium">
                                {{ $vg['tanggal']?->translatedFormat('d M Y') }}
                            </span>
                        </div>
                        <h6 class="text-xs font-extrabold text-slate-900 leading-snug mb-0">{{ $vg['judul'] }}</h6>
                    </div>
                </div>

                @if($vg['talents']->isNotEmpty())
                    <div class="flex items-center gap-1 flex-wrap">
                        <span class="text-[10px] font-semibold text-slate-400 mr-0.5">Talent:</span>
                        @foreach($vg['talents'] as $tl)
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold">{{ $tl }}</span>
                        @endforeach
                    </div>
                @endif

                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <div class="flex items-center gap-3 text-slate-500 font-medium">
                        <span class="inline-flex items-center gap-1">
                            <ion-icon name="eye-outline" class="text-xs text-slate-400"></ion-icon>
                            <span>{{ number_format($vg['views']) }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <ion-icon name="heart-outline" class="text-xs text-rose-400"></ion-icon>
                            <span>{{ number_format($vg['likes']) }}</span>
                        </span>
                        @if($vg['link'])
                            <a href="{{ $vg['link'] }}" target="_blank" class="font-bold underline" style="color: {{ $primary }};">Link</a>
                        @endif
                    </div>

                    @if($vg['can_manage'])
                        <div class="flex items-center gap-2.5">
                            <button type="button"
                                    @click='openEdit(@json($vg))'
                                    class="inline-flex items-center gap-1 text-[10.5px] font-bold text-amber-600 cursor-pointer">
                                <ion-icon name="create-outline" class="text-xs"></ion-icon>
                                <span>Edit</span>
                            </button>
                            <form action="{{ route('mobile.konten.destroy', $vg['id']) }}" method="POST" onsubmit="return confirm('Hapus laporan video ini?')" class="m-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 text-[10.5px] font-bold text-rose-600 cursor-pointer">
                                    <ion-icon name="trash-outline" class="text-xs"></ion-icon>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl p-8 text-center border border-slate-200/75 shadow-2xs space-y-1.5">
                <div class="w-11 h-11 rounded-xl mx-auto flex items-center justify-center bg-pink-50 text-pink-500">
                    <ion-icon name="videocam-outline" class="text-2xl"></ion-icon>
                </div>
                <h6 class="text-xs font-bold text-slate-800 mb-0">Belum ada laporan video</h6>
                <p class="text-[11px] text-slate-400 mb-0">Tap tombol <strong>+ Lapor Video</strong> untuk mencatat produksi konten.</p>
            </div>
        @endforelse
    </div>

    <!-- Squircle FAB -->
    <button type="button"
            @click="openCreate()"
            class="fixed bottom-20 right-4 z-40 h-11 px-4 rounded-xl text-white text-xs font-bold shadow-lg flex items-center gap-1.5 active:scale-95 transition-transform cursor-pointer"
            style="background-color: {{ $primary }};">
        <ion-icon name="add-outline" class="text-lg"></ion-icon>
        <span>Lapor Video</span>
    </button>

    <!-- Bottom Sheet: Form Lapor Video -->
    <div x-show="showSheet" x-cloak class="fixed inset-0 z-[1050] flex items-end justify-center">
        <div x-show="showSheet"
             x-transition.opacity.duration.200ms
             @click="showSheet = false"
             class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>

        <div x-show="showSheet"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="translate-y-full"
             x-transition:enter-end="translate-y-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="translate-y-0"
             x-transition:leave-end="translate-y-full"
             class="relative z-10 w-full max-w-md bg-white rounded-t-2xl p-4 pb-8 shadow-2xl max-h-[88vh] overflow-y-auto">

            <div class="w-9 h-1 rounded-full bg-slate-200 mx-auto mb-3"></div>

            <div class="flex items-center justify-between mb-3">
                <div>
                    <h6 class="text-sm font-extrabold text-slate-900 mb-0" x-text="editId ? 'Edit Laporan Video' : 'Lapor Produksi Video'"></h6>
                    <p class="text-[11px] text-slate-400 mb-0">Catat konten selesai &amp; talent yang terlibat</p>
                </div>
                <button type="button" @click="showSheet = false" class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center cursor-pointer">
                    <ion-icon name="close-outline" class="text-lg"></ion-icon>
                </button>
            </div>

            <form :action="editId ? (updateUrlBase + '/' + editId) : storeUrl" method="POST" class="space-y-3.5">
                @csrf
                <template x-if="editId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <!-- Kategori Plan -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1.5">Kategori Konten <span class="text-rose-500">*</span></label>
                    <input type="hidden" name="kategori_plan" :value="katPlan">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($kategoriList as $kat)
                            <button type="button" @click="katPlan = '{{ $kat }}'"
                                    :style="katPlan === '{{ $kat }}' ? 'background-color: {{ $primary }}; color: #fff; border-color: {{ $primary }};' : ''"
                                    :class="katPlan === '{{ $kat }}' ? '' : 'bg-slate-50 text-slate-600 border-slate-200'"
                                    class="px-2.5 py-1.5 rounded-lg border text-[11px] font-bold transition cursor-pointer">
                                {{ $kat }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Tanggal -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="text" id="fp-konten-tanggal" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" readonly required
                               placeholder="Pilih tanggal"
                               class="w-full h-10 pl-3 pr-8 text-xs font-semibold text-slate-900 rounded-lg border border-slate-200 bg-white cursor-pointer">
                        <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-slate-400">
                            <ion-icon name="calendar-outline" class="text-sm"></ion-icon>
                        </span>
                    </div>
                </div>

                <!-- Judul & Nama Tas -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Judul Konten <span class="text-rose-500">*</span></label>
                    <input type="text" name="judul" x-model="judulVal" required minlength="3"
                           placeholder="Contoh: POV tas muat laptop 14 inch"
                           class="w-full h-10 px-3 text-xs font-semibold text-slate-900 rounded-lg border border-slate-200 bg-white">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama &amp; Warna Tas <span class="text-[10px] font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" name="nama_tas" x-model="namaTasVal"
                           placeholder="Contoh: Yura (Cream)"
                           class="w-full h-10 px-3 text-xs text-slate-900 rounded-lg border border-slate-200 bg-white">
                </div>

                <!-- Talent Terlibat (Searchable + Selected Pills) -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-semibold text-slate-600">Talent Terlibat</label>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-pink-50" style="color: {{ $primary }};" x-text="selectedTalents.length + ' dipilih'"></span>
                    </div>

                    <!-- Selected Chips -->
                    <div x-show="selectedTalents.length > 0" class="flex flex-wrap gap-1.5 mb-2">
                        <template x-for="tid in selectedTalents" :key="'chip-' + tid">
                            <button type="button" @click="toggleTalent(tid)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold text-white shadow-2xs active:scale-95 transition cursor-pointer"
                                    style="background-color: {{ $primary }};">
                                <span x-text="talentMap[tid]?.nama ?? 'Talent'"></span>
                                <ion-icon name="close-circle" class="text-xs opacity-85"></ion-icon>
                            </button>
                        </template>
                    </div>

                    <!-- Search Box -->
                    <div class="relative mb-2">
                        <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-slate-400">
                            <ion-icon name="search-outline" class="text-sm"></ion-icon>
                        </span>
                        <input type="text" x-model="talentSearch" placeholder="Cari nama atau jabatan talent..."
                               class="w-full h-9 pl-8 pr-8 text-[11.5px] rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none">
                        <button type="button" x-show="talentSearch !== ''" @click="talentSearch = ''"
                                class="absolute inset-y-0 right-2 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                            <ion-icon name="close-circle" class="text-sm"></ion-icon>
                        </button>
                    </div>

                    <!-- Scrollable Talent List -->
                    <div class="rounded-xl border border-slate-200/90 bg-white divide-y divide-slate-100 max-h-40 overflow-y-auto">
                        @foreach($karyawanList as $kl)
                            @php
                                $searchKey = strtolower($kl->nama_lengkap . ' ' . ($kl->jabatan?->nama_jabatan ?? ''));
                            @endphp
                            <button type="button"
                                    x-show="talentSearch.trim() === '' || @js($searchKey).includes(talentSearch.trim().toLowerCase())"
                                    @click="toggleTalent({{ $kl->id }})"
                                    :class="selectedTalents.includes({{ $kl->id }}) ? 'bg-pink-50/60' : 'bg-white hover:bg-slate-50'"
                                    class="w-full px-3 py-2 flex items-center justify-between gap-2 text-left transition cursor-pointer">
                                <div class="min-w-0">
                                    <div class="text-[11.5px] font-bold text-slate-800 truncate">{{ $kl->nama_lengkap }}</div>
                                    @if($kl->jabatan)
                                        <div class="text-[10px] text-slate-400 truncate">{{ $kl->jabatan->nama_jabatan }}</div>
                                    @endif
                                </div>
                                <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 border transition"
                                      :style="selectedTalents.includes({{ $kl->id }}) ? 'background-color: {{ $primary }}; border-color: {{ $primary }}; color: #fff;' : ''"
                                      :class="selectedTalents.includes({{ $kl->id }}) ? '' : 'border-slate-300 text-transparent'">
                                    <ion-icon name="checkmark-outline" class="text-xs"></ion-icon>
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <template x-for="tid in selectedTalents" :key="'tid-' + tid">
                        <input type="hidden" name="karyawan_ids[]" :value="tid">
                    </template>
                </div>

                <!-- Views & Likes -->
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Views</label>
                        <input type="number" inputmode="numeric" name="views" x-model="viewsVal" min="0"
                               class="w-full h-10 px-3 text-xs font-bold text-slate-900 rounded-lg border border-slate-200 bg-white tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Likes</label>
                        <input type="number" inputmode="numeric" name="likes" x-model="likesVal" min="0"
                               class="w-full h-10 px-3 text-xs font-bold text-slate-900 rounded-lg border border-slate-200 bg-white tabular-nums">
                    </div>
                </div>

                <button type="submit"
                        class="w-full h-11 rounded-lg text-white text-xs font-bold active:scale-[0.99] transition cursor-pointer"
                        style="background-color: {{ $primary }};"
                        x-text="editId ? 'Simpan Perubahan' : 'Kirim Laporan Video'">
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('mystyle')
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/flatpickr/flatpickr.css') }}">
<style>
    input[readonly],
    .flatpickr-input {
        caret-color: transparent !important;
    }
    .flatpickr-calendar {
        background: #ffffff !important;
        opacity: 1 !important;
        z-index: 1080 !important;
        width: 300px !important;
        padding: 12px !important;
        border-radius: 16px !important;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.16) !important;
        border: 1px solid #e2e8f0 !important;
        font-family: 'Inter', sans-serif !important;
    }
    .flatpickr-calendar::before,
    .flatpickr-calendar::after {
        display: none !important;
    }
    .flatpickr-months {
        background: linear-gradient(135deg, {{ $primary }}14, {{ $primary }}08) !important;
        border-radius: 10px !important;
        height: 42px !important;
        padding: 0 8px !important;
        margin-bottom: 10px !important;
        position: relative !important;
        display: flex !important;
        align-items: center !important;
    }
    .flatpickr-months .flatpickr-month {
        height: 42px !important;
        flex: 1 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        overflow: visible !important;
        color: #0f172a !important;
    }
    .flatpickr-current-month {
        position: static !important;
        width: auto !important;
        height: auto !important;
        padding: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        color: #0f172a !important;
    }
    .flatpickr-current-month .flatpickr-monthDropdown-months {
        font-weight: 700 !important;
        color: #0f172a !important;
        padding: 2px 4px !important;
        margin: 0 !important;
    }
    .flatpickr-current-month .numInputWrapper { width: 54px !important; }
    .flatpickr-current-month input.cur-year { font-weight: 700 !important; color: #0f172a !important; padding: 0 !important; }
    .flatpickr-months .flatpickr-prev-month,
    .flatpickr-months .flatpickr-next-month {
        position: absolute !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        width: 28px !important;
        height: 28px !important;
        padding: 0 !important;
        border-radius: 8px !important;
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        color: #475569 !important;
    }
    .flatpickr-months .flatpickr-prev-month { left: 7px !important; }
    .flatpickr-months .flatpickr-next-month { right: 7px !important; }
    .flatpickr-months .flatpickr-prev-month svg,
    .flatpickr-months .flatpickr-next-month svg { width: 11px !important; height: 11px !important; }
    .flatpickr-weekdays,
    .flatpickr-days,
    .dayContainer {
        background: #ffffff !important;
        width: 100% !important;
        min-width: 100% !important;
        max-width: 100% !important;
    }
    .flatpickr-weekdays { height: 26px !important; margin-bottom: 4px !important; }
    span.flatpickr-weekday { font-size: 10.5px !important; font-weight: 700 !important; color: #94a3b8 !important; text-transform: uppercase !important; }
    .flatpickr-day {
        border-radius: 10px !important;
        height: 36px !important;
        line-height: 36px !important;
        max-width: 38px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        color: #1e293b !important;
        margin: 1px 0 !important;
        border: 1px solid transparent !important;
    }
    .flatpickr-day.today {
        border: 1.5px solid {{ $primary }} !important;
        background: {{ $primary }}0d !important;
        color: {{ $primary }} !important;
        font-weight: 700 !important;
    }
    .flatpickr-day.selected,
    .flatpickr-day.selected:hover {
        background: {{ $primary }} !important;
        border-color: {{ $primary }} !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        box-shadow: 0 4px 12px {{ $primary }}40 !important;
    }
    .flatpickr-day.prevMonthDay,
    .flatpickr-day.nextMonthDay,
    .flatpickr-day.flatpickr-disabled {
        color: #cbd5e1 !important;
        font-weight: 500 !important;
    }
</style>
@endpush

@push('myscript')
<script src="{{ asset('assets/vendor/libs/flatpickr/flatpickr.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tglInput = document.getElementById('fp-konten-tanggal');
    if (!tglInput || typeof flatpickr === 'undefined') return;
    window._fpKontenTanggal = flatpickr(tglInput, {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd M Y',
        disableMobile: true,
        defaultDate: tglInput.value || 'today'
    });
});
</script>
@endpush
