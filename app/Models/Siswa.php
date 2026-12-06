<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Siswa extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'siswa';

    protected $fillable = [
        // Identitas Utama & Buku Klapper
        'nis', 'nisn', 'nik', 'no_kk', 'no_reg_akta_lahir',
        'nama_lengkap', 'nama_panggilan', 'id_jenis_kelamin',
        'tempat_lahir', 'tanggal_lahir', 'id_agama', 'kebutuhan_khusus',

        // Alamat & Kontak
        'alamat', 'rt', 'rw', 'dusun', 'kelurahan', 'kecamatan',
        'kode_pos', 'lintang', 'bujur', 'jenis_tinggal', 'alat_transportasi',
        'telepon', 'no_hp', 'email',

        // Data Orang Tua & Wali
        'nama_ayah', 'nik_ayah', 'tahun_lahir_ayah', 'pendidikan_ayah', 'pekerjaan_ayah', 'penghasilan_ayah',
        'nama_ibu', 'nik_ibu', 'tahun_lahir_ibu', 'pendidikan_ibu', 'pekerjaan_ibu', 'penghasilan_ibu',
        'nama_wali', 'nik_wali', 'tahun_lahir_wali', 'pendidikan_wali', 'pekerjaan_wali', 'penghasilan_wali',

        // Kesejahteraan & Bantuan
        'penerima_kps', 'no_kps', 'penerima_kip', 'nomor_kip', 'nama_di_kip',
        'nomor_kks', 'bank', 'nomor_rekening_bank', 'rekening_atas_nama',
        'layak_pip', 'alasan_layak_pip',

        // Data Periodik
        'anak_ke', 'jml_saudara_kandung', 'jarak_rumah_km',
        'berat_badan', 'tinggi_badan', 'lingkar_kepala',

        // Status Akademik, Kelulusan (STTB), & Mutasi
        'status', 'angkatan', 'foto',
        'sekolah_asal', 'sekolah_tujuan', 'tanggal_mutasi',
        'tanggal_lulus', 'no_peserta_un', 'skhun', 'no_seri_ijazah',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_mutasi' => 'date',
        'tanggal_lulus' => 'date',
        'penerima_kps' => 'boolean',
        'penerima_kip' => 'boolean',
        'layak_pip' => 'boolean',
    ];

    public function jenis_kelamin()
    {
        return $this->belongsTo(JenisKelamin::class, 'id_jenis_kelamin', 'id_jenis_kelamin');
    }

    public function agama()
    {
        return $this->belongsTo(Agama::class, 'id_agama', 'id_agama');
    }

    public function riwayat_kelas()
    {
        return $this->hasMany(RiwayatKelas::class, 'siswa_id');
    }

    public function mutasi()
    {
        return $this->hasMany(Mutasi::class, 'siswa_id');
    }
}