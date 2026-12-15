<?php

namespace Tests\Feature;

use App\Models\GajiKaryawan;
use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAlphaAutoTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_staff_manajemen_virtual_alpha_in_report_and_persisted_on_payroll_generate(): void
    {
        Carbon::setTestNow('2026-11-05 10:00:00');
        $this->seed([RoleAndAdminSeeder::class]);

        $admin = User::factory()->create();
        $admin->assignRole('HRD');

        $staff = Karyawan::create([
            'nik' => 'TWL-STF-01',
            'nama_lengkap' => 'Budi Manajemen',
            'kategori_kerja' => 'mj',
            'status_karyawan' => 'Tetap',
            'tanggal_masuk' => '2026-10-01',
            'is_aktif' => true,
        ]);

        $cc = Karyawan::create([
            'nik' => 'TWL-CC-01',
            'nama_lengkap' => 'Siti Konten',
            'kategori_kerja' => 'cc',
            'status_karyawan' => 'Tetap',
            'tanggal_masuk' => '2026-10-01',
            'is_aktif' => true,
        ]);

        GajiKaryawan::create([
            'karyawan_id' => $staff->id,
            'gaji_pokok' => 3000000,
            'pembagi_harian' => 25,
            'berlaku_mulai' => '2026-10-01',
            'is_aktif' => true,
        ]);

        // 2026-11-01 is Sunday (libur), 2026-11-02 is Monday (hadir),
        // 2026-11-03 & 2026-11-04 are past workdays without presensi -> 2 alpha
        // 2026-11-05 is today -> not yet alpha
        Presensi::create([
            'karyawan_id' => $staff->id,
            'tanggal' => '2026-11-02',
            'status' => 'hadir',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
        ]);

        // 1. Report view shows 2 virtual alpha for staff, 0 for CC, and does NOT write to DB
        $res = $this->actingAs($admin)->get(route('laporan.presensi', ['bulan' => '2026-11']));
        $res->assertOk();
        $rekap = collect($res->viewData('rekapKaryawan'))->keyBy(fn ($r) => $r['karyawan']->id);

        $this->assertSame(2, $rekap[$staff->id]['alpha']);
        $this->assertSame(0, $rekap[$cc->id]['alpha']);
        $this->assertSame(0, Presensi::where('karyawan_id', $staff->id)->where('status', 'alpha')->count());

        // 2. Payroll generate persists the 2 alpha rows into presensi for staff (not CC)
        $this->post(route('payroll.generate'), ['bulan' => '2026-11'])->assertRedirect();

        $this->assertSame(
            ['2026-11-03', '2026-11-04'],
            Presensi::where('karyawan_id', $staff->id)
                ->where('status', 'alpha')
                ->orderBy('tanggal')
                ->pluck('tanggal')
                ->map(fn ($d) => $d->format('Y-m-d'))
                ->all()
        );
        $this->assertSame(0, Presensi::where('karyawan_id', $cc->id)->where('status', 'alpha')->count());
    }
}
