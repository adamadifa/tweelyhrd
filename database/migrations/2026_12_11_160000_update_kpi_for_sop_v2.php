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
            DB::statement("ALTER TABLE `kpi_template_items` MODIFY `sumber_data` VARCHAR(40) NOT NULL DEFAULT 'manual'");
        } else {
            Schema::table('kpi_template_items', function (Blueprint $table) {
                $table->string('sumber_data', 40)->default('manual')->change();
            });
        }

        Schema::create('kpi_omset_perusahaan', function (Blueprint $table) {
            $table->id();
            $table->string('periode_bulan', 7)->unique();
            $table->unsignedInteger('total_penjualan_pcs')->default(0);
            $table->unsignedInteger('target_penjualan_pcs')->default(50000);
            $table->string('keterangan', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_omset_perusahaan');

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `kpi_template_items` MODIFY `sumber_data` ENUM('manual','absensi_telat','absensi_hadir','host_live_qty','host_live_konten','host_live_tap','host_live_ga','host_kosong') NOT NULL DEFAULT 'manual'");
        }
    }
};
