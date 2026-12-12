<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_kebijakan', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('grup', 40)->index();
            $table->string('label', 120);
            $table->enum('tipe', ['boolean', 'integer', 'string', 'select'])->default('string');
            $table->string('nilai', 100)->default('');
            $table->json('opsi')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->string('keterangan', 250)->nullable();
            $table->timestamps();
        });

        Schema::table('master_pelanggaran', function (Blueprint $table) {
            $table->string('kategori_pelanggaran', 40)->default('staff_kantor')->after('kode');
        });

        // Nonaktifkan default cuti tahunan pribadi sesuai SOP E1
        DB::table('master_cuti')->where('kode_cuti', 'CUTI-TAHUN')->update(['is_aktif' => false]);
    }

    public function down(): void
    {
        Schema::table('master_pelanggaran', function (Blueprint $table) {
            $table->dropColumn('kategori_pelanggaran');
        });

        Schema::dropIfExists('aturan_kebijakan');
    }
};
