<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jabatan_id')->unique()->constrained('jabatan')->cascadeOnDelete();
            $table->string('nama_template', 120);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kpi_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_template_id')->constrained('kpi_templates')->cascadeOnDelete();
            $table->string('nama_indikator', 150);
            $table->decimal('bobot', 5, 2)->default(0); // total 100%
            $table->decimal('target', 10, 2)->default(100);
            $table->string('satuan', 30)->default('%');
            $table->enum('jenis_target', ['minimal', 'maksimal'])->default('minimal');
            $table->enum('batas_skor', ['cap_100', 'unlimited'])->default('cap_100');
            $table->enum('sumber_data', [
                'manual',
                'absensi_telat',
                'absensi_hadir',
                'host_live_qty',
                'host_live_konten',
                'host_live_tap',
                'host_live_ga',
                'host_kosong',
            ])->default('manual');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['kpi_template_id', 'is_aktif'], 'idx_kpi_tpl_item_aktif');
        });

        Schema::create('kpi_penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->foreignId('kpi_template_id')->nullable()->constrained('kpi_templates')->nullOnDelete();
            $table->string('periode_bulan', 7); // YYYY-MM
            $table->decimal('skor_akhir', 6, 2)->default(0);
            $table->string('grade', 10)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['karyawan_id', 'periode_bulan'], 'uniq_kpi_kar_bln');
            $table->index('periode_bulan', 'idx_kpi_bln');
        });

        Schema::create('kpi_penilaian_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_penilaian_id')->constrained('kpi_penilaian')->cascadeOnDelete();
            $table->foreignId('kpi_template_item_id')->nullable()->constrained('kpi_template_items')->nullOnDelete();
            $table->string('nama_indikator', 150);
            $table->decimal('bobot', 5, 2)->default(0);
            $table->decimal('target', 10, 2)->default(0);
            $table->decimal('realisasi', 10, 2)->default(0);
            $table->decimal('skor', 6, 2)->default(0);
            $table->decimal('skor_terbobot', 6, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_penilaian_items');
        Schema::dropIfExists('kpi_penilaian');
        Schema::dropIfExists('kpi_template_items');
        Schema::dropIfExists('kpi_templates');
    }
};
