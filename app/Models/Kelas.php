<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    use HasFactory;

    protected $table = 'kelas';

    protected $fillable = [
        'tahun_ajaran_id',
        'nama_kelas',
        'tingkat',
        'wali_kelas_id',
        'kapasitas',
    ];

    public function tahun_ajaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    // Wali kelas merujuk ke model Guru (PTK)
    public function wali_kelas()
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    public function riwayat_kelas()
    {
        return $this->hasMany(RiwayatKelas::class, 'kelas_id');
    }

    public function siswa()
    {
        return $this->hasManyThrough(
            Siswa::class,
            RiwayatKelas::class,
            'kelas_id',
            'id',
            'id',
            'siswa_id'
        );
    }
}