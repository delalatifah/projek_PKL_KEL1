<?php

namespace Database\Seeders;

use App\Models\Agama;
use App\Models\Guru;
use App\Models\JenisKelamin;
use App\Models\User;
use Illuminate\Database\Seeder;

class GuruSeeder extends Seeder
{
    public function run(): void
    {
        $lakiLaki   = JenisKelamin::where('kode', 'L')->first();
        $perempuan  = JenisKelamin::where('kode', 'P')->first();
        $islam      = Agama::where('nama_agama', 'Islam')->first();
        $userKepsek = User::where('email', 'kepsek@gmail.com')->first();

        $data = [
            [
                'user_id'              => $userKepsek?->id,
                'nama_lengkap'         => 'Rani Noviawati',
                'nip'                  => '198011142014082002',
                'nuptk'                => '4446758660300013',
                'id_jenis_kelamin'     => $perempuan->id_jenis_kelamin,
                'id_agama'             => $islam?->id_agama,
                'tempat_lahir'         => 'Ciamis',
                'tanggal_lahir'        => '1980-11-14',
                'kewarganegaraan'      => 'ID',
                'alamat'               => 'Panjalu',
                'kecamatan'            => 'Kec. Panjalu',
                'kode_pos'             => '46264',
                'status_kepegawaian'   => 'PNS',
                'jenis_ptk'            => 'Kepala Sekolah',
                'tugas_tambahan'       => 'Pelaksana PBJ',
                'pangkat_golongan'     => 'III/d',
                'sumber_gaji'          => 'APBD Kabupaten/Kota',
                'jabatan'              => 'Kepala Sekolah',
                'mapel'                => '-',
                'is_aktif'             => true,
            ],
            [
                'user_id'              => null,
                'nama_lengkap'         => 'Yaya Suryana',
                'nip'                  => '198512132019031001',
                'nuptk'                => '8545763666200003',
                'id_jenis_kelamin'     => $lakiLaki->id_jenis_kelamin,
                'id_agama'             => $islam?->id_agama,
                'tempat_lahir'         => 'Ciamis',
                'tanggal_lahir'        => '1985-12-13',
                'kewarganegaraan'      => 'ID',
                'alamat'               => 'Landeuh',
                'kecamatan'            => 'Kec. Panumbangan',
                'kode_pos'             => '46263',
                'status_kepegawaian'   => 'PNS',
                'jenis_ptk'            => 'Guru',
                'tugas_tambahan'       => 'Pelaksana PBJ',
                'pangkat_golongan'     => 'III/b',
                'sumber_gaji'          => 'APBD Kabupaten/Kota',
                'jabatan'              => 'Guru Kelas',
                'mapel'                => 'Tematik',
                'is_aktif'             => true,
            ],
            [
                'user_id'              => null,
                'nama_lengkap'         => 'Devi Aprilia',
                'nip'                  => null,
                'nuptk'                => '7735777678230022',
                'id_jenis_kelamin'     => $perempuan->id_jenis_kelamin,
                'id_agama'             => $islam?->id_agama,
                'tempat_lahir'         => 'Serang',
                'tanggal_lahir'        => '1999-04-03',
                'kewarganegaraan'      => 'ID',
                'alamat'               => 'Sukamanah',
                'kecamatan'            => 'Kec. Panumbangan',
                'kode_pos'             => '46263',
                'status_kepegawaian'   => 'Guru Honor Sekolah',
                'jenis_ptk'            => 'Guru',
                'pangkat_golongan'     => null,
                'sumber_gaji'          => 'Lainnya',
                'jabatan'              => 'Guru Kelas',
                'mapel'                => 'Tematik',
                'is_aktif'             => true,
            ],
        ];

        foreach ($data as $guru) {
            Guru::updateOrCreate(
                ['nama_lengkap' => $guru['nama_lengkap']],
                $guru
            );
        }
    }
}