@php
    $authUser = auth()->user();
    $fullName = $authUser->name ?? 'Pengguna';
    $userRoleText = $authUser?->getRoleNames()->first() ?? 'HRD';
    $tc1 = $general_setting->theme_color_1 ?? '#C2185B';
    $tc2 = $general_setting->theme_color_2 ?? '#880E4F';

    $isDashboardActive = request()->routeIs('dashboard');
    $isMasterOpen = request()->is('master/*');
    $isHostOpen = request()->is('operasional/host-live/*');
    $isPengaturanActive = request()->routeIs('pengaturan.*');
@endphp

<!-- Mobile Backdrop -->
<div x-show="mobileSidebarOpen"
     x-transition:enter="transition-opacity ease-linear duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     @click="mobileSidebarOpen = false"
     class="fixed inset-0 bg-slate-900/40 z-40 lg:hidden" x-cloak>
</div>

<!-- Sidebar Container (V2 Exact Match) -->
<aside id="v2Sidebar"
       :class="{
           'translate-x-0 !visible': mobileSidebarOpen,
           '-translate-x-full lg:translate-x-0': !mobileSidebarOpen,
           'lg:ml-0': desktopSidebarOpen,
           'lg:-ml-64': !desktopSidebarOpen
       }"
       class="fixed lg:static inset-y-0 left-0 z-50 w-64 h-screen max-h-screen border-r border-white/10 flex flex-col flex-shrink-0 transition-all duration-300 ease-in-out shadow-xl select-none relative overflow-hidden -translate-x-full lg:translate-x-0"
       style="background: linear-gradient(180deg, {{ $tc1 }} 0%, {{ $tc2 }} 100%); color: #ffffff;">

    <div class="pointer-events-none absolute -top-24 -left-24 w-64 h-64 rounded-full bg-white/[0.06] blur-3xl"></div>
    <div class="pointer-events-none absolute bottom-0 right-0 w-48 h-48 rounded-full bg-black/10 blur-2xl"></div>

    <!-- Top Fixed Logo & Header Box -->
    <div class="h-[70px] min-h-[70px] flex items-center justify-between px-5 flex-shrink-0 relative z-10 border-b border-white/[0.08]">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 overflow-hidden">
                <img src="{{ !empty($general_setting?->logo) ? asset('storage/' . $general_setting->logo) : asset('logo.png') }}" alt="Logo" class="w-9 h-9 object-contain rounded-lg">
            </div>
            <div class="flex flex-col min-w-0">
                <span class="font-extrabold text-[15px] text-white tracking-tight leading-tight truncate">
                    {{ $general_setting->nama_aplikasi ?? 'Tweely HRD' }}
                </span>
                <span class="text-[9.5px] font-semibold text-white/65 tracking-wider truncate leading-tight uppercase mt-0.5">
                    {{ $general_setting->nama_perusahaan ?? 'CV Tweely Jaya Group' }}
                </span>
            </div>
        </a>
        <button class="text-white/60 hover:text-white p-1.5 rounded-lg lg:hidden" @click="mobileSidebarOpen = false">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>

    <style>
        aside, aside * { scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, 0.2) transparent; }
        aside::-webkit-scrollbar, aside *::-webkit-scrollbar { width: 4px; }
        aside::-webkit-scrollbar-track, aside *::-webkit-scrollbar-track { background: transparent; }
        aside::-webkit-scrollbar-thumb, aside *::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 4px; }
        aside::-webkit-scrollbar-thumb:hover, aside *::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.35); }
        .sidebar-tree-container { position: relative; margin-left: 1.15rem; padding-left: 1rem; margin-top: 0.1rem; margin-bottom: 0.2rem; }
        .sidebar-tree-container::before { content: ''; position: absolute; left: 0; top: 0; bottom: 13px; width: 1px; background-color: rgba(255, 255, 255, 0.25); }
        .sidebar-tree-branch { position: relative; display: flex; align-items: center; min-height: 26px; }
        .sidebar-tree-branch::before { content: ''; position: absolute; left: -1rem; top: 0; height: 13px; width: 14px; border-left: 1px solid rgba(255, 255, 255, 0.25); border-bottom: 1px solid rgba(255, 255, 255, 0.25); border-bottom-left-radius: 6px; pointer-events: none; }
    </style>

    <!-- Menu Navigation Section -->
    <div id="sidebarNavContainer" class="flex-1 min-h-0 overflow-y-auto px-3 py-2.5 space-y-3 relative z-10">

        <!-- Minimalist Clean User Info -->
        <div class="px-2.5 py-2 rounded-xl bg-white/[0.06] border border-white/10 flex items-center justify-between gap-2.5 hover:bg-white/[0.09] transition-colors">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <div class="relative shrink-0">
                    <div class="w-9 h-9 rounded-lg overflow-hidden bg-white/15 border border-white/20 shadow-xs flex items-center justify-center font-extrabold text-xs text-white">
                        <span class="text-xs font-black">{{ strtoupper(substr($fullName, 0, 1)) }}</span>
                    </div>
                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 bg-emerald-400 border-2 rounded-full" style="border-color: {{ $tc1 }};"></span>
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="text-[12.5px] font-bold text-white truncate leading-tight">{{ $fullName }}</h4>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="inline-flex items-center px-1.5 py-0.2 rounded bg-white/15 text-white/90 font-bold text-[8.5px] uppercase tracking-wider">
                            {{ $userRoleText }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Elegant Gradient Divider -->
        <div class="h-px bg-gradient-to-r from-transparent via-white/20 to-transparent mx-2"></div>

        <!-- MENU UTAMA -->
        @can('dashboard.view')
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-white/50 px-2 block mb-1">
                MENU UTAMA
            </span>
            <div class="space-y-0.5">
                <a href="{{ route('dashboard') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ $isDashboardActive ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="layout-grid" class="w-4 h-4 {{ $isDashboardActive ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Dashboard</span>
                    </div>
                </a>
            </div>
        </div>
        @endcan

        <!-- DATA MASTER -->
        @canany(['master.karyawan', 'master.divisi', 'master.jabatan', 'master.kategori_sop', 'master.cabang', 'master.host_shift', 'master.platform', 'master.kalender'])
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-white/50 px-2 block mb-1">
                DATA MASTER
            </span>
            <div x-data="{ open: {{ $isMasterOpen ? 'true' : 'false' }} }" class="space-y-0.5">
                <button @click="open = !open"
                        type="button"
                        :class="open ? 'bg-white/15 text-white font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold'"
                        class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 group cursor-pointer">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="database" class="w-4 h-4 text-white/70 group-hover:text-white"></i>
                        <span>Data Master</span>
                    </div>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-white/60 transition-transform duration-200" :class="open ? 'rotate-180 text-white' : 'text-white/60'"></i>
                </button>
                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="sidebar-tree-container space-y-0.5">
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('karyawan.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('karyawan.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Karyawan</span>
                            @if(request()->routeIs('karyawan.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('divisi.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('divisi.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Divisi</span>
                            @if(request()->routeIs('divisi.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('jabatan.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('jabatan.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Jabatan</span>
                            @if(request()->routeIs('jabatan.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('kategori-sop.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('kategori-sop.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Kategori Kerja</span>
                            @if(request()->routeIs('kategori-sop.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('cabang.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('cabang.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Cabang &amp; Lokasi</span>
                            @if(request()->routeIs('cabang.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('jam-kerja.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('jam-kerja.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Jam Kerja (Shift)</span>
                            @if(request()->routeIs('jam-kerja.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('host-shifts.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('host-shifts.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Shift &amp; Tarif Host Live</span>
                            @if(request()->routeIs('host-shifts.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('platforms.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('platforms.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Platform Live</span>
                            @if(request()->routeIs('platforms.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                    <div class="sidebar-tree-branch">
                        <a href="{{ route('kalender.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('kalender.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                            <span>Kalender &amp; Hari Larangan</span>
                            @if(request()->routeIs('kalender.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endcanany

        <!-- OPERASIONAL & ABSENSI -->
        @canany(['operasional.presensi', 'operasional.jadwal_kerja', 'operasional.host_live', 'operasional.izin'])
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-white/50 px-2 block mb-1">
                OPERASIONAL &amp; ABSENSI
            </span>
            <div class="space-y-0.5">
                @can('operasional.presensi')
                <a href="{{ route('presensi.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('presensi.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="fingerprint" class="w-4 h-4 {{ request()->routeIs('presensi.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Absensi Kantor &amp; CC</span>
                    </div>
                </a>
                @endcan
                @can('operasional.jadwal_kerja')
                <a href="{{ route('jadwal-kerja.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('jadwal-kerja.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="calendar-range" class="w-4 h-4 {{ request()->routeIs('jadwal-kerja.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Jadwal Kerja Karyawan</span>
                    </div>
                </a>
                @endcan

                @can('operasional.host_live')
                <div x-data="{ open: {{ $isHostOpen ? 'true' : 'false' }} }" class="space-y-0.5">
                    <button @click="open = !open"
                            type="button"
                            :class="open ? 'bg-white/15 text-white font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold'"
                            class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 group cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="radio" class="w-4 h-4 text-white/70 group-hover:text-white"></i>
                            <span>Host Live (6 Shift)</span>
                        </div>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-white/60 transition-transform duration-200" :class="open ? 'rotate-180 text-white' : 'text-white/60'"></i>
                    </button>
                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="sidebar-tree-container space-y-0.5">
                        <div class="sidebar-tree-branch">
                            <a href="{{ route('host-live.jadwal') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('host-live.jadwal') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                                <span>Jadwal 6 Shift</span>
                                @if(request()->routeIs('host-live.jadwal'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                            </a>
                        </div>
                        <div class="sidebar-tree-branch">
                            <a href="{{ route('host-live.sesi') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('host-live.sesi') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                                <span>Sesi &amp; Upah Live</span>
                                @if(request()->routeIs('host-live.sesi'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                            </a>
                        </div>
                        <div class="sidebar-tree-branch">
                            <a href="{{ route('host-live.laporan.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('host-live.laporan.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                                <span>Laporan Penjualan &amp; Tap</span>
                                @if(request()->routeIs('host-live.laporan.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                            </a>
                        </div>
                    </div>
                </div>
                <a href="{{ route('konten.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('konten.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="sparkles" class="w-4 h-4 {{ request()->routeIs('konten.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Konten &amp; Bonus Video</span>
                    </div>
                    @if(request()->routeIs('konten.*'))<i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/80"></i>@endif
                </a>
                @endcan

                @can('operasional.izin')
                @php $pendingIzinSidebarCount = \App\Models\IzinPengajuan::where('status', 'pending')->count(); @endphp
                <a href="{{ route('izin.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('izin.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="calendar-off" class="w-4 h-4 {{ request()->routeIs('izin.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Izin, Sakit &amp; Cuti</span>
                    </div>
                    @if($pendingIzinSidebarCount > 0)
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono-num font-extrabold bg-amber-400 text-slate-950 shadow-2xs">
                            {{ $pendingIzinSidebarCount }}
                        </span>
                    @endif
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        <!-- EVALUASI & PENGGAJIAN -->
        @canany(['operasional.poin', 'operasional.pinjaman', 'kpi.template', 'kpi.penilaian', 'payroll.view'])
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-white/50 px-2 block mb-1">
                EVALUASI &amp; PENGGAJIAN
            </span>
            <div class="space-y-0.5">
                @can('operasional.poin')
                <a href="{{ route('poin.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('poin.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="alert-triangle" class="w-4 h-4 {{ request()->routeIs('poin.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Poin &amp; Denda</span>
                    </div>
                </a>
                @endcan

                <a href="{{ route('pinjaman.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('pinjaman.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="wallet" class="w-4 h-4 {{ request()->routeIs('pinjaman.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Pinjaman / Kasbon</span>
                    </div>
                </a>

                <div x-data="{ open: {{ request()->routeIs('kpi.*') ? 'true' : 'false' }} }" class="space-y-0.5">
                    <button @click="open = !open"
                            type="button"
                            :class="open ? 'bg-white/15 text-white font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold'"
                            class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 group cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="bar-chart-3" class="w-4 h-4 text-white/70 group-hover:text-white"></i>
                            <span>KPI Karyawan</span>
                        </div>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-white/60 transition-transform duration-200" :class="open ? 'rotate-180 text-white' : 'text-white/60'"></i>
                    </button>
                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="sidebar-tree-container space-y-0.5">
                        <div class="sidebar-tree-branch">
                            <a href="{{ route('kpi.templates.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('kpi.templates.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                                <span>Template 20 Jabatan</span>
                            </a>
                        </div>
                        <div class="sidebar-tree-branch">
                            <a href="{{ route('kpi.penilaian.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('kpi.penilaian.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                                <span>Penilaian Bulanan</span>
                            </a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('payroll.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('payroll.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4 {{ request()->routeIs('payroll.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Payroll &amp; Slip Gaji</span>
                    </div>
                </a>
            </div>
        </div>
        @endcanany

        <!-- LAPORAN -->
        @canany(['laporan.presensi_reguler', 'laporan.presensi_host'])
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-white/50 px-2 block mb-1">
                LAPORAN
            </span>
            <div class="space-y-0.5">
                @can('laporan.presensi_reguler')
                <a href="{{ route('laporan.presensi') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('laporan.presensi') || request()->routeIs('laporan.presensi.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="clipboard-list" class="w-4 h-4 {{ request()->routeIs('laporan.presensi') || request()->routeIs('laporan.presensi.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Presensi Staff &amp; CC</span>
                    </div>
                </a>
                @endcan
                @can('laporan.presensi_host')
                <a href="{{ route('laporan.presensi-host') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('laporan.presensi-host*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="file-bar-chart" class="w-4 h-4 {{ request()->routeIs('laporan.presensi-host*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Presensi Host Live</span>
                    </div>
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        <!-- PENGATURAN -->
        @canany(['pengaturan.perusahaan', 'pengaturan.aturan', 'users.view', 'roles.view', 'permissions.manage'])
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-white/50 px-2 block mb-1">
                PENGATURAN
            </span>
            <div class="space-y-0.5">
                @can('pengaturan.perusahaan')
                <a href="{{ route('pengaturan.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('pengaturan.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="settings" class="w-4 h-4 {{ request()->routeIs('pengaturan.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Pengaturan Perusahaan</span>
                    </div>
                </a>
                @endcan
                @can('pengaturan.aturan')
                <a href="{{ route('aturan.index') }}"
                   class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 {{ request()->routeIs('aturan.*') ? 'bg-white/20 text-white font-bold shadow-xs' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold' }} group">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="sliders-horizontal" class="w-4 h-4 {{ request()->routeIs('aturan.*') ? 'text-white' : 'text-white/70 group-hover:text-white' }}"></i>
                        <span>Aturan Dinamis (SOP)</span>
                    </div>
                </a>
                @endcan
                @canany(['users.view', 'roles.view', 'permissions.manage'])
                    <div x-data="{ open: {{ request()->routeIs('users.*', 'roles.*', 'permissions.*') ? 'true' : 'false' }} }" class="space-y-0.5">
                        <button @click="open = !open"
                                type="button"
                                :class="open ? 'bg-white/15 text-white font-bold' : 'text-white/80 hover:bg-white/10 hover:text-white font-semibold'"
                                class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[13px] transition duration-150 group cursor-pointer">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="shield-check" class="w-4 h-4 text-white/70 group-hover:text-white"></i>
                                <span>Users &amp; Role Akses</span>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-white/60 transition-transform duration-200" :class="open ? 'rotate-180 text-white' : 'text-white/60'"></i>
                        </button>
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="sidebar-tree-container space-y-0.5">
                            @can('users.view')
                                <div class="sidebar-tree-branch">
                                    <a href="{{ route('users.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('users.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                                        <span>Users</span>
                                    </a>
                                </div>
                            @endcan
                            @can('roles.view')
                                <div class="sidebar-tree-branch">
                                    <a href="{{ route('roles.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('roles.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                                        <span>Data Role</span>
                                    </a>
                                </div>
                            @endcan
                            @can('permissions.manage')
                                <div class="sidebar-tree-branch">
                                    <a href="{{ route('permissions.index') }}" class="w-full flex items-center justify-between px-2.5 py-1 text-xs rounded-lg transition duration-150 {{ request()->routeIs('permissions.*') ? 'bg-white/20 text-white font-bold' : 'text-white/75 hover:text-white hover:bg-white/10 font-semibold' }}">
                                        <span>Master Permission</span>
                                    </a>
                                </div>
                            @endcan
                        </div>
                    </div>
                @endcanany
            </div>
        </div>
        @endcanany

    </div>
</aside>
