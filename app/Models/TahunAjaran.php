<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    use HasFactory;

    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'tahun',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_aktif',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'is_aktif' => 'boolean',
    ];

    public function ptk()
    {
        return $this->hasMany(Guru::class, 'tahun_ajaran_id');
    }

    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'tahun_ajaran_id');
    }

    public function riwayat_kelas()
    {
        return $this->hasMany(RiwayatKelas::class, 'tahun_ajaran_id');
    }

    // Helper: TahunAjaran::aktif()->first()
    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }
}