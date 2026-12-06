<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi', function (Blueprint $table) {
            $table->id();

            // Relasi ke siswa & tahun ajaran
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajaran')->nullOnDelete();

            // Jenis mutasi yang terjadi
            $table->enum('jenis_mutasi', ['Masuk', 'Keluar', 'Pindah', 'Meninggal']);

            // Tanggal & Nomor Surat Mutasi
            $table->date('tanggal_mutasi');
            $table->string('nomor_surat', 100)->nullable();

            // Detail sekolah asal (jika mutasi masuk)
            $table->string('sekolah_asal')->nullable();

            // Detail sekolah tujuan (jika mutasi keluar/pindah)
            $table->string('sekolah_tujuan')->nullable();

            // Keterangan tambahan (alasan pindah, dll)
            $table->text('keterangan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi');
    }
};