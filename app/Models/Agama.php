<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agama extends Model
{
    use HasFactory;

    protected $table = 'agama';
    protected $primaryKey = 'id_agama';
    protected $keyType = 'int';
    public $incrementing = true;

    protected $fillable = [
        'nama_agama',
    ];

    public function siswa()
    {
        return $this->hasMany(Siswa::class, 'id_agama', 'id_agama');
    }

    public function guru()
    {
        return $this->hasMany(Guru::class, 'id_agama', 'id_agama');
    }
}