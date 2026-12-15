<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('konten_ga_records', function (Blueprint $table) {
            if (!Schema::hasColumn('konten_ga_records', 'likes')) {
                $table->unsignedInteger('likes')->default(0)->after('views');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE konten_ga_records MODIFY COLUMN jenis VARCHAR(30) NOT NULL DEFAULT 'konten'");
        } else {
            Schema::table('konten_ga_records', function (Blueprint $table) {
                $table->string('jenis', 30)->default('konten')->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('konten_ga_records', function (Blueprint $table) {
            if (Schema::hasColumn('konten_ga_records', 'likes')) {
                $table->dropColumn('likes');
            }
        });
    }
};
