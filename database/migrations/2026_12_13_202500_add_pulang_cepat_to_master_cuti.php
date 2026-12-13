<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `master_cuti` MODIFY `kategori` VARCHAR(30) NOT NULL DEFAULT 'cuti'");
        } else {
            Schema::table('master_cuti', function (Blueprint $table) {
                $table->string('kategori', 30)->default('cuti')->change();
            });
        }

        if (Schema::hasTable('master_cuti') && !DB::table('master_cuti')->where('kode_cuti', 'IZIN-PULANG-CEPAT')->exists()) {
            DB::table('master_cuti')->insert([
                'kode_cuti' => 'IZIN-PULANG-CEPAT',
                'nama_cuti' => 'Izin Pulang Cepat',
                'kategori' => 'pulang_cepat',
                'kuota_hari' => 12,
                'potong_gaji' => false,
                'cek_bentrok_sedivisi' => false,
                'wajib_surat_dokter' => false,
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('master_cuti')->where('kode_cuti', 'IZIN-PULANG-CEPAT')->delete();
    }
};
