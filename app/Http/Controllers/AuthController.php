<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Jenssegers\Agent\Agent;

class AuthController extends Controller
{
    public function showLogin()
    {
        $agent = new Agent();
        if ($agent->isMobile() || $agent->isTablet()) {
            return view('auth.login-mobile');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email, username, atau NIK wajib diisi.',
        ]);

        $loginInput = trim((string) $credentials['email']);
        $loginLower = strtolower($loginInput);

        $matchedUser = User::whereRaw('LOWER(email) = ?', [$loginLower])
            ->orWhereRaw('LOWER(username) = ?', [$loginLower])
            ->orWhereHas('karyawan', fn ($q) => $q->whereRaw('LOWER(nik) = ?', [$loginLower]))
            ->first();

        $attemptOk = $matchedUser && Auth::attempt([
            'email' => $matchedUser->email,
            'password' => $credentials['password'],
        ], $request->boolean('remember'));

        if ($attemptOk) {
            $request->session()->regenerate();
            $user = Auth::user();
            if ($user && !$user->can('dashboard.view')) {
                $intended = (string) $request->session()->get('url.intended', '');
                if ($intended === '' || (str_contains($intended, '/dashboard') && !str_contains($intended, '/m/dashboard'))) {
                    $request->session()->forget('url.intended');
                    return redirect()->route('mobile.dashboard')->with('success', 'Selamat datang kembali!');
                }
                return redirect()->intended(route('mobile.dashboard'))->with('success', 'Selamat datang kembali!');
            }
            return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang kembali!');
        }

        return back()->withErrors([
            'email' => 'Email / username atau password tidak sesuai.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Berhasil keluar.');
    }
}
