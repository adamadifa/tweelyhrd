<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gaji_karyawan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->unique()->constrained('karyawan')->cascadeOnDelete();
            $table->unsignedInteger('gaji_pokok')->default(0);
            $table->unsignedInteger('tunjangan_jabatan')->default(0);
            $table->unsignedInteger('tunjangan_lain')->default(0);
            $table->unsignedTinyInteger('pembagi_harian')->default(26);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->string('kode_periode', 7)->unique(); // YYYY-MM
            $table->string('nama_periode', 80);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('slip_gaji', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->enum('mode_gaji', ['bulanan', 'per_shift_host'])->default('bulanan');
            $table->unsignedInteger('gaji_pokok')->default(0);
            $table->unsignedInteger('tunjangan')->default(0);
            $table->unsignedInteger('total_pendapatan_lain')->default(0);
            $table->unsignedInteger('total_potongan')->default(0);
            $table->integer('penyesuaian_nominal')->default(0);
            $table->string('penyesuaian_alasan', 250)->nullable();
            $table->integer('gaji_bersih')->default(0);
            $table->decimal('nilai_kpi', 5, 2)->nullable();
            $table->unsignedInteger('sisa_pinjaman')->default(0);
            $table->text('catatan_evaluasi')->nullable();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->timestamps();

            $table->unique(['payroll_period_id', 'karyawan_id'], 'uniq_slip_period_kar');
            $table->index(['payroll_period_id', 'mode_gaji'], 'idx_slip_period_mode');
        });

        Schema::create('slip_gaji_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slip_gaji_id')->constrained('slip_gaji')->cascadeOnDelete();
            $table->enum('tipe', ['pendapatan', 'potongan']);
            $table->string('kode', 40)->nullable();
            $table->string('nama_item', 120);
            $table->decimal('qty', 8, 2)->default(1);
            $table->unsignedInteger('nominal_satuan')->default(0);
            $table->unsignedInteger('subtotal')->default(0);
            $table->string('keterangan', 200)->nullable();
            $table->timestamps();

            $table->index(['slip_gaji_id', 'tipe'], 'idx_slip_item_tipe');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slip_gaji_items');
        Schema::dropIfExists('slip_gaji');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('gaji_karyawan');
    }
};
