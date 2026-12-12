<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cabang', function (Blueprint $table) {
            $table->id();
            $table->string('kode_cabang', 15)->unique();
            $table->string('nama_cabang', 100);
            $table->string('alamat_cabang', 250)->nullable();
            $table->string('telepon_cabang', 30)->nullable();
            $table->string('lokasi_cabang', 100)->default('-7.327400,108.220700'); // lat,lng
            $table->unsignedSmallInteger('radius_cabang')->default(100); // meter
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        $cabangId = DB::table('cabang')->insertGetId([
            'kode_cabang' => 'TSM-PUSAT',
            'nama_cabang' => 'Kantor Pusat Tasikmalaya',
            'alamat_cabang' => 'Jl. Salamnunggal No. 3a, Parakannyasag, Indihiang, Kota Tasikmalaya',
            'telepon_cabang' => '0895325401468',
            'lokasi_cabang' => '-7.327400,108.220700',
            'radius_cabang' => 100,
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('karyawan', function (Blueprint $table) {
            $table->foreignId('cabang_id')->nullable()->after('jabatan_id')->constrained('cabang')->nullOnDelete();
        });

        DB::table('karyawan')->whereNull('cabang_id')->update(['cabang_id' => $cabangId]);

        Schema::table('presensi', function (Blueprint $table) {
            $table->unsignedInteger('jarak_meter')->nullable()->after('lokasi_pulang');
        });
    }

    public function down(): void
    {
        Schema::table('presensi', fn (Blueprint $t) => $t->dropColumn('jarak_meter'));
        Schema::table('karyawan', fn (Blueprint $t) => $t->dropConstrainedForeignId('cabang_id'));
        Schema::dropIfExists('cabang');
    }
};
