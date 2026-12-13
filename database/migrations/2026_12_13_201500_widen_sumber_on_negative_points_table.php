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
            DB::statement("ALTER TABLE `negative_points` MODIFY `sumber` VARCHAR(50) NOT NULL DEFAULT 'manual'");
        } else {
            Schema::table('negative_points', function (Blueprint $table) {
                $table->string('sumber', 50)->default('manual')->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `negative_points` MODIFY `sumber` ENUM('manual','otomatis_telat','otomatis_izin','jadwal_kosong') NOT NULL DEFAULT 'manual'");
        }
    }
};
