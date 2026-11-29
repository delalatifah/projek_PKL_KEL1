<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Admin Profile (Mengelola Web Profil)
        User::create([
            'name' => 'Admin Web Profile',
            'email' => 'adminprofile@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'admin_profile', 
        ]);

        // 2. Akun Kesiswaan
        User::create([
            'name' => 'Staf Kesiswaan',
            'email' => 'kesiswaan@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'kesiswaan',
        ]);

        // 3. Akun Kepegawaian
        User::create([
            'name' => 'Staf Kepegawaian',
            'email' => 'kepegawaian@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'kepegawaian',
        ]);

        // 4. Akun Kepala Sekolah
        User::create([
            'name' => 'Kepala Sekolah',
            'email' => 'kepsek@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sekolah',
        ]);

        // 5. Akun Admin Claver
        User::create([
            'name' => 'Admin Claver',
            'email' => 'Admin_claver@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'admin_claver',
        ]);
    }
}