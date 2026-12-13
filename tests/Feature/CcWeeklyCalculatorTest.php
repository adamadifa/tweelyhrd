<?php

namespace Tests\Feature;

use App\Models\AturanKebijakan;
use App\Models\Karyawan;
use App\Models\Presensi;
use App\Support\CcWeeklyCalculator;
use App\Support\Policy;
use Carbon\Carbon;
use Database\Seeders\AturanKebijakanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CcWeeklyCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected Karyawan $cc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AturanKebijakanSeeder::class);
        Policy::flush();

        $this->cc = Karyawan::create([
            'nik' => 'TWL-CC-99',
            'nama_lengkap' => 'Test CC',
            'kategori_kerja' => 'cc',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        // Desember 2026:
        // M1 (01-06 Des, 6 hari di Des; 30 Nov di Nov)
        // M2 (07-13 Des, 7 hari)
        // M3 (14-20 Des, 7 hari)
        // M4 (21-27 Des, 7 hari)
        // M5 (28-31 Des, 4 hari di Des)
        $dates = [
            '2026-11-30', // lintas bulan untuk M1
            '2026-12-01', '2026-12-02', // M1 in-month = 2 (dengan 30 Nov = 3)
            '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11', // M2 = 5 (+1)
            '2026-12-14', '2026-12-15', '2026-12-16', // M3 = 3 (-1)
            '2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24', // M4 = 4 (0)
            '2026-12-28', '2026-12-29', // M5 = 2
        ];

        foreach ($dates as $tgl) {
            Presensi::create([
                'karyawan_id' => $this->cc->id,
                'tanggal' => $tgl,
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '17:00:00',
                'status' => 'hadir',
            ]);
        }
    }

    public function test_prorata_mode_without_compensation(): void
    {
        AturanKebijakan::where('key', 'cc_minggu_parsial_mode')->update(['nilai' => 'prorata']);
        AturanKebijakan::where('key', 'cc_kompensasi_antar_minggu')->update(['nilai' => '0']);
        Policy::flush();

        // M1 target = round(4 * 6/7) = 3, hadir 2 -> -1
        // M2 target = 4, hadir 5 -> +1
        // M3 target = 4, hadir 3 -> -1
        // M4 target = 4, hadir 4 -> 0
        // M5 target = round(4 * 4/7) = 2, hadir 2 -> 0
        $res = CcWeeklyCalculator::evaluateMonth(
            Carbon::parse('2026-12-01')->startOfDay(),
            Carbon::parse('2026-12-31')->endOfDay(),
            [$this->cc->id]
        );

        $row = $res['by_karyawan'][$this->cc->id];
        $this->assertSame(2, $row['total_kurang']);
        $this->assertSame(1, $row['total_lebih']);
    }

    public function test_abaikan_parsial_with_compensation(): void
    {
        AturanKebijakan::where('key', 'cc_minggu_parsial_mode')->update(['nilai' => 'abaikan_parsial']);
        AturanKebijakan::where('key', 'cc_kompensasi_antar_minggu')->update(['nilai' => '1']);
        Policy::flush();

        // M1 & M5 diabaikan (target null)
        // M2 (+1) + M3 (-1) + M4 (0) => net 0
        $res = CcWeeklyCalculator::evaluateMonth(
            Carbon::parse('2026-12-01')->startOfDay(),
            Carbon::parse('2026-12-31')->endOfDay(),
            [$this->cc->id]
        );

        $row = $res['by_karyawan'][$this->cc->id];
        $this->assertSame(0, $row['total_kurang']);
        $this->assertSame(0, $row['total_lebih']);
    }

    public function test_gabung_lintas_bulan_counts_prev_month_days(): void
    {
        AturanKebijakan::where('key', 'cc_minggu_parsial_mode')->update(['nilai' => 'gabung_lintas_bulan']);
        AturanKebijakan::where('key', 'cc_kompensasi_antar_minggu')->update(['nilai' => '0']);
        Policy::flush();

        // M1 (30 Nov - 06 Des): 30 Nov + 1,2 Des = 3 hadir vs target 4 -> -1
        // M2 = +1, M3 = -1, M4 = 0, M5 (28 Des - 03 Jan) = 2 hadir vs target 4 -> -2
        $res = CcWeeklyCalculator::evaluateMonth(
            Carbon::parse('2026-12-01')->startOfDay(),
            Carbon::parse('2026-12-31')->endOfDay(),
            [$this->cc->id]
        );

        $row = $res['by_karyawan'][$this->cc->id];
        $this->assertSame(3, $row['mingguan'][0]['hadir']);
        $this->assertSame(4, $row['total_kurang']);
        $this->assertSame(1, $row['total_lebih']);
    }
}
