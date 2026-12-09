<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guru extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'guru';

    protected $fillable = [
        'user_id',
        'tahun_ajaran_id',
        // Identitas Utama PTK
        'nama_lengkap', 'nuptk', 'nip', 'nik', 'no_kk',
        'id_jenis_kelamin', 'id_agama', 'tempat_lahir', 'tanggal_lahir',
        'kewarganegaraan', 'nama_ibu_kandung',

        // Alamat & Kontak
        'alamat', 'rt', 'rw', 'dusun', 'kelurahan', 'kecamatan',
        'kode_pos', 'lintang', 'bujur', 'telepon', 'no_hp', 'email',

        // Kepegawaian & SK
        'status_kepegawaian', 'jenis_ptk', 'tugas_tambahan',
        'sk_cpns', 'tanggal_cpns', 'sk_pengangkatan', 'tmt_pengangkatan',
        'lembaga_pengangkatan', 'pangkat_golongan', 'tmt_pns', 'sumber_gaji',
        'karpeg', 'karis_karsu',

        // Kompetensi & Kepemimpinan
        'sudah_lisensi_kepsek', 'nuks', 'pernah_diklat_kepengawasan',
        'keahlian_braille', 'keahlian_bahasa_isyarat',

        // Keluarga / Pasangan
        'status_perkawinan', 'nama_suami_istri', 'nip_suami_istri', 'pekerjaan_suami_istri',

        // Pajak & Rekening
        'npwp', 'nama_wajib_pajak', 'bank', 'nomor_rekening_bank', 'rekening_atas_nama',

        // Riwayat Tambahan
        'riwayat_pendidikan', 'diklat', 'penghargaan', 'beasiswa', 'tunjangan',

        // Kompatibilitas Web Profile
        'jabatan', 'mapel', 'foto', 'is_aktif',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_cpns' => 'date',
        'tmt_pengangkatan' => 'date',
        'tmt_pns' => 'date',
        'sudah_lisensi_kepsek' => 'boolean',
        'pernah_diklat_kepengawasan' => 'boolean',
        'keahlian_braille' => 'boolean',
        'keahlian_bahasa_isyarat' => 'boolean',
        'is_aktif' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tahun_ajaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function jenis_kelamin()
    {
        return $this->belongsTo(JenisKelamin::class, 'id_jenis_kelamin', 'id_jenis_kelamin');
    }

    public function agama()
    {
        return $this->belongsTo(Agama::class, 'id_agama', 'id_agama');
    }

    public function kelas_wali()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function kelas_diampu()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }
}