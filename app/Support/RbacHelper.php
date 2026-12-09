<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class RbacHelper
{
    public static function getMatrix(): array
    {
        $path = storage_path('app/hak_akses_matrix.json');
        if (!File::exists($path)) {
            return [];
        }

        $decoded = json_decode(File::get($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Cek izin berdasarkan key modul di hakAksesIndex:
     * dashboard, gtk, siswa, kelas, kenaikan, tahun_ajaran, users, hak_akses, logs, pengaturan
     * $action: read | create | update | delete | export
     */
    public static function allows(?string $role, string $module, string $action): bool
    {
        $role = strtolower(trim((string) $role));
        if ($role === '') {
            return false;
        }

        // Role admin / super admin akses penuh
        if (str_contains($role, 'admin') || $role === 'super_admin') {
            return true;
        }

        $matrix = self::getMatrix();

        // Kandidat key role jika ada perbedaan penamaan
        $candidates = [$role];
        if ($role === 'kesiswaan') {
            $candidates = ['kesiswaan', 'staf_kesiswaan', 'staff_kesiswaan'];
        } elseif (in_array($role, ['staf_kesiswaan', 'staff_kesiswaan'], true)) {
            $candidates = [$role, 'kesiswaan'];
        } elseif ($role === 'kepegawaian') {
            $candidates = ['kepegawaian', 'staf_kepegawaian', 'staff_kepegawaian'];
        } elseif (in_array($role, ['staf_kepegawaian', 'staff_kepegawaian'], true)) {
            $candidates = [$role, 'kepegawaian'];
        } elseif (in_array($role, ['kepsek', 'kepala_sekolah'], true)) {
            $candidates = ['kepsek', 'kepala_sekolah'];
        }

        foreach ($candidates as $rk) {
            if (isset($matrix[$rk]) && is_array($matrix[$rk])) {
                // Jika role ini sudah pernah disimpan matriksnya, cek langsung
                return !empty($matrix[$rk][$module][$action]);
            }
        }

        // Jika belum pernah disimpan di matriks: default hanya boleh read
        return $action === 'read';
    }

    public static function currentUserAllows(string $module, string $action): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        $role = $user->role ?? $user->level ?? null;
        return self::allows($role, $module, $action);
    }
}