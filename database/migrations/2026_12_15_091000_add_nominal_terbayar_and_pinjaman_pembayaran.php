<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pinjaman_cicilan', 'nominal_terbayar')) {
            Schema::table('pinjaman_cicilan', function (Blueprint $table) {
                $table->unsignedInteger('nominal_terbayar')->default(0)->after('nominal');
            });
            DB::table('pinjaman_cicilan')
                ->where('status', 'lunas')
                ->update(['nominal_terbayar' => DB::raw('nominal')]);
        }

        if (!Schema::hasTable('pinjaman_pembayaran')) {
            Schema::create('pinjaman_pembayaran', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pinjaman_id')->constrained('pinjaman')->cascadeOnDelete();
                $table->date('tanggal_bayar');
                $table->unsignedInteger('nominal');
                $table->string('keterangan', 150)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pinjaman_pembayaran');
        if (Schema::hasColumn('pinjaman_cicilan', 'nominal_terbayar')) {
            Schema::table('pinjaman_cicilan', function (Blueprint $table) {
                $table->dropColumn('nominal_terbayar');
            });
        }
    }
};
