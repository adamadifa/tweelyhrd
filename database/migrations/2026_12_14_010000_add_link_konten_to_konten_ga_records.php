<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konten_ga_records', function (Blueprint $table) {
            if (!Schema::hasColumn('konten_ga_records', 'link_konten')) {
                $table->string('link_konten', 500)->nullable()->after('judul_atau_link');
            }
            if (!Schema::hasColumn('konten_ga_records', 'platform')) {
                $table->string('platform', 30)->nullable()->after('link_konten');
            }
        });
    }

    public function down(): void
    {
        Schema::table('konten_ga_records', function (Blueprint $table) {
            $cols = array_filter(['link_konten', 'platform'], fn ($c) => Schema::hasColumn('konten_ga_records', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
