<?php

namespace App\Http\Controllers;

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
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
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
            'email' => 'Email atau password tidak sesuai.',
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
