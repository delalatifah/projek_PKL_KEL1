<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Tampilkan halaman login.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Proses login.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $role = $request->user()->role;

        switch ($role) {
            case 'kesiswaan':
                return redirect()->route('kesiswaan.dashboard');
            case 'kepegawaian':
                return redirect()->route('kepegawaian.dashboard');
            case 'kepala_sekolah':
            case 'kepsek':
                return redirect()->route('kepsek.dashboard');
            case 'admin_claver':
                return redirect()->route('claver.dashboard');
            case 'admin_profile':
            case 'admin':
                return redirect()->route('adminprofile.dashboard');
            default:
                // Jika role tidak dikenali, logout dan kembalikan ke login
                Auth::logout();
                return redirect('/login')->withErrors([
                    'email' => 'Role akun Anda tidak dikenali. Hubungi administrator.'
                ]);
        }
    }

    /**
     * Logout.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}