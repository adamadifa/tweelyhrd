<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_tunjangan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama_tunjangan', 100);
            $table->unsignedInteger('nominal_default')->default(0);
            $table->string('keterangan', 200)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('gaji_karyawan_tunjangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->foreignId('master_tunjangan_id')->constrained('master_tunjangan')->cascadeOnDelete();
            $table->unsignedInteger('nominal')->default(0);
            $table->timestamps();
            $table->unique(['karyawan_id', 'master_tunjangan_id'], 'gk_tunjangan_unique');
        });

        // Seed 2 jenis tunjangan bawaan & migrasikan data existing dari gaji_karyawan
        $now = now();
        $idJab = DB::table('master_tunjangan')->insertGetId([
            'kode' => 'TUNJ-JAB',
            'nama_tunjangan' => 'Tunjangan Jabatan',
            'nominal_default' => 0,
            'keterangan' => 'Tunjangan struktural jabatan',
            'is_aktif' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $idLain = DB::table('master_tunjangan')->insertGetId([
            'kode' => 'TUNJ-LAIN',
            'nama_tunjangan' => 'Tunjangan Lainnya',
            'nominal_default' => 0,
            'keterangan' => 'Tunjangan tambahan / operasional',
            'is_aktif' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (DB::table('gaji_karyawan')->get() as $gk) {
            if ((int) $gk->tunjangan_jabatan > 0) {
                DB::table('gaji_karyawan_tunjangan')->insert([
                    'karyawan_id' => $gk->karyawan_id,
                    'master_tunjangan_id' => $idJab,
                    'nominal' => (int) $gk->tunjangan_jabatan,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            if ((int) $gk->tunjangan_lain > 0) {
                DB::table('gaji_karyawan_tunjangan')->insert([
                    'karyawan_id' => $gk->karyawan_id,
                    'master_tunjangan_id' => $idLain,
                    'nominal' => (int) $gk->tunjangan_lain,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gaji_karyawan_tunjangan');
        Schema::dropIfExists('master_tunjangan');
    }
};
