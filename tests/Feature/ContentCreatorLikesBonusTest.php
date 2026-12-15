<?php

namespace Tests\Feature;

use App\Models\AturanKompensasi;
use App\Models\Karyawan;
use App\Models\KontenGaRecord;
use App\Models\User;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentCreatorLikesBonusTest extends TestCase
{
    use RefreshDatabase;

    public function test_bonus_likes_only_given_to_content_creator_and_not_host_live(): void
    {
        $this->seed([RoleAndAdminSeeder::class]);

        $admin = User::factory()->create();
        $admin->assignRole('HRD');

        $cc = Karyawan::create([
            'nik' => 'TWL-CC-99',
            'nama_lengkap' => 'Raka CC',
            'kategori_kerja' => 'cc',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        $host = Karyawan::create([
            'nik' => 'TWL-HST-99',
            'nama_lengkap' => 'Nadia Host',
            'kategori_kerja' => 'host_live',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        // 1. Save two Likes tiers via endpoint
        $this->actingAs($admin)->post(route('host-live.konten.like-tiers.save'), [
            'new_nama_aturan' => 'Likes >= 1.000',
            'new_min_views' => '1000',
            'new_nominal' => '30000',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('host-live.konten.like-tiers.save'), [
            'new_nama_aturan' => 'Likes >= 5.000',
            'new_min_views' => '5000',
            'new_nominal' => '50000',
        ])->assertRedirect();

        $this->assertTrue(AturanKompensasi::where('kode', 'LIKE-1000')->exists());
        $this->assertTrue(AturanKompensasi::where('kode', 'LIKE-5000')->exists());

        // 2. Submit konten involving both CC & Host with 1500 likes
        $link = 'https://www.tiktok.com/@tweely/video/123456';
        $this->post(route('host-live.konten.store'), [
            'karyawan_ids' => [$cc->id, $host->id],
            'tanggal' => '2026-12-10',
            'jenis' => 'konten',
            'jumlah' => 1,
            'views' => 0,
            'likes' => 1500,
            'link_konten' => $link,
        ])->assertRedirect();

        $this->assertSame(0, KontenGaRecord::where('karyawan_id', $cc->id)->where('jenis', 'konten')->count());
        $this->assertSame(5000, (int) KontenGaRecord::where('karyawan_id', $host->id)->where('jenis', 'konten')->sum('total_nominal'));
        $this->assertSame(30000, (int) KontenGaRecord::where('karyawan_id', $cc->id)->where('jenis', 'bonus_likes')->sum('total_nominal'));
        $this->assertSame(0, (int) KontenGaRecord::where('karyawan_id', $host->id)->where('jenis', 'bonus_likes')->sum('total_nominal'));

        // 3. Upgrade likes to 6000 on same link -> only 20.000 diff added for CC, 0 for Host
        $this->post(route('host-live.konten.store'), [
            'karyawan_ids' => [$cc->id, $host->id],
            'tanggal' => '2026-12-12',
            'jenis' => 'konten',
            'jumlah' => 1,
            'views' => 0,
            'likes' => 6000,
            'link_konten' => $link,
        ])->assertRedirect();

        $this->assertSame(50000, (int) KontenGaRecord::where('karyawan_id', $cc->id)->where('jenis', 'bonus_likes')->sum('total_nominal'));
        $this->assertSame(0, (int) KontenGaRecord::where('karyawan_id', $host->id)->where('jenis', 'bonus_likes')->sum('total_nominal'));

        $this->actingAs($admin)->get(route('konten.index'))->assertOk();
    }
}
