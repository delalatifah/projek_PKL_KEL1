<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();$request->session()->forget('url.intended');

        $user = Auth::user();

        // CEK 1: Apakah akun dinonaktifkan?
        if (isset($user->is_active) && !$user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();$request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan. Hubungi Administrator.',
            ]);
        }

        // Update waktu login terakhir
        $user->update(['last_login_at' => now()]);

        // CEK 2: Catat Log Aktivitas
        try {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'login',
                'module'      => 'auth',
                'description' => 'User berhasil login ke sistem.',
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);
        } catch (\Exception $e) {
            // Biarkan lewat jika tabel belum siap
        }

        // Prioritaskan kolom 'role' jika akun adalah admin_profile agar tidak bentrok dengan role Claver
        $rawRole = ($user->role === 'admin_profile')
            ? 'admin_profile'
            : ($user->claverRole?->name ?? $user->role);

        $activeRole = strtolower(trim((string)$rawRole));

        switch ($activeRole) {
            case 'kesiswaan':
                return redirect()->route('kesiswaan.dashboard');

            case 'kepegawaian':
                return redirect()->route('kepegawaian.dashboard');

            case 'kepsek':
            case 'kepala_sekolah':
                return redirect()->route('kepsek.dashboard');

            case 'admin_profile':
                return redirect()->route('adminprofile.dashboard');

            case 'admin':
            case 'admin_claver':
                return redirect()->route('adminclaver.beranda');

            default:
                Auth::guard('web')->logout();
                $request->session()->invalidate();$request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Role akun Anda tidak dikenali. Hubungi administrator.',
                ]);
        }
    }

    public function destroy(Request $request): RedirectResponse
    {
        try {
            ActivityLog::create([
                'user_id'     => Auth::id(),
                'action'      => 'logout',
                'module'      => 'auth',
                'description' => 'User logout dari sistem.',
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);
        } catch (\Exception $e) {
            // Biarkan lewat
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();$request->session()->regenerateToken();

        return redirect()->route('login');
    }
}