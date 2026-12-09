<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_ptk', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guru_id')->nullable()->index();
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
            $table->string('nama_ptk', 150);
            $table->string('identitas', 150)->nullable();
            $table->string('jenis', 100)->nullable();
            $table->string('jenis_aksi', 100)->nullable();
            $table->date('tmt')->nullable();
            $table->string('asal_unit', 150)->nullable();
            $table->string('instansi_asal', 150)->nullable();
            $table->string('tujuan_unit', 150)->nullable();
            $table->string('penempatan_baru', 150)->nullable();
            $table->string('no_sk', 120)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_ptk');
    }
};