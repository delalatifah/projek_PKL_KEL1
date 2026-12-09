<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->unsignedBigInteger('id_tahun_ajaran')->nullable()->after('id');
            $table->foreign('id_tahun_ajaran')
                  ->references('id')
                  ->on('tahun_ajaran')
                  ->nullOnDelete();
        });

        // Otomatis hubungkan data PTK yang sudah ada ke Tahun Ajaran yang sedang aktif saat ini
        $taAktifId = DB::table('tahun_ajaran')->where('is_aktif', true)->value('id');
        if ($taAktifId) {
            DB::table('guru')->whereNull('id_tahun_ajaran')->update(['id_tahun_ajaran' => $taAktifId]);
        }
    }

    public function down(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->dropForeign(['id_tahun_ajaran']);
            $table->dropColumn('id_tahun_ajaran');
        });
    }
};