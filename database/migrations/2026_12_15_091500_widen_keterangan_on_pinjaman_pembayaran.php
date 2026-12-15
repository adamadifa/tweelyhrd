<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman_pembayaran', function (Blueprint $table) {
            $table->string('keterangan', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pinjaman_pembayaran', function (Blueprint $table) {
            $table->string('keterangan', 150)->nullable()->change();
        });
    }
};
