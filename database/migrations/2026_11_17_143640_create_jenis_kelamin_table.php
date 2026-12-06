<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_kelamin', function (Blueprint $table) {
            $table->id('id_jenis_kelamin');
            $table->string('kode', 1)->unique(); // L, P
            $table->string('nama_jenis_kelamin', 20)->unique(); // Laki-laki, Perempuan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_kelamin');
    }
};