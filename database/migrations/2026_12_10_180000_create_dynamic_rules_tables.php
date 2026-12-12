<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_keterlambatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aturan', 100);
            $table->unsignedSmallInteger('menit_min')->default(0);
            $table->unsignedSmallInteger('menit_max')->nullable(); // null = tidak terbatas (berkelanjutan)
            $table->unsignedSmallInteger('poin')->default(1);
            $table->unsignedSmallInteger('kelipatan_menit')->nullable(); // misal tiap +5 menit
            $table->unsignedSmallInteger('poin_per_kelipatan')->nullable();
            $table->enum('berlaku_untuk', ['semua', 'staff_kantor', 'content_creator', 'host_live'])->default('semua');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('master_pelanggaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama_pelanggaran', 120);
            $table->unsignedSmallInteger('poin_default')->default(1);
            $table->boolean('is_otomatis')->default(false);
            $table->string('keterangan', 200)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('master_cuti', function (Blueprint $table) {
            $table->id();
            $table->string('kode_cuti', 20)->unique();
            $table->string('nama_cuti', 100);
            $table->unsignedSmallInteger('kuota_hari')->default(1);
            $table->boolean('potong_gaji')->default(false);
            $table->boolean('cek_bentrok_sedivisi')->default(true);
            $table->boolean('wajib_surat_dokter')->default(false);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('aturan_kompensasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama_aturan', 120);
            $table->enum('jenis', ['bonus', 'potongan', 'tunjangan', 'lainnya'])->default('bonus');
            $table->unsignedInteger('nominal')->default(0);
            $table->string('satuan', 40)->nullable(); // per pcs, per konten, per event, per temuan, dll
            $table->unsignedSmallInteger('toleransi')->default(0); // misal warehouse toleransi 1 temuan
            $table->string('keterangan', 250)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('hari_libur', function (Blueprint $table) {
            $table->boolean('is_aktif')->default(true)->after('keterangan');
        });

        Schema::table('host_shift_rates', function (Blueprint $table) {
            $table->boolean('is_aktif')->default(true)->after('keterangan');
        });
    }

    public function down(): void
    {
        Schema::table('host_shift_rates', fn (Blueprint $t) => $t->dropColumn('is_aktif'));
        Schema::table('hari_libur', fn (Blueprint $t) => $t->dropColumn('is_aktif'));
        Schema::dropIfExists('aturan_kompensasi');
        Schema::dropIfExists('master_cuti');
        Schema::dropIfExists('master_pelanggaran');
        Schema::dropIfExists('aturan_keterlambatan');
    }
};
