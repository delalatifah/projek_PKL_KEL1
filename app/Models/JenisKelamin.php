<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisKelamin extends Model
{
    use HasFactory;

    protected $table = 'jenis_kelamin';
    protected $primaryKey = 'id_jenis_kelamin';
    protected $keyType = 'int';
    public $incrementing = true;

    protected $fillable = [
        'kode',
        'nama_jenis_kelamin',
    ];

    public function guru()
    {
        return $this->hasMany(Guru::class, 'id_jenis_kelamin', 'id_jenis_kelamin');
    }

    public function siswa()
    {
        return $this->hasMany(Siswa::class, 'id_jenis_kelamin', 'id_jenis_kelamin');
    }
}