<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_kepegawaian', function (Blueprint $table) {
            $table->id();
            $table->string('ptk_type', 20)->default('guru')->index(); // guru | tendik
            $table->unsignedBigInteger('ptk_id')->nullable()->index();
            $table->string('nama_ptk', 150);
            $table->string('identitas', 150)->nullable();
            $table->string('kategori', 50)->index(); // kepangkatan | kgb | sertifikasi | tugas_tambahan
            $table->string('badge_label', 100);
            $table->string('judul', 200);
            $table->string('subjudul', 255)->nullable();
            $table->string('periode_label', 100)->nullable();
            $table->date('tanggal_kejadian')->nullable();
            $table->string('file_dokumen', 255)->nullable();
            $table->string('link_label', 80)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_kepegawaian');
    }
};