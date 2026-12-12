<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_sop', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama_kategori', 100);
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->string('ringkasan_aturan', 160)->nullable();
            $table->string('warna_badge', 20)->default('rose');
            $table->string('ikon', 40)->default('layers');
            $table->text('keterangan')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        // Ubah ENUM menjadi string(40) agar fleksibel mengikuti master kategori_sop
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `jabatan` MODIFY `kategori_default` VARCHAR(40) NOT NULL DEFAULT 'staff_kantor'");
            DB::statement("ALTER TABLE `karyawan` MODIFY `kategori_kerja` VARCHAR(40) NOT NULL DEFAULT 'staff_kantor'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `jabatan` MODIFY `kategori_default` ENUM('staff_kantor', 'content_creator', 'host_live') NOT NULL DEFAULT 'staff_kantor'");
            DB::statement("ALTER TABLE `karyawan` MODIFY `kategori_kerja` ENUM('staff_kantor', 'content_creator', 'host_live') NOT NULL DEFAULT 'staff_kantor'");
        }

        Schema::dropIfExists('kategori_sop');
    }
};
