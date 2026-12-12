<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            $table->dropColumn(['gaji_pokok', 'tunjangan_jabatan']);
            $table->string('no_ktp', 20)->nullable()->after('nama_lengkap');
            $table->string('npwp', 30)->nullable()->after('no_ktp');
            $table->string('tempat_lahir', 80)->nullable()->after('npwp');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('tanggal_lahir');
            $table->string('status_kawin', 10)->nullable()->after('jenis_kelamin');
            $table->string('pendidikan_terakhir', 10)->nullable()->after('status_kawin');
            $table->string('jurusan', 80)->nullable()->after('pendidikan_terakhir');
            $table->text('alamat')->nullable()->after('jurusan');
            $table->text('alamat_ktp')->nullable()->after('alamat');
            $table->string('email', 120)->nullable()->after('no_hp');
            $table->string('kontak_darurat', 30)->nullable()->after('email');
            $table->string('hubungan_kontak_darurat', 50)->nullable()->after('kontak_darurat');
            $table->string('nama_bank', 50)->nullable()->after('hubungan_kontak_darurat');
            $table->string('no_rekening', 40)->nullable()->after('nama_bank');
            $table->string('nama_rekening', 100)->nullable()->after('no_rekening');
            $table->enum('status_karyawan', ['Tetap', 'Kontrak', 'Probation', 'Freelance'])->default('Tetap')->after('kategori_kerja');
            $table->string('foto')->nullable()->after('tanggal_masuk');
        });
    }

    public function down(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            $table->dropColumn([
                'no_ktp', 'npwp', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin',
                'status_kawin', 'pendidikan_terakhir', 'jurusan', 'alamat', 'alamat_ktp',
                'email', 'kontak_darurat', 'hubungan_kontak_darurat',
                'nama_bank', 'no_rekening', 'nama_rekening', 'status_karyawan', 'foto',
            ]);
            $table->unsignedInteger('gaji_pokok')->default(0);
            $table->unsignedInteger('tunjangan_jabatan')->default(0);
        });
    }
};
