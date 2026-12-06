<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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
        $user = $request->user();

        // 1. Jika user belum login, arahkan ke halaman login
        if (! $user) {
            return redirect()->route('login');
        }

        // 2. Jika akun dinonaktifkan saat sesi masih berjalan, paksa logout
        if (isset($user->is_active) && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan. Hubungi Administrator.',
            ]);
        }

        // 3. Ambil seluruh identitas role user (kolom 'role', 'claverRole->name', & 'claverRole->slug')
        $rawRoles = array_filter([
            $user->role,
            $user->claverRole?->name,
            $user->claverRole?->slug ?? null,
        ]);

        // Normalisasi ke huruf kecil & format snake_case (misal: "Staff Kepegawaian" -> "staff_kepegawaian")
        $userRoles = [];
        foreach ($rawRoles as $r) {
            $lower = strtolower(trim((string) $r));
            $userRoles[] = $lower;
            $userRoles[] = Str::slug($lower, '_');
        }
        $userRoles = array_unique($userRoles);

        $allowedRoles = array_map(fn ($r) => strtolower(trim((string) $r)), $roles);

        // 4. Super Admin / Admin Claver selalu memiliki akses penuh
        if (! empty(array_intersect($userRoles, ['super_admin', 'admin_claver', 'admin']))) {
            return $next($request);
        }

        // 5. Cek apakah salah satu role user ada di daftar role yang diizinkan
        if (empty(array_intersect($userRoles, $allowedRoles))) {
            abort(403, 'Akses Ditolak! Anda tidak memiliki izin untuk membuka halaman ini.');
        }

        // 6. Jika lolos, persilakan masuk
        return $next($request);
    }
}