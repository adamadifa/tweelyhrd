@php
    $flashType = null;
    $flashMsg = null;
    if (session('success')) {
        $flashType = 'success';
        $flashMsg = session('success');
    } elseif (session('error')) {
        $flashType = 'error';
        $flashMsg = session('error');
    } elseif ($errors->any()) {
        $flashType = 'error';
        $flashMsg = $errors->first();
    } elseif (session('warning')) {
        $flashType = 'warning';
        $flashMsg = session('warning');
    } elseif (session('info')) {
        $flashType = 'info';
        $flashMsg = session('info');
    }

    $cfg = match ($flashType) {
        'success' => [
            'icon' => 'checkmark-done-circle',
            'title' => 'Yeay, Berhasil!',
            'ring' => 'border-emerald-200/90',
            'bg' => 'bg-emerald-500',
            'bar' => 'bg-emerald-500',
            'titleColor' => 'text-emerald-800',
        ],
        'error' => [
            'icon' => 'alert-circle',
            'title' => 'Oops, Bentar!',
            'ring' => 'border-rose-200/90',
            'bg' => 'bg-rose-500',
            'bar' => 'bg-rose-500',
            'titleColor' => 'text-rose-800',
        ],
        'warning' => [
            'icon' => 'flash',
            'title' => 'Perhatian Nih!',
            'ring' => 'border-amber-200/90',
            'bg' => 'bg-amber-500',
            'bar' => 'bg-amber-500',
            'titleColor' => 'text-amber-800',
        ],
        default => [
            'icon' => 'sparkles',
            'title' => 'Info Buat Kamu',
            'ring' => 'border-sky-200/90',
            'bg' => 'bg-sky-500',
            'bar' => 'bg-sky-500',
            'titleColor' => 'text-sky-800',
        ],
    };
@endphp

@if($flashMsg)
    <style>
        @keyframes tweelyToastIn {
            0% { opacity: 0; transform: translateY(-18px) scale(0.95); }
            65% { opacity: 1; transform: translateY(3px) scale(1.01); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes tweelyEmojiPop {
            0%, 100% { transform: rotate(0deg) scale(1); }
            25% { transform: rotate(-12deg) scale(1.15); }
            55% { transform: rotate(10deg) scale(1.15); }
        }
        @keyframes tweelyProgress {
            from { width: 100%; }
            to { width: 0%; }
        }
        .tweely-toast-in { animation: tweelyToastIn 0.42s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
        .tweely-emoji-pop { animation: tweelyEmojiPop 0.9s ease-in-out 1; }
        .tweely-progress { animation: tweelyProgress 4.5s linear forwards; }
    </style>

    <div id="tweelyMobileToast"
         onclick="this.style.opacity='0'; this.style.transform='translateY(-12px)'; setTimeout(() => this.remove(), 220);"
         class="fixed top-4 left-1/2 -translate-x-1/2 w-[calc(100%-1.5rem)] max-w-md z-[9999] bg-white/95 backdrop-blur-md rounded-2xl border {{ $cfg['ring'] }} shadow-xl overflow-hidden cursor-pointer transition-all duration-200 tweely-toast-in">
        <div class="p-3.5 flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl {{ $cfg['bg'] }} text-white flex items-center justify-center text-xl shadow-sm shrink-0 tweely-emoji-pop">
                <ion-icon name="{{ $cfg['icon'] }}"></ion-icon>
            </div>
            <div class="min-w-0 flex-1 pt-0.5">
                <div class="text-xs font-black {{ $cfg['titleColor'] }} tracking-tight">{{ $cfg['title'] }}</div>
                <div class="text-[11.5px] font-medium text-slate-600 leading-snug mt-0.5">{{ $flashMsg }}</div>
            </div>
            <span class="text-[10px] font-bold text-slate-400 px-1.5 py-0.5 rounded-md bg-slate-100 shrink-0">Tutup</span>
        </div>
        <div class="h-1 w-full bg-slate-100">
            <div class="h-full {{ $cfg['bar'] }} tweely-progress"></div>
        </div>
    </div>

    <script>
        setTimeout(() => {
            const t = document.getElementById('tweelyMobileToast');
            if (t) {
                t.style.opacity = '0';
                t.style.transform = 'translateY(-12px)';
                setTimeout(() => t.remove(), 250);
            }
        }, 4500);
    </script>
@endif
