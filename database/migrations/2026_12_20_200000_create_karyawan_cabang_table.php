<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_cabang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->cascadeOnDelete();
            $table->foreignId('cabang_id')->constrained('cabang')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['karyawan_id', 'cabang_id']);
        });

        $now = now();
        $rows = DB::table('karyawan')
            ->whereNotNull('cabang_id')
            ->get(['id', 'cabang_id'])
            ->map(fn ($k) => [
                'karyawan_id' => $k->id,
                'cabang_id' => $k->cabang_id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if (!empty($rows)) {
            DB::table('karyawan_cabang')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_cabang');
    }
};
