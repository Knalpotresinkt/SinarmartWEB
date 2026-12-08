<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return Auth::user()->peran === 'pemasok'
                ? redirect()->route('pemasok.portal')
                : redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $pengguna = Pengguna::where('username', $request->username)->first();

        $validPassword = false;
        if ($pengguna) {
            $stored = $pengguna->password_hash;
            if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$')) {
                $validPassword = Hash::check($request->password, $stored);
            } elseif (strlen($stored) === 64) {
                $validPassword = hash_equals(strtolower($stored), hash('sha256', $request->password));
            } else {
                $validPassword = ($request->password === $stored);
            }
        }

        if (!$validPassword) {
            return back()->withInput()->withErrors([
                'username' => 'Login gagal! Username atau password salah.'
            ]);
        }

        if ((int)$pengguna->aktif !== 1) {
            return back()->withInput()->withErrors([
                'username' => 'Akun Anda berstatus NONAKTIF. Hubungi Pemilik toko.'
            ]);
        }

        Auth::login($pengguna);
        $request->session()->regenerate();

        JejakPerubahan::catat('pengguna', 'LOGIN', null, $pengguna->username, "Login berhasil ({$pengguna->peran})");

        if ($pengguna->peran === 'pemasok') {
            return redirect()->route('pemasok.portal')->with('sukses', "Selamat datang, {$pengguna->nama}!");
        }

        return redirect()->route('dashboard')->with('sukses', "Selamat datang, {$pengguna->nama}!");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('sukses', 'Anda telah keluar dari sistem.');
    }
}