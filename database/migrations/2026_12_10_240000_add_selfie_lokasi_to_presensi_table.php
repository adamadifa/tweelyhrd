<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->string('foto_masuk')->nullable()->after('jam_pulang');
            $table->string('foto_pulang')->nullable()->after('foto_masuk');
            $table->string('lokasi_masuk', 100)->nullable()->after('foto_pulang');
            $table->string('lokasi_pulang', 100)->nullable()->after('lokasi_masuk');
        });

        Schema::table('host_live_sessions', function (Blueprint $table) {
            $table->string('foto_checkin')->nullable()->after('jam_checkout');
        });
    }

    public function down(): void
    {
        Schema::table('host_live_sessions', fn (Blueprint $t) => $t->dropColumn('foto_checkin'));
        Schema::table('presensi', fn (Blueprint $t) => $t->dropColumn(['foto_masuk', 'foto_pulang', 'lokasi_masuk', 'lokasi_pulang']));
    }
};
