<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProfilSekolah extends Model
{
    use HasFactory;

    // Mendefinisikan nama tabel secara spesifik
    protected $table = 'profil_sekolah';
protected $fillable = [
    'nama_sekolah',
    'slogan',
    'deskripsi',
    'alamat',
    'telepon',
    'email',
    'instagram',
    'facebook',
    'youtube',
    'logo',
    'foto_sekolah',
    'tahun_berdiri',
];
}