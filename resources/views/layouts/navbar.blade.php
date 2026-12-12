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
