<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JenisKelaminSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'L', 'nama_jenis_kelamin' => 'Laki-laki'],
            ['kode' => 'P', 'nama_jenis_kelamin' => 'Perempuan'],
        ];

        foreach ($data as $item) {
            DB::table('jenis_kelamin')->updateOrInsert(
                ['kode' => $item['kode']],
                [
                    'nama_jenis_kelamin' => $item['nama_jenis_kelamin'],
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]
            );
        }
    }
}