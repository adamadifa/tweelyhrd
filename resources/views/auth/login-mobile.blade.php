<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <meta name="theme-color" content="{{ $general_setting->theme_color_1 ?? '#C2185B' }}">
    <title>Masuk | Tweely HRD</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] } } }
        }
    </script>
</head>

@php
    $tc1 = $general_setting->theme_color_1 ?? '#C2185B';
    $tc2 = $general_setting->theme_color_2 ?? '#880E4F';
@endphp

<body class="min-h-screen bg-white font-sans antialiased flex flex-col" x-data="{ showPass: false, submitting: false }">

    <!-- Top Brand Hero -->
    <div class="px-5 pt-10 pb-12 text-white relative overflow-hidden shrink-0"
         style="background: linear-gradient(135deg, {{ $tc1 }} 0%, {{ $tc2 }} 100%);">
        <div class="max-w-md mx-auto flex items-center gap-3.5 relative z-10">
            <div class="w-12 h-12 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0 overflow-hidden">
                <img src="{{ !empty($general_setting?->logo) ? asset('storage/' . $general_setting->logo) : asset('logo.png') }}" alt="Logo" class="w-10 h-10 object-contain">
            </div>
            <div>
                <h1 class="text-lg font-extrabold tracking-tight text-white leading-tight">Tweely HRD</h1>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-white/80 mt-0.5">CV Tweely Jaya Group</p>
            </div>
        </div>
        <div class="max-w-md mx-auto mt-5 relative z-10">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/15 border border-white/15 text-[11px] font-semibold text-white/95">
                <ion-icon name="shield-checkmark-outline" class="text-xs"></ion-icon>
                <span>Portal Absensi, KPI &amp; Slip Gaji</span>
            </span>
        </div>
    </div>

    <!-- Form Sheet -->
    <main class="flex-1 bg-white rounded-t-3xl -mt-5 px-5 pt-6 pb-8 relative z-20 flex flex-col justify-between">
        <div class="w-full max-w-md mx-auto space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">Selamat Datang</h2>
                <p class="text-xs text-slate-500 mt-0.5">Masuk dengan akun karyawan atau manajemen Anda</p>
            </div>

            @if(session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 flex items-center gap-2">
                    <ion-icon name="checkmark-circle-outline" class="text-base shrink-0"></ion-icon>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-semibold text-rose-700 flex items-center gap-2">
                    <ion-icon name="alert-circle-outline" class="text-base shrink-0"></ion-icon>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" @submit="submitting = true" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Email</label>
                    <div class="relative">
                        <ion-icon name="mail-outline" class="text-base text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></ion-icon>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                               autocomplete="email" inputmode="email"
                               placeholder="nama@tweely.id"
                               class="w-full h-12 pl-10 pr-4 text-sm font-medium text-slate-900 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-slate-400 focus:outline-none transition">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <ion-icon name="lock-closed-outline" class="text-base text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></ion-icon>
                        <input :type="showPass ? 'text' : 'password'" id="password" name="password" required
                               autocomplete="current-password"
                               placeholder="Masukkan password"
                               class="w-full h-12 pl-10 pr-11 text-sm font-medium text-slate-900 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-slate-400 focus:outline-none transition">
                        <button type="button" @click="showPass = !showPass"
                                class="w-9 h-9 rounded-lg text-slate-400 hover:text-slate-600 flex items-center justify-center absolute right-1.5 top-1/2 -translate-y-1/2 cursor-pointer">
                            <ion-icon :name="showPass ? 'eye-off-outline' : 'eye-outline'" class="text-lg"></ion-icon>
                        </button>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer pt-0.5">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                    <span>Ingat sesi saya</span>
                </label>

                <button type="submit" :disabled="submitting"
                        class="w-full h-12 rounded-xl text-white font-bold text-sm shadow-md active:scale-[0.99] transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60"
                        style="background: linear-gradient(135deg, {{ $tc1 }} 0%, {{ $tc2 }} 100%);">
                    <span x-text="submitting ? 'Memproses...' : 'Masuk'"></span>
                    <ion-icon name="arrow-forward-outline" class="text-base" x-show="!submitting"></ion-icon>
                </button>
            </form>
        </div>

        <footer class="w-full max-w-md mx-auto pt-8 text-center text-[11px] text-slate-400">
            &copy; {{ date('Y') }} CV Tweely Jaya Group &bull; Tweely HRD
        </footer>
    </main>

</body>
</html>
