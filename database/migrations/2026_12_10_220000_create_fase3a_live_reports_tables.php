<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('host_live_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_live_session_id')->nullable()->constrained('host_live_sessions')->nullOnDelete();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('platform', ['shopee', 'tiktok'])->default('shopee');
            $table->unsignedInteger('qty_terjual')->default(0);
            $table->boolean('is_cohost')->default(false);
            $table->decimal('qty_efektif', 8, 2)->default(0); // dibagi 2 jika cohost
            $table->unsignedInteger('tap_layar')->default(0);
            $table->string('screenshot')->nullable();
            $table->enum('status', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('catatan', 200)->nullable();
            $table->timestamps();

            $table->index(['karyawan_id', 'tanggal'], 'idx_hlr_kar_tgl');
            $table->index(['status', 'tanggal'], 'idx_hlr_status_tgl');
        });

        Schema::create('konten_ga_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('periode_bulan', 7); // YYYY-MM
            $table->enum('jenis', ['konten', 'bonus_fyp', 'tema_konten', 'tip_ga'])->default('konten');
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('nominal_satuan')->default(0);
            $table->unsignedInteger('total_nominal')->default(0);
            $table->string('judul_atau_link', 250)->nullable();
            $table->enum('status', ['pending', 'disetujui', 'ditolak'])->default('disetujui');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['karyawan_id', 'periode_bulan'], 'idx_kgr_kar_bln');
            $table->index(['periode_bulan', 'jenis'], 'idx_kgr_bln_jenis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konten_ga_records');
        Schema::dropIfExists('host_live_reports');
    }
};
