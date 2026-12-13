<?php

namespace Tests\Feature;

use App\Models\AturanKebijakan;
use App\Models\JadwalKerjaMingguan;
use App\Models\JadwalKerjaTanggal;
use App\Models\JamKerja;
use App\Models\Karyawan;
use App\Models\Presensi;
use App\Models\User;
use App\Support\Policy;
use App\Support\WorkScheduleResolver;
use Carbon\Carbon;
use Database\Seeders\AturanKebijakanSeeder;
use Database\Seeders\KategoriSopSeeder;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkScheduleResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_tier_priority_tanggal_overrides_mingguan_and_default(): void
    {
        $this->seed([RoleAndAdminSeeder::class, KategoriSopSeeder::class, AturanKebijakanSeeder::class]);
        Policy::flush();

        $shiftSiang = JamKerja::create([
            'kode' => 'JK-SIANG-T',
            'nama' => 'Shift Siang',
            'jam_masuk' => '13:00',
            'jam_pulang' => '21:00',
            'lintas_hari' => false,
            'is_aktif' => true,
        ]);

        $kar = Karyawan::create([
            'nik' => 'TWL-STF-01',
            'nama_lengkap' => 'Staff Shift Test',
            'kategori_kerja' => 'mj',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        // Senin 2026-12-14 -> belum ada jadwal khusus, pakai default kategori (08:00-17:00)
        $senin = Carbon::parse('2026-12-14');
        $resDefault = WorkScheduleResolver::resolveFor($kar, $senin);
        $this->assertSame('default', $resDefault['source']);
        $this->assertFalse($resDefault['is_libur']);
        $this->assertSame('08:00', $resDefault['jam_masuk']);

        // Set jadwal mingguan hari Senin (hari_ke=1) ke Shift Siang
        JadwalKerjaMingguan::create([
            'karyawan_id' => $kar->id,
            'hari_ke' => 1,
            'jam_kerja_id' => $shiftSiang->id,
            'is_libur' => false,
        ]);

        $resMingguan = WorkScheduleResolver::resolveFor($kar, $senin);
        $this->assertSame('mingguan', $resMingguan['source']);
        $this->assertSame('13:00', $resMingguan['jam_masuk']);
        $this->assertSame('21:00', $resMingguan['jam_pulang']);

        // Override tanggal 2026-12-14 menjadi Libur -> mengalahkan jadwal mingguan
        JadwalKerjaTanggal::create([
            'karyawan_id' => $kar->id,
            'tanggal' => '2026-12-14',
            'jam_kerja_id' => null,
            'is_libur' => true,
            'catatan' => 'Libur pengganti',
        ]);

        $resTanggal = WorkScheduleResolver::resolveFor($kar, $senin);
        $this->assertSame('tanggal', $resTanggal['source']);
        $this->assertTrue($resTanggal['is_libur']);

        // Batch range resolver mengembalikan struktur yang konsisten
        $range = WorkScheduleResolver::resolveRangeForEmployees([$kar], $senin, $senin->copy()->addDay());
        $this->assertSame('tanggal', $range[$kar->id]['2026-12-14']['source']);
        $this->assertSame('default', $range[$kar->id]['2026-12-15']['source']);
    }

    public function test_lintas_hari_overtime_and_mobile_checkin_use_resolved_schedule(): void
    {
        $this->seed([RoleAndAdminSeeder::class, KategoriSopSeeder::class, AturanKebijakanSeeder::class]);
        AturanKebijakan::whereIn('key', [
            'absen_masuk_sebelum_menit',
            'absen_masuk_setelah_menit',
            'absen_pulang_sebelum_menit',
            'absen_pulang_setelah_menit',
        ])->update(['is_aktif' => false]);
        Policy::flush();

        $admin = User::factory()->create();
        $admin->assignRole('HRD');

        $shiftMalam = JamKerja::create([
            'kode' => 'JK-MALAM-T',
            'nama' => 'Shift Malam',
            'jam_masuk' => '22:00',
            'jam_pulang' => '06:00',
            'lintas_hari' => true,
            'is_aktif' => true,
        ]);

        $user = User::factory()->create();
        $user->assignRole('Karyawan');
        $kar = Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'TWL-MLM-01',
            'nama_lengkap' => 'Staff Malam Test',
            'kategori_kerja' => 'mj',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        // 2026-12-15 = Selasa (hari_ke=2)
        JadwalKerjaMingguan::create([
            'karyawan_id' => $kar->id,
            'hari_ke' => 2,
            'jam_kerja_id' => $shiftMalam->id,
            'is_libur' => false,
        ]);

        // Admin input presensi lintas hari: masuk 22:00, pulang 07:00 (+1 hari) -> telat 0, lembur 60 mnt
        $this->actingAs($admin)
            ->post(route('presensi.store'), [
                'karyawan_id' => $kar->id,
                'tanggal' => '2026-12-15',
                'status' => 'hadir',
                'jam_masuk' => '22:00',
                'jam_pulang' => '07:00',
            ])
            ->assertSessionHas('success');

        $presensi = Presensi::where('karyawan_id', $kar->id)->whereDate('tanggal', '2026-12-15')->first();
        $this->assertNotNull($presensi);
        $this->assertSame(0, (int) $presensi->menit_telat);
        $this->assertSame(60, (int) $presensi->menit_lembur);

        // Mobile check-in pada hari Rabu (2026-12-16) dengan override shift siang 13:00 pada jam 13:15 -> telat 15 mnt (bukan 315 mnt vs 08:00)
        $shiftSiang = JamKerja::create([
            'kode' => 'JK-SIANG-2',
            'nama' => 'Shift Siang 2',
            'jam_masuk' => '13:00',
            'jam_pulang' => '21:00',
            'lintas_hari' => false,
            'is_aktif' => true,
        ]);
        JadwalKerjaTanggal::create([
            'karyawan_id' => $kar->id,
            'tanggal' => '2026-12-16',
            'jam_kerja_id' => $shiftSiang->id,
            'is_libur' => false,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-16 13:15:00'));
        $this->actingAs($user)
            ->post(route('mobile.presensi.store'), [])
            ->assertSessionHas('success');

        $mobilePresensi = Presensi::where('karyawan_id', $kar->id)->whereDate('tanggal', '2026-12-16')->first();
        $this->assertNotNull($mobilePresensi);
        $this->assertSame(15, (int) $mobilePresensi->menit_telat);

        $this->actingAs($admin)->get(route('jam-kerja.index'))->assertOk()->assertSee('Master Jam Kerja');
        $this->actingAs($admin)->get(route('jadwal-kerja.index'))->assertOk()->assertSee('Jadwal Kerja Karyawan');

        $ovExtra1 = JadwalKerjaTanggal::create(['karyawan_id' => $kar->id, 'tanggal' => '2026-12-20', 'is_libur' => true]);
        $ovExtra2 = JadwalKerjaTanggal::create(['karyawan_id' => $kar->id, 'tanggal' => '2026-12-21', 'is_libur' => true]);
        $this->actingAs($admin)
            ->delete(route('jadwal-kerja.tanggal.bulk-destroy'), [
                'ids' => [$ovExtra1->id, $ovExtra2->id],
                'bulan' => '2026-12',
            ])
            ->assertRedirect(route('jadwal-kerja.index', ['tab' => 'tanggal', 'bulan' => '2026-12']))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('jadwal_kerja_tanggal', ['id' => $ovExtra1->id]);
        $this->assertDatabaseMissing('jadwal_kerja_tanggal', ['id' => $ovExtra2->id]);

        // Presensi menyimpan jam_kerja_id & mengunci shift dari update/delete
        $this->assertSame($shiftSiang->id, (int) $mobilePresensi->jam_kerja_id);
        $this->actingAs($admin)
            ->put(route('jam-kerja.update', $shiftSiang), [
                'kode' => 'JK-SIANG-2',
                'nama' => 'Ubah Nama',
                'jam_masuk' => '14:00',
                'jam_pulang' => '22:00',
            ])
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->delete(route('jam-kerja.destroy', $shiftSiang))
            ->assertSessionHas('error');

        // Default shift kebijakan Staff/CC dari tabel jam_kerja
        AturanKebijakan::where('key', 'cc_default_jam_kerja_id')->update(['nilai' => (string) $shiftSiang->id]);
        Policy::flush();
        $cc = Karyawan::create([
            'nik' => 'TWL-CC-DEF',
            'nama_lengkap' => 'CC Default Shift',
            'kategori_kerja' => 'cc',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);
        $ccSched = WorkScheduleResolver::resolveFor($cc, '2026-12-16');
        $this->assertSame($shiftSiang->id, $ccSched['jam_kerja_id']);
        $this->assertSame('13:00', $ccSched['jam_masuk']);

        Carbon::setTestNow();
    }
}
