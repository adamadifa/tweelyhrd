<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jam_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 100);
            $table->time('jam_masuk');
            $table->time('jam_istirahat_keluar')->nullable();
            $table->time('jam_istirahat_masuk')->nullable();
            $table->time('jam_pulang');
            $table->boolean('lintas_hari')->default(false);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('jadwal_kerja_mingguan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari_ke'); // 1=Senin .. 7=Minggu
            $table->foreignId('jam_kerja_id')->nullable()->constrained('jam_kerja')->nullOnDelete();
            $table->boolean('is_libur')->default(false);
            $table->timestamps();

            $table->unique(['karyawan_id', 'hari_ke'], 'jkm_kar_hari_unique');
        });

        Schema::create('jadwal_kerja_tanggal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->foreignId('jam_kerja_id')->nullable()->constrained('jam_kerja')->nullOnDelete();
            $table->boolean('is_libur')->default(false);
            $table->string('catatan', 150)->nullable();
            $table->timestamps();

            $table->unique(['karyawan_id', 'tanggal'], 'jkt_kar_tgl_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kerja_tanggal');
        Schema::dropIfExists('jadwal_kerja_mingguan');
        Schema::dropIfExists('jam_kerja');
    }
};
