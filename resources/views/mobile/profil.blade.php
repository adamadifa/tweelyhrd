@extends('layouts.mobile.modern')

@section('title', 'Profil & Akun')

@section('header_left')
    <a href="{{ route('mobile.dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white active:scale-95 transition-all">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@section('content')
<div class="px-2.5 pt-2.5 pb-24">
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-2 rounded-xl text-xs font-semibold mb-3">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-xs font-semibold mb-3">{{ $errors->first() }}</div>
    @endif

    <div class="bg-white rounded-[16px] p-4 shadow-sm border border-gray-100 mb-4 text-xs">
        <div class="font-extrabold text-sm text-gray-900 mb-2">{{ $karyawan->nama_lengkap ?? auth()->user()->name }}</div>
        <div class="flex justify-between py-1.5 border-b border-gray-100"><span class="text-gray-400">NIK</span><span class="font-bold">{{ $karyawan->nik ?? '-' }}</span></div>
        <div class="flex justify-between py-1.5 border-b border-gray-100"><span class="text-gray-400">Divisi</span><span class="font-bold">{{ $karyawan->divisi->nama_divisi ?? '-' }}</span></div>
        <div class="flex justify-between py-1.5 border-b border-gray-100"><span class="text-gray-400">Jabatan</span><span class="font-bold">{{ $karyawan->jabatan->nama_jabatan ?? '-' }}</span></div>
        <div class="flex justify-between py-1.5"><span class="text-gray-400">Email</span><span class="font-bold">{{ auth()->user()->email }}</span></div>
    </div>

    <div class="bg-white rounded-[16px] p-4 shadow-sm border border-gray-100 mb-4">
        <h6 class="font-bold text-xs text-gray-800 mb-3">Ganti Password</h6>
        <form action="{{ route('mobile.password.update') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Password Baru</label>
                <input type="password" name="password" class="w-full h-10 px-3 text-xs rounded-xl border border-gray-200 bg-white" required>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" class="w-full h-10 px-3 text-xs rounded-xl border border-gray-200 bg-white" required>
            </div>
            <button type="submit" class="w-full h-11 rounded-xl text-white text-xs font-bold shadow-sm" style="background-color: {{ $t['primary'] }};">
                Simpan Password Baru
            </button>
        </form>
    </div>

    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="w-full h-11 rounded-xl border border-rose-200 bg-rose-50 text-rose-600 text-xs font-bold flex items-center justify-center gap-1.5">
            <ion-icon name="log-out-outline" class="text-base"></ion-icon> Keluar Aplikasi
        </button>
    </form>
</div>
@endsection
