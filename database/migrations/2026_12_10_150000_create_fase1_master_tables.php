<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_perusahaan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aplikasi', 80)->default('Tweely HRD');
            $table->string('nama_perusahaan', 120)->default('CV Tweely Jaya Group');
            $table->text('alamat')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('logo')->nullable();
            $table->string('theme_color_1', 20)->default('#C2185B');
            $table->string('theme_color_2', 20)->default('#880E4F');
            $table->unsignedInteger('nilai_per_poin')->default(5000);
            $table->unsignedSmallInteger('batas_telat_kpi_menit')->default(125);
            $table->string('nama_owner', 100)->default('Rifka Fitriani Tanzil, S.E');
            $table->string('nama_ceo', 100)->default('Dian Iskandar, S.Pi');
            $table->string('nama_hrd', 100)->default('Salma Fakhiroh, S.Pd');
            $table->timestamps();
        });

        Schema::create('divisi', function (Blueprint $table) {
            $table->id();
            $table->string('kode_divisi', 10)->unique();
            $table->string('nama_divisi', 80);
            $table->timestamps();
        });

        Schema::create('jabatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('divisi_id')->nullable()->constrained('divisi')->nullOnDelete();
            $table->string('kode_jabatan', 15)->unique();
            $table->string('nama_jabatan', 100);
            $table->enum('kategori_default', ['staff_kantor', 'content_creator', 'host_live'])->default('staff_kantor');
            $table->timestamps();
        });

        Schema::create('karyawan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('divisi_id')->nullable()->constrained('divisi')->nullOnDelete();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->string('nik', 30)->unique();
            $table->string('nama_lengkap', 120);
            $table->string('no_hp', 25)->nullable();
            $table->enum('kategori_kerja', ['staff_kantor', 'content_creator', 'host_live'])->default('staff_kantor');
            $table->unsignedInteger('gaji_pokok')->default(0);
            $table->unsignedInteger('tunjangan_jabatan')->default(0);
            $table->date('tanggal_masuk')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('host_shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('shift_ke')->unique();
            $table->string('nama_shift', 50);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedTinyInteger('durasi_jam')->default(3);
            $table->unsignedInteger('upah_default')->default(40000);
            $table->boolean('lintas_hari')->default(false);
            $table->string('kode_petugas_default', 10)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('host_shift_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->foreignId('host_shift_id')->constrained('host_shifts')->cascadeOnDelete();
            $table->unsignedInteger('upah_khusus');
            $table->string('keterangan', 150)->nullable();
            $table->timestamps();
            $table->unique(['karyawan_id', 'host_shift_id']);
        });

        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('nama_libur', 120);
            $table->enum('cakupan_karyawan', ['semua', 'kecuali_host', 'staff_kantor_saja'])->default('staff_kantor_saja');
            $table->string('keterangan', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('hari_larangan_izin', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aturan', 120);
            $table->enum('tipe_aturan', ['hari_mingguan', 'tanggal_kembar', 'tanggal_khusus'])->default('hari_mingguan');
            $table->unsignedTinyInteger('hari_ke')->nullable(); // 1=Senin .. 7=Minggu
            $table->date('tanggal_khusus')->nullable();
            $table->string('berlaku_untuk', 150);
            $table->string('dikecualikan', 200)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_larangan_izin');
        Schema::dropIfExists('hari_libur');
        Schema::dropIfExists('host_shift_rates');
        Schema::dropIfExists('host_shifts');
        Schema::dropIfExists('karyawan');
        Schema::dropIfExists('jabatan');
        Schema::dropIfExists('divisi');
        Schema::dropIfExists('pengaturan_perusahaan');
    }
};
