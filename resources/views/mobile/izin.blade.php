@extends('layouts.mobile.modern')

@section('title', 'Pengajuan Izin & Cuti')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white active:scale-95 transition-all">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@php
    $primary = $t['primary'] ?? '#C2185B';
    $pendingCnt = $izinList->where('status', 'pending')->count();
    $approvedCnt = $izinList->where('status', 'disetujui')->count();
    $rejectedCnt = $izinList->where('status', 'ditolak')->count();

    $cutiItemsJson = $masterCutiList->map(function ($mc) {
        $kat = strtolower((string) ($mc->kategori ?? 'izin'));
        $kode = strtolower((string) ($mc->kode_cuti ?? ''));
        if (str_contains($kode, 'pulang') || str_contains(strtolower($mc->nama_cuti), 'pulang cepat')) {
            $style = ['icon' => 'flash-outline', 'bg' => 'bg-violet-50 text-violet-600 border-violet-200/70', 'desc' => 'Pulang lebih awal setelah absen masuk'];
        } elseif ($kat === 'sakit') {
            $style = ['icon' => 'medkit-outline', 'bg' => 'bg-sky-50 text-sky-600 border-sky-200/70', 'desc' => $mc->wajib_surat_dokter ? 'Disertai surat keterangan dokter' : 'Sakit tanpa surat dokter'];
        } elseif ($kat === 'cuti') {
            $style = ['icon' => 'sunny-outline', 'bg' => 'bg-emerald-50 text-emerald-600 border-emerald-200/70', 'desc' => $mc->kuota_tahunan ? "Kuota {$mc->kuota_tahunan} hari/tahun" : 'Pengajuan cuti resmi'];
        } else {
            $style = ['icon' => 'document-text-outline', 'bg' => 'bg-amber-50 text-amber-600 border-amber-200/70', 'desc' => $mc->potong_gaji ? 'Izin tidak masuk (potong harian)' : 'Izin tidak masuk kerja'];
        }
        return [
            'id' => $mc->id,
            'nama' => $mc->nama_cuti,
            'kode' => $mc->kode_cuti,
            'kategori' => $kat,
            'wajib_dokter' => (bool) $mc->wajib_surat_dokter,
            'icon' => $style['icon'],
            'bg' => $style['bg'],
            'desc' => $style['desc'],
        ];
    })->values();
@endphp

@section('content')
<div class="px-3 pt-3 pb-28 min-h-[82vh]"
     x-data="{
        screen: '{{ $errors->any() ? 'form' : 'list' }}',
        showSheet: false,
        filterStatus: 'all',
        cutiOptions: @js($cutiItemsJson),
        selectedCuti: @js($cutiItemsJson->firstWhere('id', (int) old('master_cuti_id')) ?? $cutiItemsJson->first()),
        durasi: '{{ old('durasi_tipe', 'penuh') }}',
        adaDokter: {{ old('ada_surat_dokter') ? 'true' : 'false' }},
        alasan: @js(old('alasan', '')),
        lampiranName: '',
        lampiranSize: '',
        clientErrors: {},
        submitting: false,
        pickCuti(item) {
            this.selectedCuti = item;
            this.adaDokter = !!item.wajib_dokter;
            this.clientErrors = {};
            this.showSheet = false;
            this.screen = 'form';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        handleFile(e) {
            const file = e.target.files?.[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                this.clientErrors.lampiran = 'Ukuran file maksimal 5 MB.';
                e.target.value = '';
                return;
            }
            this.clientErrors.lampiran = '';
            this.lampiranName = file.name;
            const kb = file.size / 1024;
            this.lampiranSize = kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
        },
        clearFile() {
            this.lampiranName = '';
            this.lampiranSize = '';
            this.clientErrors.lampiran = '';
            if (this.$refs.fileInput) this.$refs.fileInput.value = '';
        },
        validateForm(e) {
            const errs = {};
            const mulai = document.getElementById('fp-mulai')?.value || '';
            const selesai = document.getElementById('fp-selesai')?.value || '';
            if (!this.selectedCuti?.id) {
                errs.master_cuti_id = 'Silakan pilih jenis pengajuan.';
            }
            if (!mulai) {
                errs.tanggal_mulai = 'Tanggal mulai wajib diisi.';
            }
            if (!selesai) {
                errs.tanggal_selesai = 'Tanggal selesai wajib diisi.';
            } else if (mulai && selesai < mulai) {
                errs.tanggal_selesai = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
            }
            if (this.adaDokter && !this.lampiranName) {
                errs.lampiran = 'File surat dokter wajib diunggah jika melampirkan surat.';
            }
            const trimmedAlasan = (this.alasan || '').trim();
            if (!trimmedAlasan) {
                errs.alasan = 'Alasan / keterangan wajib diisi.';
            } else if (trimmedAlasan.length < 5) {
                errs.alasan = 'Alasan / keterangan minimal 5 karakter.';
            }
            this.clientErrors = errs;
            if (Object.keys(errs).length > 0) {
                e.preventDefault();
                return false;
            }
            this.submitting = true;
            return true;
        }
     }">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-2 rounded-xl text-xs font-semibold mb-3 flex items-center gap-2">
            <ion-icon name="checkmark-circle-outline" class="text-base shrink-0"></ion-icon>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold mb-3 flex items-center gap-2">
            <ion-icon name="alert-circle-outline" class="text-base shrink-0"></ion-icon>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold mb-3">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- ==================== SCREEN 1: LIST DAFTAR AJUAN IZIN ==================== -->
    <div x-show="screen === 'list'" x-transition.opacity.duration.150ms class="space-y-3">

        <!-- Modern & Cute Gradient Statistic Card -->
        <div class="rounded-2xl p-4 text-white shadow-md"
             style="background: linear-gradient(135deg, {{ $primary }} 0%, #9D174D 100%);">
            <div class="flex items-center justify-between gap-3 mb-3.5">
                <div>
                    <p class="text-[9.5px] font-bold uppercase tracking-wider text-white/75 mb-0.5">Portal Karyawan</p>
                    <h5 class="text-sm font-extrabold text-white tracking-tight mb-0">Ajuan Izin & Cuti</h5>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-white/15 border border-white/15 text-[10px] font-bold text-white">
                        {{ $izinList->count() }} Total
                    </span>
                    <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/15 flex items-center justify-center shrink-0">
                        <ion-icon name="calendar-outline" class="text-lg text-white"></ion-icon>
                    </div>
                </div>
            </div>
            <div class="rounded-xl bg-white/15 border border-white/15 grid grid-cols-3 divide-x divide-white/20 text-center py-2.5">
                <div class="px-1">
                    <span class="block text-lg font-black text-white leading-tight">{{ $pendingCnt }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Pending</span>
                </div>
                <div class="px-1">
                    <span class="block text-lg font-black text-white leading-tight">{{ $approvedCnt }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Disetujui</span>
                </div>
                <div class="px-1">
                    <span class="block text-lg font-black text-white leading-tight">{{ $rejectedCnt }}</span>
                    <span class="text-[10px] font-semibold text-white/85 block mt-0.5">Ditolak</span>
                </div>
            </div>
        </div>

        <!-- Clean Segmented Filter Tabs -->
        <div class="grid grid-cols-4 gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/60">
            @foreach(['all' => 'Semua', 'pending' => 'Pending', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $stKey => $stLbl)
                <button type="button" @click="filterStatus = '{{ $stKey }}'"
                        :class="filterStatus === '{{ $stKey }}' ? 'bg-white text-slate-900 shadow-2xs font-bold' : 'text-slate-500 font-semibold'"
                        class="py-1.5 rounded-lg text-[11px] transition cursor-pointer text-center">
                    {{ $stLbl }}
                </button>
            @endforeach
        </div>

        <!-- Card List Ajuan -->
        <div class="space-y-2">
            @forelse($izinList as $iz)
                @php
                    $kat = strtolower((string) ($iz->masterCuti->kategori ?? $iz->jenis));
                    $iconName = $kat === 'sakit' ? 'medkit-outline' : ($kat === 'cuti' ? 'sunny-outline' : 'document-text-outline');
                    $iconCls = $kat === 'sakit'
                        ? 'bg-sky-50 text-sky-600 border-sky-200/70'
                        : ($kat === 'cuti' ? 'bg-emerald-50 text-emerald-600 border-emerald-200/70' : 'bg-amber-50 text-amber-600 border-amber-200/70');
                    $stBadge = $iz->status === 'disetujui'
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80'
                        : ($iz->status === 'ditolak' ? 'bg-rose-50 text-rose-700 border-rose-200/80' : 'bg-amber-50 text-amber-700 border-amber-200/80');
                @endphp
                <div x-show="filterStatus === 'all' || filterStatus === '{{ $iz->status }}'"
                     class="bg-white rounded-xl p-3 shadow-2xs border border-slate-200/75 space-y-2 transition active:scale-[0.995]">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0 {{ $iconCls }}">
                                <ion-icon name="{{ $iconName }}" class="text-base"></ion-icon>
                            </div>
                            <div class="min-w-0">
                                <h6 class="text-xs font-extrabold text-slate-900 truncate mb-0.5">
                                    {{ $iz->masterCuti->nama_cuti ?? ucfirst(str_replace('_', ' ', $iz->jenis)) }}
                                </h6>
                                <div class="flex items-center gap-1.5 flex-wrap text-[10.5px] text-slate-500">
                                    <span class="font-medium">
                                        {{ $iz->tanggal_mulai->format('d M Y') }}{{ $iz->tanggal_selesai && $iz->tanggal_selesai->ne($iz->tanggal_mulai) ? ' – ' . $iz->tanggal_selesai->format('d M Y') : '' }}
                                    </span>
                                    <span class="text-slate-300">·</span>
                                    <span class="font-semibold text-slate-700">{{ $iz->durasi_tipe === 'setengah_hari' ? '½ Hari' : '1 Hari' }}</span>
                                    @if($iz->ada_surat_dokter)
                                        @if($iz->lampiran)
                                            <a href="{{ asset('storage/' . $iz->lampiran) }}" target="_blank"
                                               class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded bg-sky-50 text-sky-700 font-semibold text-[9.5px] underline decoration-sky-300">
                                                <ion-icon name="attach-outline" class="text-[11px]"></ion-icon>
                                                Surat Dokter
                                            </a>
                                        @else
                                            <span class="px-1.5 py-0.2 rounded bg-sky-50 text-sky-700 font-semibold text-[9.5px]">Surat Dokter</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border shrink-0 {{ $stBadge }}">
                            {{ ucfirst($iz->status) }}
                        </span>
                    </div>

                    @if($iz->alasan)
                        <div class="text-[11px] text-slate-600 pt-1.5 border-t border-slate-100 leading-relaxed">
                            {{ $iz->alasan }}
                        </div>
                    @endif

                    @if($iz->peringatan_sop)
                        <div class="text-[10.5px] text-rose-600 bg-rose-50/80 border border-rose-100 rounded-lg px-2.5 py-1 font-semibold flex items-start gap-1.5">
                            <ion-icon name="warning-outline" class="text-sm shrink-0 mt-0.5"></ion-icon>
                            <span>{{ $iz->peringatan_sop }}</span>
                        </div>
                    @endif

                    @if($iz->status === 'pending')
                        <div class="pt-2 border-t border-slate-100 flex items-center justify-end">
                            <form action="{{ route('mobile.izin.destroy', $iz->id) }}" method="POST" onsubmit="return confirmCancelIzin(event, this)">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold text-rose-600 bg-rose-50/70 hover:bg-rose-50 border border-rose-200/70 active:scale-95 transition cursor-pointer">
                                    <ion-icon name="close-circle-outline" class="text-xs"></ion-icon>
                                    <span>Batalkan Ajuan</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-xl p-7 text-center border border-slate-200/80 shadow-2xs space-y-1.5">
                    <div class="w-11 h-11 rounded-xl mx-auto flex items-center justify-center bg-slate-100 text-slate-400">
                        <ion-icon name="document-text-outline" class="text-2xl"></ion-icon>
                    </div>
                    <h6 class="text-xs font-bold text-slate-800 mb-0">Belum ada ajuan izin</h6>
                    <p class="text-[11px] text-slate-400 mb-0">Tap tombol <strong>+ Ajukan</strong> di pojok kanan bawah untuk membuat pengajuan.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- ==================== FLOATING ACTION BUTTON (M3 SQUIRCLE) ==================== -->
    <button type="button"
            x-show="screen === 'list'"
            @click="showSheet = true"
            class="fixed bottom-20 right-4 z-40 h-11 px-4 rounded-xl text-white text-xs font-bold shadow-lg flex items-center gap-1.5 active:scale-95 transition-transform cursor-pointer"
            style="background-color: {{ $primary }};">
        <ion-icon name="add-outline" class="text-lg"></ion-icon>
        <span>Ajukan</span>
    </button>

    <!-- ==================== FLUTTER BOTTOM SHEET: PILIH JENIS AJUAN ==================== -->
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
             class="relative z-10 w-full max-w-md bg-white rounded-t-2xl p-4 pb-8 shadow-2xl max-h-[85vh] overflow-y-auto">

            <div class="w-9 h-1 rounded-full bg-slate-200 mx-auto mb-3"></div>

            <div class="flex items-center justify-between mb-3">
                <div>
                    <h6 class="text-sm font-extrabold text-slate-900 mb-0">Pilih Jenis Ajuan</h6>
                    <p class="text-[11px] text-slate-400 mb-0">Pilih kategori izin, sakit, atau cuti</p>
                </div>
                <button type="button" @click="showSheet = false" class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center cursor-pointer">
                    <ion-icon name="close-outline" class="text-lg"></ion-icon>
                </button>
            </div>

            <div class="space-y-2">
                <template x-for="item in cutiOptions" :key="item.id">
                    <button type="button" @click="pickCuti(item)"
                            class="w-full text-left bg-white hover:bg-slate-50 active:scale-[0.99] border border-slate-200/80 rounded-xl p-2.5 flex items-center justify-between gap-3 transition cursor-pointer">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0" :class="item.bg">
                                <ion-icon :name="item.icon" class="text-base"></ion-icon>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate" x-text="item.nama"></div>
                                <div class="text-[10.5px] text-slate-500 truncate" x-text="item.desc"></div>
                            </div>
                        </div>
                        <ion-icon name="chevron-forward-outline" class="text-slate-400 text-sm shrink-0"></ion-icon>
                    </button>
                </template>
            </div>
        </div>
    </div>

    <!-- ==================== SCREEN 2: FORM PENGAJUAN (CLEAN CARD) ==================== -->
    <div x-show="screen === 'form'" x-cloak x-transition.opacity.duration.150ms class="space-y-3">

        <!-- Minimal Top Bar -->
        <div class="flex items-center justify-between px-0.5">
            <button type="button" @click="screen = 'list'"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 active:scale-95 transition cursor-pointer">
                <ion-icon name="arrow-back-outline" class="text-base"></ion-icon>
                <span>Daftar Ajuan</span>
            </button>
            <button type="button" @click="showSheet = true"
                    class="text-xs font-semibold cursor-pointer" style="color: {{ $primary }};">
                Ganti Jenis
            </button>
        </div>

        <!-- Card Wrapper (Subtle Rounded-XL) -->
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-2xs overflow-hidden">

            <!-- Selected Category Strip -->
            <div class="px-4 py-3 border-b border-slate-100 flex items-center gap-3 bg-slate-50/60" x-show="selectedCuti">
                <div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0" :class="selectedCuti?.bg">
                    <ion-icon :name="selectedCuti?.icon || 'document-text-outline'" class="text-base"></ion-icon>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-slate-900 truncate" x-text="selectedCuti?.nama"></div>
                    <div class="text-[11px] text-slate-500 truncate" x-text="selectedCuti?.desc"></div>
                </div>
            </div>

            <!-- Clean Form -->
            <form action="{{ route('mobile.izin.store') }}" method="POST" enctype="multipart/form-data"
                  @submit="validateForm($event)" novalidate
                  class="p-4 space-y-4">
            @csrf
            <input type="hidden" name="master_cuti_id" :value="selectedCuti ? selectedCuti.id : ''">

            <!-- 1. Periode Tanggal -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1.5">Tanggal Mulai <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="text" id="fp-mulai" name="tanggal_mulai"
                               value="{{ old('tanggal_mulai', date('Y-m-d')) }}"
                               class="w-full h-10.5 pl-3 pr-8 text-xs font-semibold text-slate-900 rounded-lg border border-slate-200 bg-white focus:border-slate-400 focus:outline-none cursor-pointer"
                               readonly required>
                        <ion-icon name="calendar-outline" class="text-sm text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></ion-icon>
                    </div>
                    <p x-show="clientErrors.tanggal_mulai" x-text="clientErrors.tanggal_mulai" class="text-[10.5px] font-medium text-rose-600 mt-1 mb-0"></p>
                    @error('tanggal_mulai')
                        <p class="text-[10.5px] font-medium text-rose-600 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1.5">Tanggal Selesai <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input type="text" id="fp-selesai" name="tanggal_selesai"
                               value="{{ old('tanggal_selesai', date('Y-m-d')) }}"
                               class="w-full h-10.5 pl-3 pr-8 text-xs font-semibold text-slate-900 rounded-lg border border-slate-200 bg-white focus:border-slate-400 focus:outline-none cursor-pointer"
                               readonly required>
                        <ion-icon name="calendar-outline" class="text-sm text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></ion-icon>
                    </div>
                    <p x-show="clientErrors.tanggal_selesai" x-text="clientErrors.tanggal_selesai" class="text-[10.5px] font-medium text-rose-600 mt-1 mb-0"></p>
                    @error('tanggal_selesai')
                        <p class="text-[10.5px] font-medium text-rose-600 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- 2. Durasi -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1.5">Durasi</label>
                <input type="hidden" name="durasi_tipe" :value="durasi">
                <div class="grid grid-cols-2 gap-1 p-1 rounded-lg bg-slate-100">
                    <button type="button" @click="durasi = 'penuh'"
                            :class="durasi === 'penuh' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-500 font-medium'"
                            class="h-9 rounded-md text-xs transition cursor-pointer">
                        1 Hari Penuh
                    </button>
                    <button type="button" @click="durasi = 'setengah_hari'"
                            :class="durasi === 'setengah_hari' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-500 font-medium'"
                            class="h-9 rounded-md text-xs transition cursor-pointer">
                        ½ Hari Kerja
                    </button>
                </div>
            </div>

            <!-- 3. Surat Dokter + Upload Lampiran -->
            <div class="pt-1 border-t border-slate-100 space-y-3">
                <div class="flex items-center justify-between gap-3 pt-3">
                    <div>
                        <div class="text-xs font-semibold text-slate-800">Lampiran Surat Dokter</div>
                        <div class="text-[11px] text-slate-400" x-text="selectedCuti?.wajib_dokter ? 'Wajib / disarankan untuk kategori ini' : 'Aktifkan jika melampirkan surat'"></div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer mb-0 shrink-0">
                        <input type="checkbox" name="ada_surat_dokter" value="1" x-model="adaDokter" class="sr-only">
                        <div class="w-10 h-5.5 rounded-full transition-colors duration-200 flex items-center px-0.5"
                             :class="adaDokter ? 'bg-emerald-500' : 'bg-slate-300'">
                            <div class="w-4.5 h-4.5 rounded-full bg-white shadow-xs transition-transform duration-200"
                                 :class="adaDokter ? 'translate-x-4.5' : 'translate-x-0'"></div>
                        </div>
                    </label>
                </div>

                <!-- Expandable Upload Area -->
                <div x-show="adaDokter" x-transition.opacity.duration.150ms>
                    <input type="file" name="lampiran" accept="image/*,.pdf" x-ref="fileInput" @change="handleFile($event)" class="hidden">

                    <button type="button" x-show="!lampiranName" @click="$refs.fileInput.click()"
                            class="w-full rounded-lg border border-dashed border-slate-300 bg-slate-50/70 hover:bg-slate-50 p-3 flex items-center gap-3 text-left transition cursor-pointer">
                        <div class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-600 flex items-center justify-center shrink-0">
                            <ion-icon name="cloud-upload-outline" class="text-base"></ion-icon>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-semibold text-slate-800">Pilih File Lampiran</div>
                            <div class="text-[10.5px] text-slate-400">JPG, PNG, atau PDF (Maks. 5 MB)</div>
                        </div>
                        <ion-icon name="chevron-forward-outline" class="text-slate-400 text-sm shrink-0"></ion-icon>
                    </button>

                    <div x-show="lampiranName"
                         class="w-full rounded-lg border border-slate-200 bg-slate-50 p-2.5 flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-slate-800 text-white flex items-center justify-center shrink-0">
                                <ion-icon name="document-attach-outline" class="text-base"></ion-icon>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-slate-800 truncate" x-text="lampiranName"></div>
                                <div class="text-[10.5px] text-slate-400" x-text="lampiranSize"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" @click="$refs.fileInput.click()"
                                    class="px-2.5 py-1 rounded-md text-[10.5px] font-semibold bg-white border border-slate-200 text-slate-700 cursor-pointer">
                                Ganti
                            </button>
                            <button type="button" @click="clearFile()"
                                    class="w-7 h-7 rounded-md bg-white border border-slate-200 text-rose-600 flex items-center justify-center cursor-pointer">
                                <ion-icon name="trash-outline" class="text-xs"></ion-icon>
                            </button>
                        </div>
                    </div>

                    <p x-show="clientErrors.lampiran" x-text="clientErrors.lampiran" class="text-[10.5px] font-medium text-rose-600 mt-1.5 mb-0"></p>
                    @error('lampiran')
                        <p class="text-[10.5px] font-medium text-rose-600 mt-1.5 mb-0">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- 4. Alasan / Keterangan -->
            <div class="pt-1 border-t border-slate-100">
                <label class="block text-[11px] font-semibold text-slate-600 mb-1.5 pt-3">
                    Alasan / Keterangan <span class="text-rose-500">*</span>
                </label>
                <textarea name="alasan" rows="3" x-model="alasan" @input="clientErrors.alasan = ''" required minlength="5" maxlength="500"
                          :class="clientErrors.alasan ? 'border-rose-400 focus:border-rose-500' : 'border-slate-200 focus:border-slate-400'"
                          class="w-full p-3 text-xs text-slate-900 rounded-lg border bg-white focus:outline-none leading-relaxed"
                          placeholder="Tuliskan alasan singkat dan jelas (minimal 5 karakter)...">{{ old('alasan') }}</textarea>
                <div class="flex items-center justify-between mt-1">
                    <div>
                        <p x-show="clientErrors.alasan" x-text="clientErrors.alasan" class="text-[10.5px] font-medium text-rose-600 mb-0"></p>
                        @error('alasan')
                            <p class="text-[10.5px] font-medium text-rose-600 mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                    <span class="text-[10px] text-slate-400 ml-auto" x-text="(alasan || '').length + '/500'"></span>
                </div>
            </div>

            <!-- Submit -->
            <div class="pt-1">
                <button type="submit" :disabled="submitting"
                        class="w-full h-11 rounded-lg text-white text-xs font-bold active:scale-[0.99] transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60"
                        style="background-color: {{ $primary }};">
                    <span x-text="submitting ? 'Mengirim...' : 'Kirim Pengajuan'"></span>
                </button>
            </div>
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
        z-index: 1060 !important;
        width: 300px !important;
        padding: 12px !important;
        border-radius: 16px !important;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.14) !important;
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
    .flatpickr-current-month .numInputWrapper {
        width: 54px !important;
    }
    .flatpickr-current-month input.cur-year {
        font-weight: 700 !important;
        color: #0f172a !important;
        padding: 0 !important;
    }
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
    .flatpickr-months .flatpickr-prev-month:hover,
    .flatpickr-months .flatpickr-next-month:hover {
        color: {{ $primary }} !important;
        border-color: {{ $primary }}55 !important;
    }
    .flatpickr-months .flatpickr-prev-month svg,
    .flatpickr-months .flatpickr-next-month svg {
        width: 11px !important;
        height: 11px !important;
    }
    .flatpickr-weekdays,
    .flatpickr-days,
    .dayContainer {
        background: #ffffff !important;
        width: 100% !important;
        min-width: 100% !important;
        max-width: 100% !important;
    }
    .flatpickr-weekdays {
        height: 26px !important;
        margin-bottom: 4px !important;
    }
    span.flatpickr-weekday {
        font-size: 10.5px !important;
        font-weight: 700 !important;
        color: #94a3b8 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.03em !important;
    }
    .flatpickr-day {
        border-radius: 10px !important;
        height: 36px !important;
        line-height: 36px !important;
        max-width: 38px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        color: #1e293b !important;
        margin: 1px 0 !important;
        transition: all 0.15s ease !important;
        border: 1px solid transparent !important;
    }
    .flatpickr-day:hover {
        background: {{ $primary }}14 !important;
        border-color: transparent !important;
        color: {{ $primary }} !important;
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
    const selesaiInput = document.getElementById('fp-selesai');
    const mulaiInput = document.getElementById('fp-mulai');
    if (!mulaiInput || !selesaiInput || typeof flatpickr === 'undefined') return;

    const fpSelesai = flatpickr(selesaiInput, {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd M Y',
        disableMobile: true,
        minDate: mulaiInput.value || 'today'
    });

    flatpickr(mulaiInput, {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd M Y',
        disableMobile: true,
        onChange: function (selectedDates, dateStr) {
            if (!dateStr) return;
            fpSelesai.set('minDate', dateStr);
            if (!selesaiInput.value || selesaiInput.value < dateStr) {
                fpSelesai.setDate(dateStr, true);
            }
        }
    });
});

function confirmCancelIzin(event, form) {
    event.preventDefault();
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Batalkan Pengajuan?',
            text: 'Ajuan izin yang dibatalkan akan dihapus dari daftar.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Batalkan',
            cancelButtonText: 'Tutup',
            reverseButtons: true
        }).then((res) => {
            if (res.isConfirmed) form.submit();
        });
        return false;
    }
    if (confirm('Batalkan pengajuan ini?')) {
        form.submit();
    }
    return false;
}
</script>
@endpush
