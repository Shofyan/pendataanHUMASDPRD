<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'masuk_sebagai' => 'required|in:staff,admin',
        ], [
            'masuk_sebagai.required' => 'Pilih masuk sebagai Staff atau Admin.',
        ]);

        // Batas percobaan gagal: 5 kali per akun per perangkat
        $key = 'login|' . Str::lower($request->email) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan gagal. Coba lagi dalam {$menit} menit.",
            ])->onlyInput('email', 'masuk_sebagai');
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($key, 900);

            return back()->withErrors([
                'email' => 'Email atau password salah.',
            ])->onlyInput('email', 'masuk_sebagai');
        }

        // Password benar: cocokkan dengan jenis akun yang dipilih
        if ($request->masuk_sebagai === 'admin' && !$user->isAdmin()) {
            return back()->withErrors([
                'email' => 'Akun ini bukan Admin. Pilih masuk sebagai Staff.',
            ])->onlyInput('email', 'masuk_sebagai');
        }

        if ($request->masuk_sebagai === 'staff' && $user->isAdmin()) {
            return back()->withErrors([
                'email' => 'Akun ini terdaftar sebagai Admin. Pilih masuk sebagai Admin.',
            ])->onlyInput('email', 'masuk_sebagai');
        }

        RateLimiter::clear($key);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}