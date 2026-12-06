<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name'        => 'admin',
                'label'       => 'Super Admin',
                'description' => 'Mengelola seluruh sistem, pengguna, hak akses, dan pengaturan Claver.',
            ],
            [
                'name'        => 'kepegawaian',
                'label'       => 'Staf Kepegawaian',
                'description' => 'Mengelola data induk Guru & Tenaga Kependidikan (PTK) serta penugasan wali kelas.',
            ],
            [
                'name'        => 'kesiswaan',
                'label'       => 'Staf Kesiswaan',
                'description' => 'Mengelola data induk siswa, rombongan belajar, kenaikan kelas, mutasi, dan Buku Klapper.',
            ],
            [
                'name'        => 'kepsek',
                'label'       => 'Kepala Sekolah',
                'description' => 'Akses monitoring statistik, laporan eksekutif, dan cetak arsip (Read-Only).',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}