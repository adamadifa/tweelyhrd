<?php

use App\Models\AturanKebijakan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('presensi', 'jam_kerja_id')) {
            Schema::table('presensi', function (Blueprint $table) {
                $table->foreignId('jam_kerja_id')
                    ->nullable()
                    ->after('karyawan_id')
                    ->constrained('jam_kerja')
                    ->nullOnDelete();
            });
        }

        AturanKebijakan::firstOrCreate(
            ['key' => 'staff_default_jam_kerja_id'],
            [
                'grup' => 'absensi',
                'label' => 'Default Shift Jam Kerja Staff/Manajemen',
                'nilai' => '',
                'tipe' => 'select',
                'opsi' => null,
                'keterangan' => 'Pilih preset shift dari Master Jam Kerja sebagai jadwal default Staff/Manajemen (jika tidak ada jadwal mingguan/tanggal).',
                'is_aktif' => true,
            ]
        );

        AturanKebijakan::firstOrCreate(
            ['key' => 'cc_default_jam_kerja_id'],
            [
                'grup' => 'content_creator',
                'label' => 'Default Shift Jam Kerja Content Creator',
                'nilai' => '',
                'tipe' => 'select',
                'opsi' => null,
                'keterangan' => 'Pilih preset shift dari Master Jam Kerja sebagai jadwal default Content Creator.',
                'is_aktif' => true,
            ]
        );
    }

    public function down(): void
    {
        if (Schema::hasColumn('presensi', 'jam_kerja_id')) {
            Schema::table('presensi', function (Blueprint $table) {
                $table->dropConstrainedForeignId('jam_kerja_id');
            });
        }
        AturanKebijakan::whereIn('key', ['staff_default_jam_kerja_id', 'cc_default_jam_kerja_id'])->delete();
    }
};
