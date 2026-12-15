<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pinjaman', 'mulai_cicilan_bulan')) {
            Schema::table('pinjaman', function (Blueprint $table) {
                $table->string('mulai_cicilan_bulan', 7)->nullable()->after('cicilan_per_bulan');
            });
        }

        Schema::table('pinjaman_cicilan', function (Blueprint $table) {
            if (!Schema::hasColumn('pinjaman_cicilan', 'cicilan_ke')) {
                $table->unsignedSmallInteger('cicilan_ke')->default(1)->after('pinjaman_id');
            }
            if (!Schema::hasColumn('pinjaman_cicilan', 'status')) {
                $table->string('status', 20)->default('lunas')->after('periode_bulan');
            }
            $table->date('tanggal_bayar')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pinjaman_cicilan', function (Blueprint $table) {
            $cols = array_filter(['cicilan_ke', 'status'], fn ($c) => Schema::hasColumn('pinjaman_cicilan', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
        if (Schema::hasColumn('pinjaman', 'mulai_cicilan_bulan')) {
            Schema::table('pinjaman', function (Blueprint $table) {
                $table->dropColumn('mulai_cicilan_bulan');
            });
        }
    }
};
