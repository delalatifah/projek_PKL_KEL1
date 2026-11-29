<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Guru;

class GuruSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'nama' => 'Budi Santoso, S.Pd.',
                'nip' => '19800101 200501 1 001',
                'jabatan' => 'Kepala Sekolah',
                'mapel' => '-',
                'foto' => null,
            ],
            [
                'nama' => 'Siti Aminah, S.Pd.',
                'nip' => '19850202 201001 2 002',
                'jabatan' => 'Guru Kelas 1',
                'mapel' => 'Tematik',
                'foto' => null,
            ],
            [
                'nama' => 'Ahmad Fauzi, S.Pd.',
                'nip' => '19900303 201503 1 003',
                'jabatan' => 'Guru Kelas 2',
                'mapel' => 'Tematik',
                'foto' => null,
            ],
        ];

        foreach ($data as $guru) {
            Guru::create($guru);
        }
    }
}