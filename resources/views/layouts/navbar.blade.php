@php
    $authUser = auth()->user();
    $fullName = $authUser->name ?? 'Pengguna';
    $userEmail = $authUser->email ?? '-';
    $userRoleText = $authUser?->getRoleNames()->first() ?? 'HRD';
@endphp

<header class="h-[70px] min-h-[70px] bg-white border-b border-slate-200/80 sticky top-0 z-30 shadow-[0_1px_3px_0_rgba(0,0,0,0.02)]">
    <div class="h-full px-4 sm:px-6 flex items-center justify-between gap-2">
        <!-- Left Area -->
        <div class="flex items-center gap-2 sm:gap-4 min-w-0">
            <button @click="mobileSidebarOpen = true" class="lg:hidden text-slate-600 hover:text-slate-800 p-2 rounded-lg hover:bg-slate-100 transition shrink-0" title="Buka Menu">
                <i class="ti ti-menu-2 text-xl"></i>
            </button>

            <button @click="desktopSidebarOpen = !desktopSidebarOpen"
                    type="button"
                    class="hidden lg:flex items-center justify-center w-9 h-9 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition shrink-0 cursor-pointer"
                    :title="desktopSidebarOpen ? 'Sembunyikan Sidebar' : 'Tampilkan Sidebar'">
                <i :class="desktopSidebarOpen ? 'ti-layout-sidebar-left-collapse' : 'ti-layout-sidebar-left-expand'" class="ti text-lg"></i>
            </button>

            <!-- Quick Search Box -->
            <div class="hidden sm:block relative w-64 md:w-80 cursor-pointer" onclick="window.openQuickMenuSearch && window.openQuickMenuSearch()">
                <i class="ti ti-search text-base text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       readonly
                       placeholder="Cari Menu / Akses Cepat..."
                       class="w-full bg-slate-50 hover:bg-slate-100/80 text-xs text-slate-800 placeholder-slate-400 pl-10 pr-20 py-2.5 rounded-xl border border-slate-200/90 focus:outline-none transition cursor-pointer">
                <div class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-slate-400 font-semibold bg-white px-2 py-0.5 rounded-lg border border-slate-200 flex items-center gap-1 pointer-events-none">
                    <span>⌘/Ctrl</span><span>K</span>
                </div>
            </div>
        </div>

        <!-- Right Area -->
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <span class="hidden md:inline-block text-xs font-medium text-slate-500 mr-2">
                {{ now()->translatedFormat('l, d F Y') }}
            </span>

            <button class="hidden sm:flex w-9 h-9 items-center justify-center rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer"
                    title="Full Screen" onclick="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()">
                <i class="ti ti-maximize text-lg"></i>
            </button>

            @can('operasional.izin')
                @php
                    $navPendingIzinCount = \App\Models\IzinPengajuan::where('status', 'pending')->count();
                    $navPendingIzinList = $navPendingIzinCount > 0
                        ? \App\Models\IzinPengajuan::with(['karyawan', 'masterCuti'])
                            ->where('status', 'pending')
                            ->orderByDesc('created_at')
                            ->limit(6)
                            ->get()
                        : collect();
                @endphp
                <div class="relative" x-data="{ notifOpen: false }">
                    <button @click="notifOpen = !notifOpen" type="button"
                            class="relative flex w-9 h-9 items-center justify-center rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer"
                            title="Notifikasi Ajuan Izin">
                        <i class="ti ti-bell text-lg"></i>
                        @if($navPendingIzinCount > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-amber-400 text-slate-950 font-mono-num font-extrabold text-[10px] leading-[18px] text-center shadow-xs ring-2 ring-white">
                                {{ $navPendingIzinCount > 99 ? '99+' : $navPendingIzinCount }}
                            </span>
                        @endif
                    </button>

                    <div x-show="notifOpen" @click.away="notifOpen = false" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="absolute right-0 mt-2 w-[340px] sm:w-[370px] bg-white rounded-2xl shadow-2xl border border-slate-200/90 z-50 overflow-hidden text-xs">
                        <div class="px-4 py-3 bg-gradient-to-r from-slate-50 to-white border-b border-slate-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                                    <i class="ti ti-bell-ringing text-sm"></i>
                                </span>
                                <div>
                                    <div class="font-extrabold text-slate-900 leading-tight">Ajuan Menunggu Approval</div>
                                    <div class="text-[10.5px] text-slate-400">Klik ajuan untuk tinjau &amp; proses</div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono-num font-extrabold {{ $navPendingIzinCount > 0 ? 'bg-amber-400 text-slate-950 shadow-2xs' : 'bg-slate-200 text-slate-600' }}">
                                {{ $navPendingIzinCount }} pending
                            </span>
                        </div>

                        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100/80">
                            @forelse($navPendingIzinList as $ni)
                                @php
                                    $niKar = $ni->karyawan;
                                    $niNama = $niKar?->nama_lengkap ?? '-';
                                    $niInit = collect(explode(' ', trim($niNama)))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'K';
                                    $niKat = $ni->masterCuti?->kategori ?? (in_array($ni->jenis, ['izin', 'sakit', 'cuti'], true) ? $ni->jenis : 'izin');
                                    $niJenisNama = $ni->masterCuti?->nama_cuti ?? ucfirst($ni->jenis);
                                    $niTab = in_array($niKat, ['izin', 'sakit', 'cuti', 'pulang_cepat'], true) ? $niKat : 'semua';
                                    $niBadgeCls = match ($niTab) {
                                        'sakit' => 'bg-rose-50 text-rose-700 border-rose-200/70',
                                        'cuti' => 'bg-indigo-50 text-indigo-700 border-indigo-200/70',
                                        'pulang_cepat' => 'bg-sky-50 text-sky-700 border-sky-200/70',
                                        default => 'bg-amber-50 text-amber-800 border-amber-200/70',
                                    };
                                @endphp
                                <a href="{{ route('izin.index', ['tab' => $niTab, 'status' => 'pending']) }}"
                                   class="flex items-start gap-3 px-4 py-2.5 hover:bg-slate-50/90 transition group">
                                    @if($niKar?->foto)
                                        <img src="{{ asset('storage/' . $niKar->foto) }}" alt="{{ $niNama }}"
                                             class="w-9 h-9 rounded-xl object-cover border border-slate-200 shrink-0 shadow-2xs">
                                    @else
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-extrabold text-[11px] border border-slate-200/80 bg-slate-50 shrink-0 shadow-2xs"
                                             style="color: var(--theme-color-1);">
                                            {{ $niInit }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-slate-900 truncate group-hover:text-slate-950">{{ $niNama }}</span>
                                            <span class="px-1.5 py-0.2 rounded-md border font-bold text-[10px] shrink-0 {{ $niBadgeCls }}">{{ $niJenisNama }}</span>
                                        </div>
                                        @if($ni->alasan)
                                            <div class="text-[11px] text-slate-500 truncate mt-0.5">{{ $ni->alasan }}</div>
                                        @endif
                                        <div class="flex items-center justify-between gap-2 text-[10.5px] text-slate-400 mt-1">
                                            <span class="font-mono-num inline-flex items-center gap-1 text-slate-500 font-semibold">
                                                <i class="ti ti-calendar text-xs text-slate-400"></i>
                                                {{ $ni->tanggal_mulai->format('d/m') }}{{ $ni->tanggal_mulai->ne($ni->tanggal_selesai) ? '–' . $ni->tanggal_selesai->format('d/m') : '' }}
                                            </span>
                                            <span>{{ $ni->created_at?->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="px-4 py-7 text-center text-slate-400">
                                    <div class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-500 mx-auto flex items-center justify-center mb-2">
                                        <i class="ti ti-circle-check text-xl"></i>
                                    </div>
                                    <div class="font-semibold text-slate-600">Semua ajuan sudah diproses</div>
                                    <div class="text-[11px] mt-0.5">Tidak ada ajuan pending saat ini.</div>
                                </div>
                            @endforelse
                        </div>

                        <a href="{{ route('izin.index', ['status' => 'pending']) }}"
                           class="flex items-center justify-center gap-1.5 px-4 py-2.5 font-bold bg-slate-50 hover:bg-slate-100 border-t border-slate-100 transition"
                           style="color: var(--theme-color-1);">
                            <span>Lihat Semua Ajuan Pending</span>
                            <i class="ti ti-arrow-right text-sm"></i>
                        </a>
                    </div>
                </div>
            @endcan

            <!-- Profile Dropdown -->
            <div class="relative" x-data="{ profileOpen: false }">
                <button @click="profileOpen = !profileOpen" type="button"
                        class="flex items-center gap-2.5 pl-2 pr-2.5 py-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <div class="w-8 h-8 rounded-lg text-white flex items-center justify-center font-extrabold text-xs shrink-0"
                         style="background: var(--theme-color-1);">
                        {{ strtoupper(substr($fullName, 0, 1)) }}
                    </div>
                    <div class="hidden sm:block text-left leading-tight">
                        <div class="text-xs font-bold text-slate-800">{{ $fullName }}</div>
                        <div class="text-[10px] font-semibold text-slate-400 uppercase">{{ $userRoleText }}</div>
                    </div>
                    <i class="ti ti-chevron-down text-sm text-slate-400"></i>
                </button>

                <div x-show="profileOpen" @click.away="profileOpen = false" x-cloak
                     class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 overflow-hidden text-xs">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-100">
                        <div class="font-bold text-slate-800 truncate">{{ $fullName }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ $userEmail }}</div>
                    </div>
                    <div class="p-1.5">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-rose-600 hover:bg-rose-50 font-semibold transition cursor-pointer">
                                <i class="ti ti-logout text-base"></i>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
