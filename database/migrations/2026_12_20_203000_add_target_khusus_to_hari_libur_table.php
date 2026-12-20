<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hari_libur', function (Blueprint $table) {
            $table->string('cakupan_karyawan', 40)->default('staff_kantor_saja')->change();
            $table->text('target_khusus')->nullable()->after('cakupan_karyawan');
        });
    }

    public function down(): void
    {
        Schema::table('hari_libur', function (Blueprint $table) {
            $table->dropColumn('target_khusus');
        });
    }
};
