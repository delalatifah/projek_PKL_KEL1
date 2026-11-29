<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  ...$roles
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // 1. Jika user belum login, arahkan ke halaman login
        if (! $request->user()) {
            return redirect()->route('login');
        }

        // 2. Cek apakah role user saat ini ada di dalam daftar role yang diizinkan
        // Contoh pemakaian di route: middleware('role:admin,kesiswaan')
        if (! in_array($request->user()->role, $roles)) {
            // Jika tidak punya akses, tampilkan halaman 403 (Forbidden)
            abort(403, 'Akses Ditolak! Anda tidak memiliki izin untuk membuka halaman ini.');
        }

        // 3. Jika lolos, persilakan masuk
        return $next($request);
    }
}