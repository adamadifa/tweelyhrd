<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom kategori terindeks di master_cuti agar grouping tidak pakai LIKE 'CUTI-%'
        if (!Schema::hasColumn('master_cuti', 'kategori')) {
            Schema::table('master_cuti', function (Blueprint $table) {
                $table->enum('kategori', ['izin', 'sakit', 'cuti'])->default('cuti')->after('nama_cuti');
                $table->index(['kategori', 'is_aktif'], 'idx_master_cuti_kat_aktif');
            });
        }

        // Backfill kategori dari kode_cuti eksisting
        DB::table('master_cuti')->where('kode_cuti', 'IZIN-SAKIT')->update(['kategori' => 'sakit']);
        DB::table('master_cuti')->where('kode_cuti', 'like', 'IZIN-%')->where('kode_cuti', '!=', 'IZIN-SAKIT')->update(['kategori' => 'izin']);

        // 2. Ubah izin_pengajuan agar relasi ke master_cuti via FK master_cuti_id (bukan ENUM hardcoded)
        if (!Schema::hasColumn('izin_pengajuan', 'master_cuti_id')) {
            Schema::table('izin_pengajuan', function (Blueprint $table) {
                $table->foreignId('master_cuti_id')->nullable()->after('karyawan_id')->constrained('master_cuti')->nullOnDelete();
                $table->index(['status', 'tanggal_mulai', 'tanggal_selesai'], 'idx_izin_status_tgl');
            });
        }

        // Ubah kolom jenis dari ENUM kaku menjadi VARCHAR(50) nullable sebagai snapshot kode/nama
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE izin_pengajuan MODIFY jenis VARCHAR(50) NULL");
        }

        // Backfill master_cuti_id untuk data eksisting bila ada
        $map = [
            'izin' => 'IZIN-PRIBADI',
            'sakit' => 'IZIN-SAKIT',
            'cuti_menikah' => 'CUTI-NIKAH',
            'cuti_melahirkan' => 'CUTI-LAHIR',
            'cuti_tahunan' => 'CUTI-TAHUN',
        ];
        foreach ($map as $oldJenis => $kode) {
            $cutiId = DB::table('master_cuti')->where('kode_cuti', $kode)->value('id');
            if ($cutiId) {
                DB::table('izin_pengajuan')->where('jenis', $oldJenis)->update(['master_cuti_id' => $cutiId]);
            }
        }

        // 3. Tambah index komposit pada tabel operasional & aturan untuk performa query bulanan/payroll
        if (!Schema::hasIndex('karyawan', 'idx_karyawan_kat_aktif')) {
            Schema::table('karyawan', fn (Blueprint $t) => $t->index(['kategori_kerja', 'is_aktif'], 'idx_karyawan_kat_aktif'));
        }
        if (!Schema::hasIndex('presensi', 'idx_presensi_tgl_status')) {
            Schema::table('presensi', fn (Blueprint $t) => $t->index(['tanggal', 'status'], 'idx_presensi_tgl_status'));
        }
        if (!Schema::hasIndex('host_live_sessions', 'idx_hls_karyawan_tgl')) {
            Schema::table('host_live_sessions', function (Blueprint $table) {
                $table->index(['karyawan_id', 'tanggal'], 'idx_hls_karyawan_tgl');
                $table->index(['tanggal', 'platform'], 'idx_hls_tgl_platform');
            });
        }
        if (!Schema::hasIndex('pinjaman', 'idx_pinjaman_kar_status')) {
            Schema::table('pinjaman', fn (Blueprint $t) => $t->index(['karyawan_id', 'status'], 'idx_pinjaman_kar_status'));
        }
        if (!Schema::hasIndex('pinjaman_cicilan', 'idx_cicilan_pinj_bln')) {
            Schema::table('pinjaman_cicilan', fn (Blueprint $t) => $t->index(['pinjaman_id', 'periode_bulan'], 'idx_cicilan_pinj_bln'));
        }
        if (!Schema::hasIndex('aturan_keterlambatan', 'idx_telat_untuk_aktif')) {
            Schema::table('aturan_keterlambatan', fn (Blueprint $t) => $t->index(['berlaku_untuk', 'is_aktif'], 'idx_telat_untuk_aktif'));
        }
        if (!Schema::hasIndex('aturan_kompensasi', 'idx_komp_jenis_aktif')) {
            Schema::table('aturan_kompensasi', fn (Blueprint $t) => $t->index(['jenis', 'is_aktif'], 'idx_komp_jenis_aktif'));
        }
    }

    public function down(): void
    {
        Schema::table('aturan_kompensasi', fn (Blueprint $t) => $t->dropIndex('idx_komp_jenis_aktif'));
        Schema::table('aturan_keterlambatan', fn (Blueprint $t) => $t->dropIndex('idx_telat_untuk_aktif'));
        Schema::table('pinjaman_cicilan', fn (Blueprint $t) => $t->dropIndex('idx_cicilan_pinj_bln'));
        Schema::table('pinjaman', fn (Blueprint $t) => $t->dropIndex('idx_pinjaman_kar_status'));
        Schema::table('host_live_sessions', function (Blueprint $t) {
            $t->dropIndex('idx_hls_karyawan_tgl');
            $t->dropIndex('idx_hls_tgl_platform');
        });
        Schema::table('presensi', fn (Blueprint $t) => $t->dropIndex('idx_presensi_tgl_status'));
        Schema::table('karyawan', fn (Blueprint $t) => $t->dropIndex('idx_karyawan_kat_aktif'));

        Schema::table('izin_pengajuan', function (Blueprint $t) {
            $t->dropIndex('idx_izin_status_tgl');
            $t->dropConstrainedForeignId('master_cuti_id');
        });

        Schema::table('master_cuti', function (Blueprint $t) {
            $t->dropIndex('idx_master_cuti_kat_aktif');
            $t->dropColumn('kategori');
        });
    }
};
