<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('host_live_sessions', function (Blueprint $table) {
            $table->string('foto_checkout')->nullable()->after('foto_checkin');
        });
    }

    public function down(): void
    {
        Schema::table('host_live_sessions', function (Blueprint $table) {
            $table->dropColumn('foto_checkout');
        });
    }
};
