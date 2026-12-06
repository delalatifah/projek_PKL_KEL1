<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siswa', function (Blueprint $table) {
            $table->id();

            // Identitas Utama & Buku Klapper
            $table->string('nis', 20)->unique()->nullable(); // NIPD di Dapodik (mis. 262701001)
            $table->string('nisn', 20)->unique()->nullable();
            $table->string('nik', 20)->unique()->nullable();
            $table->string('no_kk', 20)->nullable();
            $table->string('no_reg_akta_lahir', 50)->nullable();
            $table->string('nama_lengkap');
            $table->string('nama_panggilan')->nullable();

            // Relasi Jenis Kelamin (id_agama ditambahkan oleh migration 084214)
            $table->unsignedBigInteger('id_jenis_kelamin');
            $table->foreign('id_jenis_kelamin')
                  ->references('id_jenis_kelamin')
                  ->on('jenis_kelamin')
                  ->restrictOnDelete();

            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('kebutuhan_khusus')->default('Tidak ada');

            // Alamat Lengkap (Sesuai Format Dapodik)
            $table->text('alamat')->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('dusun')->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->string('lintang', 30)->nullable();
            $table->string('bujur', 30)->nullable();
            $table->string('jenis_tinggal')->nullable();
            $table->string('alat_transportasi')->nullable();

            // Kontak
            $table->string('telepon', 20)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('email')->nullable();

            // Data Ayah
            $table->string('nama_ayah')->nullable();
            $table->string('nik_ayah', 20)->nullable();
            $table->year('tahun_lahir_ayah')->nullable();
            $table->string('pendidikan_ayah')->nullable();
            $table->string('pekerjaan_ayah')->nullable();
            $table->string('penghasilan_ayah')->nullable();

            // Data Ibu
            $table->string('nama_ibu')->nullable();
            $table->string('nik_ibu', 20)->nullable();
            $table->year('tahun_lahir_ibu')->nullable();
            $table->string('pendidikan_ibu')->nullable();
            $table->string('pekerjaan_ibu')->nullable();
            $table->string('penghasilan_ibu')->nullable();

            // Data Wali
            $table->string('nama_wali')->nullable();
            $table->string('nik_wali', 20)->nullable();
            $table->year('tahun_lahir_wali')->nullable();
            $table->string('pendidikan_wali')->nullable();
            $table->string('pekerjaan_wali')->nullable();
            $table->string('penghasilan_wali')->nullable();

            // Data Kesejahteraan & Bantuan (KPS / KIP / KKS / PIP)
            $table->boolean('penerima_kps')->default(false);
            $table->string('no_kps', 50)->nullable();
            $table->boolean('penerima_kip')->default(false);
            $table->string('nomor_kip', 50)->nullable();
            $table->string('nama_di_kip')->nullable();
            $table->string('nomor_kks', 50)->nullable();
            $table->string('bank')->nullable();
            $table->string('nomor_rekening_bank', 50)->nullable();
            $table->string('rekening_atas_nama')->nullable();
            $table->boolean('layak_pip')->default(false);
            $table->string('alasan_layak_pip')->nullable();

            // Data Periodik & Keluarga
            $table->unsignedTinyInteger('anak_ke')->nullable();
            $table->unsignedTinyInteger('jml_saudara_kandung')->nullable();
            $table->decimal('jarak_rumah_km', 5, 2)->nullable();
            $table->decimal('berat_badan', 5, 2)->nullable();
            $table->decimal('tinggi_badan', 5, 2)->nullable();
            $table->decimal('lingkar_kepala', 5, 2)->nullable();

            // Status Akademik, Kelulusan (STTB), & Mutasi
            $table->enum('status', ['Aktif', 'Lulus', 'Pindah', 'Meninggal', 'Keluar'])->default('Aktif');
            $table->string('angkatan', 4)->nullable();
            $table->string('foto')->nullable();
            $table->string('sekolah_asal')->nullable();
            $table->string('sekolah_tujuan')->nullable();
            $table->date('tanggal_mutasi')->nullable();
            $table->date('tanggal_lulus')->nullable();
            $table->string('no_peserta_un', 50)->nullable();
            $table->string('skhun', 50)->nullable();
            $table->string('no_seri_ijazah', 50)->nullable(); // Untuk kolom "Mendapat STTB" di Buku Klapper

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa');
    }
};