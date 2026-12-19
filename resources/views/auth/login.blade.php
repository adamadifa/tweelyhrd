<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login Portal | Tweely HRD</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="{{ asset('/assets/vendor/fonts/tabler-icons.css') }}" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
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

<body class="h-full font-sans antialiased text-white flex flex-col justify-between min-h-screen relative overflow-x-hidden"
      style="background-color: {{ $tc1 }};">

    <!-- Gradient Background + Faint Image Mask (V2 Style) -->
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden"
         style="background: linear-gradient(135deg, {{ $tc1 }} 0%, {{ $tc2 }} 100%);">
        @if(file_exists(public_path('assets/login/images/bg-login-v2.jpg')))
            <img src="{{ asset('assets/login/images/bg-login-v2.jpg') }}" alt="Background"
                 class="w-full h-full object-cover object-center transform scale-105"
                 style="opacity: 0.12; -webkit-mask-image: linear-gradient(to right, rgba(0,0,0,0) 0%, rgba(0,0,0,0) 35%, rgba(0,0,0,0.4) 70%, rgba(0,0,0,1) 100%); mask-image: linear-gradient(to right, rgba(0,0,0,0) 0%, rgba(0,0,0,0) 35%, rgba(0,0,0,0.4) 70%, rgba(0,0,0,1) 100%);">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-black/15 via-transparent to-transparent"></div>
    </div>

    <!-- Top Header -->
    <header class="w-full max-w-7xl mx-auto px-6 py-6 sm:py-8 flex items-center justify-between relative z-10">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0 overflow-hidden">
                <img src="{{ !empty($general_setting?->logo) ? asset('storage/' . $general_setting->logo) : asset('logo.png') }}" alt="Logo" class="w-10 h-10 sm:w-12 sm:h-12 object-contain">
            </div>
            <div>
                <span class="font-extrabold text-xl sm:text-2xl tracking-tight text-white block leading-tight">{{ $general_setting->nama_aplikasi ?? 'Tweely HRD' }}</span>
                <span class="text-xs sm:text-[13px] font-semibold text-white/85 uppercase tracking-wider block mt-0.5">{{ $general_setting->nama_perusahaan ?? 'Tweelyforbag' }}</span>
            </div>
        </div>
    </header>

    <!-- Split Content -->
    <main class="flex-1 flex items-center justify-center px-4 sm:px-6 py-6 relative z-10">
        <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <!-- Left Hero -->
            <div class="lg:col-span-7 space-y-5 text-center lg:text-left">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-white text-xs font-bold">
                    <i class="ti ti-circle-check text-sm text-white/80"></i>
                    <span>Sistem Absensi, KPI &amp; Penggajian Terpadu</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.2]">
                    {{ $general_setting->nama_perusahaan ?? 'Tweelyforbag' }} <br class="hidden sm:block">
                    <span class="text-2xl sm:text-3xl lg:text-4xl font-bold text-white/90 mt-1 inline-block">
                        Terukur, Konsisten &amp; Transparan.
                    </span>
                </h1>

                <p class="text-sm sm:text-base text-white/80 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                    Kelola absensi Staff Kantor, Content Creator, jadwal 6 shift Host Live, Negative Point, KPI 20 jabatan, dan slip gaji dalam satu portal.
                </p>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2 max-w-lg mx-auto lg:mx-0">
                    <div class="p-3.5 rounded-xl bg-white/10 border border-white/15 text-left">
                        <div class="w-7 h-7 rounded-lg bg-white/15 text-white flex items-center justify-center mb-2">
                            <i class="ti ti-broadcast text-base"></i>
                        </div>
                        <h4 class="text-xs font-bold text-white">Host Live 6 Shift</h4>
                        <p class="text-[10.5px] text-white/75 mt-0.5">Split shift &amp; lintas malam</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white/10 border border-white/15 text-left">
                        <div class="w-7 h-7 rounded-lg bg-white/15 text-white flex items-center justify-center mb-2">
                            <i class="ti ti-chart-bar text-base"></i>
                        </div>
                        <h4 class="text-xs font-bold text-white">KPI 20 Jabatan</h4>
                        <p class="text-[10.5px] text-white/75 mt-0.5">Skor &amp; bonus transparan</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white/10 border border-white/15 text-left col-span-2 sm:col-span-1">
                        <div class="w-7 h-7 rounded-lg bg-white/15 text-white flex items-center justify-center mb-2">
                            <i class="ti ti-receipt text-base"></i>
                        </div>
                        <h4 class="text-xs font-bold text-white">E-Slip Gaji</h4>
                        <p class="text-[10.5px] text-white/75 mt-0.5">Otomatis sesuai SOP</p>
                    </div>
                </div>
            </div>

            <!-- Right Login Card -->
            <div class="lg:col-span-5 w-full max-w-md mx-auto">
                <div class="bg-white rounded-3xl shadow-2xl p-6 sm:p-8 text-slate-800 border border-white/40">
                    <div class="mb-6">
                        <h2 class="text-xl font-extrabold text-slate-900">Masuk ke Portal</h2>
                        <p class="text-xs text-slate-500 mt-1">Gunakan akun HRD, Owner, Leader, atau Karyawan</p>
                    </div>

                    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Email / Username / NIK</label>
                            <input type="text" id="email" name="email" value="{{ old('email') }}" required autofocus
                                   autocomplete="username"
                                   placeholder="Masukkan email, username, atau NIK"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-pink-600 focus:ring-2 focus:ring-pink-100 outline-none transition">
                            @error('email')
                                <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Password</label>
                            <input type="password" id="password" name="password" required
                                   placeholder="••••••••"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 focus:border-pink-600 focus:ring-2 focus:ring-pink-100 outline-none transition">
                            @error('password')
                                <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-pink-600 focus:ring-pink-500">
                            <span>Ingat sesi saya</span>
                        </label>

                        <button type="submit"
                                class="w-full py-3 rounded-xl text-white font-bold text-sm shadow-lg hover:opacity-95 active:scale-[0.99] transition cursor-pointer"
                                style="background: linear-gradient(135deg, {{ $tc1 }} 0%, {{ $tc2 }} 100%);">
                            Masuk
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer class="w-full max-w-7xl mx-auto px-6 py-4 text-center text-xs text-white/65 relative z-10">
        &copy; {{ date('Y') }} {{ $general_setting->nama_perusahaan ?? 'Tweelyforbag' }} &bull; {{ $general_setting->nama_aplikasi ?? 'Tweely HRD' }}
    </footer>
</body>

</html>
