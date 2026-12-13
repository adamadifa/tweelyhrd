<?php

namespace Tests\Feature;

use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\HostShift;
use App\Models\Karyawan;
use App\Support\HostScheduleAutoDetector;
use Carbon\Carbon;
use Database\Seeders\KategoriSopSeeder;
use Database\Seeders\SopMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HostScheduleAutoDetectorTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_unattended_schedules_become_kosong_while_backed_up_or_active_stay_intact(): void
    {
        $this->seed([KategoriSopSeeder::class, SopMasterSeeder::class]);

        $host = Karyawan::create([
            'nik' => 'TWL-HL-50',
            'nama_lengkap' => 'Host Auto',
            'kategori_kerja' => 'hl',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        $shift1 = HostShift::where('shift_ke', 1)->firstOrFail(); // 05:00-08:00
        $shift6 = HostShift::where('shift_ke', 6)->firstOrFail(); // 21:30-00:30 lintas_hari

        $tglKemarin = '2026-12-12';

        // 1. Kemarin Shift 1 tanpa sesi & tanpa backup -> harus jadi kosong
        $expiredNoSession = HostSchedule::create([
            'tanggal' => $tglKemarin,
            'platform' => 'shopee',
            'host_shift_id' => $shift1->id,
            'karyawan_id' => $host->id,
            'status' => 'terjadwal',
            'backup_tipe' => 'none',
        ]);

        // 2. Kemarin Shift 1 TikTok ada sesi check-out -> tidak boleh jadi kosong, jadi selesai
        $withSession = HostSchedule::create([
            'tanggal' => $tglKemarin,
            'platform' => 'tiktok',
            'host_shift_id' => $shift1->id,
            'karyawan_id' => $host->id,
            'status' => 'terjadwal',
            'backup_tipe' => 'none',
        ]);
        HostLiveSession::create([
            'host_schedule_id' => $withSession->id,
            'karyawan_id' => $host->id,
            'host_shift_id' => $shift1->id,
            'platform' => 'tiktok',
            'tanggal' => $tglKemarin,
            'jam_checkin' => '05:00:00',
            'jam_checkout' => '08:00:00',
            'durasi_menit_aktual' => 180,
            'status_selesai' => 'penuh',
            'upah_terhitung' => 50000,
        ]);

        // 3. Shift 6 lintas hari (21:30-00:30) saat jam 01:00 hari berikutnya -> masih dalam toleransi 2 jam (02:30)
        $shift6WithinGrace = HostSchedule::create([
            'tanggal' => $tglKemarin,
            'platform' => 'shopee',
            'host_shift_id' => $shift6->id,
            'karyawan_id' => $host->id,
            'status' => 'terjadwal',
            'backup_tipe' => 'none',
        ]);

        // 4. Kemarin Shift 6 TikTok dibackup freelancer -> tetap terjadwal (bukan kosong)
        $backedUp = HostSchedule::create([
            'tanggal' => $tglKemarin,
            'platform' => 'tiktok',
            'host_shift_id' => $shift6->id,
            'karyawan_id' => $host->id,
            'status' => 'terjadwal',
            'backup_tipe' => 'freelancer',
        ]);

        $count = HostScheduleAutoDetector::syncExpired(Carbon::parse('2026-12-13 01:00:00'));

        $this->assertSame(1, $count);
        $this->assertSame('kosong', $expiredNoSession->fresh()->status);
        $this->assertSame('selesai', $withSession->fresh()->status);
        $this->assertSame('terjadwal', $shift6WithinGrace->fresh()->status);
        $this->assertSame('terjadwal', $backedUp->fresh()->status);
    }
}
