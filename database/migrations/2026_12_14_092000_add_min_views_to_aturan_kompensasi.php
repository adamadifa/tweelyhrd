<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('aturan_kompensasi', 'min_views')) {
            Schema::table('aturan_kompensasi', function (Blueprint $table) {
                $table->unsignedBigInteger('min_views')->default(0)->after('toleransi');
            });
        }

        DB::table('aturan_kompensasi')->where('kode', 'FYP-50K')->update(['min_views' => 50000]);
        DB::table('aturan_kompensasi')->where('kode', 'FYP-100K')->update(['min_views' => 100000]);
        DB::table('aturan_kompensasi')->where('kode', 'FYP-1JT')->update(['min_views' => 1000000]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('aturan_kompensasi', 'min_views')) {
            Schema::table('aturan_kompensasi', function (Blueprint $table) {
                $table->dropColumn('min_views');
            });
        }
    }
};
