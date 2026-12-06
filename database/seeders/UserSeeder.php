<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleAdmin       = Role::where('name', 'admin')->first();
        $roleKepegawaian = Role::where('name', 'kepegawaian')->first();
        $roleKesiswaan   = Role::where('name', 'kesiswaan')->first();
        $roleKepsek      = Role::where('name', 'kepsek')->first();

        $users = [
            // 1. Admin Web Profile (Bawaan Web Profil Sekolah)
            [
                'email'     => 'adminprofile@gmail.com',
                'name'      => 'Admin Web Profile',
                'username'  => 'admin_profile',
                'password'  => Hash::make('password123'),
                'role'      => 'admin_profile',
                'role_id'   => null,
                'is_active' => true,
            ],
            // 2. Super Admin Claver
            [
                'email'     => 'admin_claver@gmail.com',
                'name'      => 'Admin Claver',
                'username'  => 'admin',
                'password'  => Hash::make('password123'),
                'role'      => 'admin_claver',
                'role_id'   => $roleAdmin?->id,
                'is_active' => true,
            ],
            // 3. Staf Kepegawaian
            [
                'email'     => 'kepegawaian@gmail.com',
                'name'      => 'Staf Kepegawaian',
                'username'  => 'kepegawaian',
                'password'  => Hash::make('password123'),
                'role'      => 'kepegawaian',
                'role_id'   => $roleKepegawaian?->id,
                'is_active' => true,
            ],
            // 4. Staf Kesiswaan
            [
                'email'     => 'kesiswaan@gmail.com',
                'name'      => 'Staf Kesiswaan',
                'username'  => 'kesiswaan',
                'password'  => Hash::make('password123'),
                'role'      => 'kesiswaan',
                'role_id'   => $roleKesiswaan?->id,
                'is_active' => true,
            ],
            // 5. Kepala Sekolah
            [
                'email'     => 'kepsek@gmail.com',
                'name'      => 'Rani Noviawati, S.Pd.',
                'username'  => 'kepsek',
                'password'  => Hash::make('password123'),
                'role'      => 'kepala_sekolah',
                'role_id'   => $roleKepsek?->id,
                'is_active' => true,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}