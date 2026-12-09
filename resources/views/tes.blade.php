<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            if (!Schema::hasColumn('guru', 'kategori')) {
                $table->enum('kategori', ['guru', 'tendik'])->default('guru')->after('id');
            }
            if (!Schema::hasColumn('guru', 'jenis_id')) {
                $table->enum('jenis_id', ['NIP', 'NUPTK'])->default('NIP')->after('kategori');
            }
            if (!Schema::hasColumn('guru', 'nomor_id')) {
                $table->string('nomor_id')->nullable()->after('jenis_id');
            }
            if (!Schema::hasColumn('guru', 'status_kepegawaian')) {
                $table->string('status_kepegawaian')->default('GTY / Honor'); // PNS, GTY / Honor, PPPK
            }
            if (!Schema::hasColumn('guru', 'golongan')) {
                $table->string('golongan')->nullable(); // III/b, III/d, dll
            }
            if (!Schema::hasColumn('guru', 'is_serdik')) {
                $table->boolean('is_serdik')->default(false);
            }
            if (!Schema::hasColumn('guru', 'beban_jtm')) {
                $table->integer('beban_jtm')->default(24);
            }
            if (!Schema::hasColumn('guru', 'tugas_tambahan')) {
                $table->string('tugas_tambahan')->nullable();
            }
            if (!Schema::hasColumn('guru', 'tmt_pengangkatan')) {
                $table->date('tmt_pengangkatan')->nullable();
            }
            if (!Schema::hasColumn('guru', 'file_sk')) {
                $table->string('file_sk')->nullable();
            }
        });

        // Buat tabel riwayat_kepegawaian karena yang ada baru riwayat_kelas
        if (!Schema::hasTable('riwayat_kepegawaian')) {
            Schema::create('riwayat_kepegawaian', function (Blueprint $table) {
                $table->id();
                $table->foreignId('guru_id')->constrained('guru')->onDelete('cascade');
                $table->string('judul_riwayat');
                $table->string('nomor_sk')->nullable();
                $table->date('tanggal_riwayat');
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_kepegawaian');
        Schema::table('guru', function (Blueprint $table) {
            $table->dropColumn([
                'kategori', 'jenis_id', 'nomor_id', 'status_kepegawaian',
                'golongan', 'is_serdik', 'beban_jtm', 'tugas_tambahan',
                'tmt_pengangkatan', 'file_sk'
            ]);
        });
    }
};