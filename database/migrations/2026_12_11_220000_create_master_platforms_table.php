<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_platforms', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 80);
            $table->string('warna', 20)->default('rose');
            $table->string('ikon', 40)->default('tv');
            $table->boolean('is_aktif')->default(true);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();
        });

        DB::table('master_platforms')->insert([
            [
                'kode' => 'shopee',
                'nama' => 'Shopee Live',
                'warna' => 'orange',
                'ikon' => 'shopping-bag',
                'is_aktif' => true,
                'urutan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'tiktok',
                'nama' => 'TikTok Live',
                'warna' => 'slate',
                'ikon' => 'music-2',
                'is_aktif' => true,
                'urutan' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE host_schedules MODIFY COLUMN platform VARCHAR(50) NOT NULL DEFAULT 'shopee'");
            DB::statement("ALTER TABLE host_live_sessions MODIFY COLUMN platform VARCHAR(50) NOT NULL DEFAULT 'shopee'");
            DB::statement("ALTER TABLE host_live_reports MODIFY COLUMN platform VARCHAR(50) NOT NULL DEFAULT 'shopee'");
        } else {
            Schema::table('host_schedules', fn (Blueprint $t) => $t->string('platform', 50)->default('shopee')->change());
            Schema::table('host_live_sessions', fn (Blueprint $t) => $t->string('platform', 50)->default('shopee')->change());
            Schema::table('host_live_reports', fn (Blueprint $t) => $t->string('platform', 50)->default('shopee')->change());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('master_platforms');
    }
};
