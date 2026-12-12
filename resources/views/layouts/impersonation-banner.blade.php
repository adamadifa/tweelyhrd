@if(session()->has('impersonator_id'))
    <div class="mb-3 mx-auto w-full rounded-xl bg-amber-50 border border-amber-300/80 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 shadow-2xs text-xs">
        <div class="flex items-center gap-2 text-amber-900 min-w-0">
            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-amber-500 text-white shrink-0 font-bold">!</span>
            <span class="truncate">
                Mode <strong>Login As</strong>: sedang masuk sebagai <strong>{{ auth()->user()->name ?? '-' }}</strong>
                <span class="text-amber-700">({{ auth()->user()?->getRoleNames()->implode(', ') ?: 'Tanpa Role' }})</span>
            </span>
        </div>
        <form action="{{ route('impersonate.leave') }}" method="POST" class="inline-flex m-0 shrink-0">
            @csrf
            <button type="submit"
                    class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] shadow-2xs transition cursor-pointer">
                Kembali ke Akun Asli
            </button>
        </form>
    </div>
@endif
