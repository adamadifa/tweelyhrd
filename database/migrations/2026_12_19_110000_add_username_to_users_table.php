<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 60)->nullable()->unique()->after('email');
        });

        $used = [];
        foreach (DB::table('users')->orderBy('id')->get(['id', 'email', 'name']) as $u) {
            $local = explode('@', (string) $u->email)[0] ?? '';
            $base = strtolower((string) preg_replace('/[^a-zA-Z0-9._-]/', '', $local));
            if ($base === '') {
                $base = 'user' . $u->id;
            }
            $candidate = $base;
            $suffix = 2;
            while (in_array($candidate, $used, true)) {
                $candidate = $base . $suffix;
                $suffix++;
            }
            $used[] = $candidate;
            DB::table('users')->where('id', $u->id)->update(['username' => $candidate]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
