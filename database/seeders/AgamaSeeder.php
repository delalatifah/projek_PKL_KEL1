<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AgamaSeeder extends Seeder
{
    public function run(): void
    {
        $agama = [
            'Islam',
            'Kristen',
            'Katolik',
            'Hindu',
            'Buddha',
            'Konghucu',
        ];

        foreach ($agama as$nama) {
            DB::table('agama')->updateOrInsert(
                ['nama_agama' => $nama],
                [
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}