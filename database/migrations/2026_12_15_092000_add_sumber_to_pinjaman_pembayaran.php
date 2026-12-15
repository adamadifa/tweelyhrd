<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman_pembayaran', function (Blueprint $table) {
            if (!Schema::hasColumn('pinjaman_pembayaran', 'sumber')) {
                $table->string('sumber', 20)->default('manual')->after('nominal');
            }
            if (!Schema::hasColumn('pinjaman_pembayaran', 'periode_gaji')) {
                $table->string('periode_gaji', 7)->nullable()->after('sumber');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pinjaman_pembayaran', function (Blueprint $table) {
            $cols = array_filter(['sumber', 'periode_gaji'], fn ($c) => Schema::hasColumn('pinjaman_pembayaran', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
