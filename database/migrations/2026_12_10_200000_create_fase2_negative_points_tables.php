<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('negative_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->foreignId('master_pelanggaran_id')->nullable()->constrained('master_pelanggaran')->nullOnDelete();
            $table->date('tanggal');
            $table->string('periode_bulan', 7); // YYYY-MM
            $table->unsignedSmallInteger('poin')->default(1);
            $table->unsignedInteger('nilai_rupiah')->default(0);
            $table->enum('sumber', ['manual', 'otomatis_telat', 'otomatis_izin', 'jadwal_kosong'])->default('manual');
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->string('keterangan', 250)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['karyawan_id', 'periode_bulan'], 'idx_np_kar_bln');
            $table->index(['periode_bulan', 'sumber'], 'idx_np_bln_sumber');
        });

        Schema::create('warehouse_denda', function (Blueprint $table) {
            $table->id();
            $table->string('periode_bulan', 7); // YYYY-MM
            $table->date('tanggal_temuan');
            $table->unsignedSmallInteger('jumlah_temuan')->default(0);
            $table->unsignedSmallInteger('toleransi')->default(1);
            $table->unsignedInteger('denda_per_temuan')->default(30000);
            $table->unsignedSmallInteger('jumlah_anggota')->default(1);
            $table->unsignedInteger('total_denda')->default(0);
            $table->unsignedInteger('denda_per_orang')->default(0);
            $table->string('keterangan', 250)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('periode_bulan', 'idx_wh_denda_bln');
        });

        Schema::create('warehouse_denda_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_denda_id')->constrained('warehouse_denda')->cascadeOnDelete();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->unsignedInteger('nominal_potongan')->default(0);
            $table->timestamps();

            $table->unique(['warehouse_denda_id', 'karyawan_id'], 'uniq_wh_denda_kar');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_denda_items');
        Schema::dropIfExists('warehouse_denda');
        Schema::dropIfExists('negative_points');
    }
};
