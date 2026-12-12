<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->unsignedSmallInteger('menit_telat')->default(0);
            $table->enum('status', ['hadir', 'setengah_hari', 'izin', 'sakit', 'cuti', 'alpha'])->default('hadir');
            $table->string('keterangan', 200)->nullable();
            $table->timestamps();
            $table->unique(['karyawan_id', 'tanggal']);
        });

        Schema::create('host_schedules', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->enum('platform', ['shopee', 'tiktok'])->default('shopee');
            $table->foreignId('host_shift_id')->constrained('host_shifts')->cascadeOnDelete();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->enum('status', ['terjadwal', 'selesai', 'kosong', 'dibatalkan'])->default('terjadwal');
            $table->foreignId('backup_oleh_karyawan_id')->nullable()->constrained('karyawan')->nullOnDelete();
            $table->enum('backup_tipe', ['none', 'host_lain', 'staff_kantor', 'freelancer'])->default('none');
            $table->string('catatan', 200)->nullable();
            $table->timestamps();
            $table->unique(['tanggal', 'platform', 'host_shift_id'], 'host_sched_unique');
        });

        Schema::create('host_live_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_schedule_id')->nullable()->constrained('host_schedules')->nullOnDelete();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->foreignId('host_shift_id')->constrained('host_shifts')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('platform', ['shopee', 'tiktok'])->default('shopee');
            $table->dateTime('jam_checkin')->nullable();
            $table->dateTime('jam_checkout')->nullable();
            $table->unsignedSmallInteger('menit_telat')->default(0);
            $table->unsignedSmallInteger('durasi_menit_aktual')->default(180);
            $table->enum('status_selesai', ['penuh', 'pulang_cepat_sakit', 'pulang_cepat_lain'])->default('penuh');
            $table->unsignedInteger('tarif_shift_berlaku')->default(0);
            $table->unsignedInteger('upah_terhitung')->default(0);
            $table->string('catatan', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('izin_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->enum('jenis', ['izin', 'sakit', 'cuti_menikah', 'cuti_melahirkan', 'cuti_tahunan'])->default('izin');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('durasi_tipe', ['penuh', 'setengah_hari'])->default('penuh');
            $table->boolean('ada_surat_dokter')->default(false);
            $table->string('lampiran')->nullable();
            $table->text('alasan')->nullable();
            $table->enum('status', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->text('peringatan_sop')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pinjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->date('tanggal_pinjam');
            $table->unsignedInteger('jumlah_pinjaman');
            $table->unsignedInteger('cicilan_per_bulan');
            $table->unsignedInteger('sisa_pinjaman');
            $table->enum('status', ['aktif', 'lunas'])->default('aktif');
            $table->string('keterangan', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('pinjaman_cicilan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pinjaman_id')->constrained('pinjaman')->cascadeOnDelete();
            $table->date('tanggal_bayar');
            $table->unsignedInteger('nominal');
            $table->string('periode_bulan', 7)->nullable(); // YYYY-MM
            $table->string('keterangan', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pinjaman_cicilan');
        Schema::dropIfExists('pinjaman');
        Schema::dropIfExists('izin_pengajuan');
        Schema::dropIfExists('host_live_sessions');
        Schema::dropIfExists('host_schedules');
        Schema::dropIfExists('presensi');
    }
};
