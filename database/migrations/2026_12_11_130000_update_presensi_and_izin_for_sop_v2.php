<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->time('jam_istirahat_keluar')->nullable()->after('jam_masuk');
            $table->time('jam_istirahat_masuk')->nullable()->after('jam_istirahat_keluar');
            $table->unsignedSmallInteger('menit_lembur')->default(0)->after('menit_telat');
            $table->boolean('is_pulang_cepat_tanpa_izin')->default(false)->after('menit_lembur');
        });

        Schema::table('izin_pengajuan', function (Blueprint $table) {
            $table->boolean('is_hari_larangan')->default(false)->after('ada_surat_dokter');
            $table->boolean('is_bentrok_sedivisi')->default(false)->after('is_hari_larangan');
            $table->boolean('is_telat_pengajuan')->default(false)->after('is_bentrok_sedivisi');
        });
    }

    public function down(): void
    {
        Schema::table('izin_pengajuan', function (Blueprint $table) {
            $table->dropColumn(['is_hari_larangan', 'is_bentrok_sedivisi', 'is_telat_pengajuan']);
        });

        Schema::table('presensi', function (Blueprint $table) {
            $table->dropColumn([
                'jam_istirahat_keluar',
                'jam_istirahat_masuk',
                'menit_lembur',
                'is_pulang_cepat_tanpa_izin',
            ]);
        });
    }
};
