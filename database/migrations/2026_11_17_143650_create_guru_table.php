<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // 1. Identitas Utama PTK (Kolom 1 - 9 Excel Dapodik)
            $table->string('nama_lengkap');
            $table->string('nuptk', 30)->nullable()->unique();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nik', 20)->nullable()->unique();
            $table->string('no_kk', 20)->nullable();

            $table->unsignedBigInteger('id_jenis_kelamin');
            $table->foreign('id_jenis_kelamin')
                  ->references('id_jenis_kelamin')
                  ->on('jenis_kelamin')
                  ->restrictOnDelete();

            // (Catatan: id_agama ditambahkan oleh migration 2026_12_01_084037_add_id_agama_to_guru_table)
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('kewarganegaraan', 10)->default('ID');
            $table->string('nama_ibu_kandung')->nullable();

            // 2. Alamat & Kontak (Kolom 10 - 19 & 48 - 49 Excel Dapodik)
            $table->text('alamat')->nullable(); // Alamat Jalan
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('dusun')->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->string('lintang', 30)->nullable();
            $table->string('bujur', 30)->nullable();
            $table->string('telepon', 20)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('email')->nullable();

            // 3. Data Kepegawaian & SK (Kolom 7-8, 20-27, 33, 46-47 Excel Dapodik)
            $table->string('status_kepegawaian', 50)->default('PNS'); // PNS, PPPK, Guru Honor Sekolah, dll.
            $table->string('jenis_ptk', 50)->default('Guru'); // Kepala Sekolah, Guru, Tenaga Kependidikan
            $table->string('tugas_tambahan')->nullable(); // cth: Pelaksana PBJ, Koordinator P5
            $table->string('sk_cpns', 100)->nullable();
            $table->date('tanggal_cpns')->nullable();
            $table->string('sk_pengangkatan', 100)->nullable();
            $table->date('tmt_pengangkatan')->nullable();
            $table->string('lembaga_pengangkatan', 100)->nullable(); // cth: Pemerintah Kab/Kota, Kepala Sekolah
            $table->string('pangkat_golongan', 30)->nullable(); // cth: III/d, III/b, IX
            $table->date('tmt_pns')->nullable();
            $table->string('sumber_gaji', 100)->nullable(); // cth: APBD Kabupaten/Kota, APBN, Sekolah
            $table->string('karpeg', 50)->nullable();
            $table->string('karis_karsu', 50)->nullable();

            // 4. Kompetensi & Kepemimpinan (Kolom 34 - 37 & 50 Excel Dapodik)
            $table->boolean('sudah_lisensi_kepsek')->default(false);
            $table->string('nuks', 50)->nullable();
            $table->boolean('pernah_diklat_kepengawasan')->default(false);
            $table->boolean('keahlian_braille')->default(false);
            $table->boolean('keahlian_bahasa_isyarat')->default(false);

            // 5. Data Keluarga / Pasangan (Kolom 29 - 32 Excel Dapodik)
            $table->string('status_perkawinan', 30)->nullable(); // Kawin, Belum Kawin, Janda/Duda
            $table->string('nama_suami_istri')->nullable();
            $table->string('nip_suami_istri', 30)->nullable();
            $table->string('pekerjaan_suami_istri', 100)->nullable();

            // 6. Data Pajak & Rekening Gaji (Kolom 38 - 43 Excel Dapodik)
            $table->string('npwp', 30)->nullable();
            $table->string('nama_wajib_pajak')->nullable();
            $table->string('bank', 50)->nullable();
            $table->string('nomor_rekening_bank', 50)->nullable();
            $table->string('rekening_atas_nama')->nullable();

            // 7. Riwayat Tambahan (Sesuai Tab Profil Detail PTK di Wireframe)
            $table->text('riwayat_pendidikan')->nullable();
            $table->text('diklat')->nullable();
            $table->text('penghargaan')->nullable();
            $table->text('beasiswa')->nullable();
            $table->text('tunjangan')->nullable();

            // 8. Kompatibilitas Web Profile Sekolah
            $table->string('jabatan')->nullable();
            $table->string('mapel')->nullable();
            $table->string('foto')->nullable();
            $table->boolean('is_aktif')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guru');
    }
};