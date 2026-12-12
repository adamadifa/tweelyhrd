<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisi', function (Blueprint $table) {
            $table->boolean('is_warehouse')->default(false)->after('nama_divisi');
        });

        DB::table('divisi')->where('kode_divisi', 'WHS')->update(['is_warehouse' => true]);
    }

    public function down(): void
    {
        Schema::table('divisi', function (Blueprint $table) {
            $table->dropColumn('is_warehouse');
        });
    }
};
