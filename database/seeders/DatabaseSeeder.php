<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Jalankan Master Data & Akun
        $this->call([
            AgamaSeeder::class,
            JenisKelaminSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            GuruSeeder::class,
        ]);

        // 2. Pengaturan Identitas Sekolah (untuk Header Laporan & Buku Klapper)
        $pengaturanAwal = [
            ['key' => 'nama_sekolah',   'value' => 'SDN 8 PANJALU', 'group' => 'sekolah'],
            ['key' => 'npsn',           'value' => '20211648',      'group' => 'sekolah'],
            ['key' => 'alamat_sekolah', 'value' => 'Kec. Panjalu, Kab. Ciamis, Prov. Jawa Barat', 'group' => 'sekolah'],
            ['key' => 'kode_pos',       'value' => '46264',         'group' => 'sekolah'],
            ['key' => 'email_sekolah',  'value' => 'sdn8panjalu@gmail.com', 'group' => 'sekolah'],
            ['key' => 'nama_kepsek',    'value' => 'Rani Noviawati, S.Pd.', 'group' => 'sekolah'],
            ['key' => 'nip_kepsek',     'value' => '198011142014082002',    'group' => 'sekolah'],
        ];

        foreach ($pengaturanAwal as $item) {
            Pengaturan::updateOrCreate(['key' => $item['key']], $item);
        }

        // 3. Buat Tahun Ajaran Aktif 2026/2027
        $taAktif = TahunAjaran::updateOrCreate(
            ['tahun' => '2026/2027', 'semester' => 'Ganjil'],
            [
                'tanggal_mulai'   => '2026-07-13',
                'tanggal_selesai' => '2026-12-19',
                'is_aktif'        => true,
            ]
        );

        // 4. Buat Rombongan Belajar Kelas 1 s.d. 6
        $waliDefault = Guru::where('nama_lengkap', 'Yaya Suryana')->first();

        for ($tingkat = 1; $tingkat <= 6; $tingkat++) {
            Kelas::updateOrCreate(
                [
                    'tahun_ajaran_id' => $taAktif->id,
                    'nama_kelas'      => 'Kelas ' . $tingkat,
                ],
                [
                    'tingkat'       => $tingkat,
                    'wali_kelas_id' => $tingkat === 6 ? $waliDefault?->id : null,
                    'kapasitas'     => 30,
                ]
            );
        }
    }
}