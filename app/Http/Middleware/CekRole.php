<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CekRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = auth()->user();

        if (!$user || (int)$user->aktif !== 1) {
            auth()->logout();
            return redirect()->route('login')->withErrors([
                'username' => 'Sesi tidak valid atau akun berstatus nonaktif.'
            ]);
        }

        if (!in_array($user->peran, $roles)) {
            abort(403, 'Akses ditolak: Peran Anda tidak memiliki izin untuk halaman ini.');
        }

        return $next($request);
    }
}