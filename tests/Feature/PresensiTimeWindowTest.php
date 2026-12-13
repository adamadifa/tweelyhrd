<?php

namespace Tests\Feature;

use App\Models\AturanKebijakan;
use App\Models\Karyawan;
use App\Models\User;
use App\Support\Policy;
use Carbon\Carbon;
use Database\Seeders\AturanKebijakanSeeder;
use Database\Seeders\KategoriSopSeeder;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresensiTimeWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_and_cc_checkin_checkout_respect_relative_time_windows(): void
    {
        $this->seed([RoleAndAdminSeeder::class, KategoriSopSeeder::class, AturanKebijakanSeeder::class]);
        Policy::flush();

        $user = User::factory()->create();
        $user->assignRole('Karyawan');
        Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'TWL-CC-88',
            'nama_lengkap' => 'CC Window Test',
            'kategori_kerja' => 'cc',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        // CC jadwal masuk 09:00, sebelum 120 mnt = 07:00; 06:30 harus ditolak
        Carbon::setTestNow(Carbon::parse('2026-12-13 06:30:00'));
        $this->actingAs($user)
            ->post(route('mobile.presensi.store'), [])
            ->assertSessionHas('error');

        // 08:30 di dalam window CC (07:00 - 12:00) -> berhasil check-in
        Carbon::setTestNow(Carbon::parse('2026-12-13 08:30:00'));
        $this->actingAs($user)
            ->post(route('mobile.presensi.store'), [])
            ->assertSessionHas('success');

        // CC jadwal pulang 17:00, sebelum 300 mnt = 12:00; 11:00 harus ditolak
        Carbon::setTestNow(Carbon::parse('2026-12-13 11:00:00'));
        $this->actingAs($user)
            ->post(route('mobile.presensi.store'), [])
            ->assertSessionHas('error');

        // Nonaktifkan batas pulang_sebelum_menit -> diizinkan jam 11:00
        AturanKebijakan::where('key', 'absen_pulang_sebelum_menit')->update(['is_aktif' => false]);
        Policy::flush();

        $this->actingAs($user)
            ->post(route('mobile.presensi.store'), [])
            ->assertSessionHas('success');

        Carbon::setTestNow();
    }
}
