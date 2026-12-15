<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\KontenGaRecord;
use App\Models\User;
use Database\Seeders\RoleAndAdminSeeder;
use Database\Seeders\SopRulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontenFypTierTest extends TestCase
{
    use RefreshDatabase;

    public function test_konten_multi_team_and_fyp_tier_diff_prevent_double_payment(): void
    {
        $this->seed([RoleAndAdminSeeder::class, SopRulesSeeder::class]);

        $admin = User::factory()->create();
        $admin->assignRole('HRD');

        $k1 = Karyawan::create([
            'nik' => 'TWL-HST-01',
            'nama_lengkap' => 'Host Satu',
            'kategori_kerja' => 'host',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);
        $k2 = Karyawan::create([
            'nik' => 'TWL-CC-01',
            'nama_lengkap' => 'CC Satu',
            'kategori_kerja' => 'cc',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        $link = 'https://www.tiktok.com/@tweelyforbag/video/7718397730900479252';

        // 1. Bulan Nov: 60.000 views -> dapat Konten 5.000 + FYP-50K 25.000 per anggota
        $this->actingAs($admin)
            ->post(route('host-live.konten.store'), [
                'karyawan_ids' => [$k1->id, $k2->id],
                'tanggal' => '2026-11-10',
                'jenis' => 'konten',
                'jumlah' => 1,
                'views' => 60000,
                'judul' => 'Video Promosi Tas',
                'link_konten' => $link,
                'platform' => 'tiktok',
            ])
            ->assertSessionHas('success');

        $this->assertSame(2, KontenGaRecord::where('jenis', 'konten')->where('link_konten', $link)->count());
        $this->assertSame(25000, (int) KontenGaRecord::where('karyawan_id', $k1->id)->where('jenis', 'bonus_fyp')->sum('total_nominal'));
        $this->assertSame(25000, (int) KontenGaRecord::where('karyawan_id', $k2->id)->where('jenis', 'bonus_fyp')->sum('total_nominal'));

        // 2. Bulan Des: link yang sama naik ke 150.000 views -> tidak dobel Konten 5.000, FYP hanya bayar selisih 75.000 (total 100.000)
        $this->actingAs($admin)
            ->post(route('host-live.konten.store'), [
                'karyawan_ids' => [$k1->id, $k2->id],
                'tanggal' => '2026-12-05',
                'jenis' => 'konten',
                'jumlah' => 1,
                'views' => 150000,
                'judul' => 'Video Promosi Tas',
                'link_konten' => $link,
                'platform' => 'tiktok',
            ])
            ->assertSessionHas('success');

        $this->assertSame(2, KontenGaRecord::where('jenis', 'konten')->where('link_konten', $link)->count());
        $this->assertSame(150000, (int) KontenGaRecord::where('karyawan_id', $k1->id)->where('jenis', 'konten')->value('views'));
        $this->assertSame(100000, (int) KontenGaRecord::where('karyawan_id', $k1->id)->where('jenis', 'bonus_fyp')->sum('total_nominal'));
        $this->assertSame(100000, (int) KontenGaRecord::where('karyawan_id', $k2->id)->where('jenis', 'bonus_fyp')->sum('total_nominal'));

        // 3. Edit catatan konten via updateKontenGa
        $rec = KontenGaRecord::where('karyawan_id', $k1->id)->where('jenis', 'konten')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('host-live.konten.update', $rec), [
                'karyawan_id' => $k1->id,
                'tanggal' => '2026-11-12',
                'jenis' => 'konten',
                'jumlah' => 2,
                'views' => 160000,
                'nominal_satuan' => '6.000',
                'judul' => 'Video Promosi Tas (Updated)',
                'link_konten' => $link,
                'platform' => 'tiktok',
                'status' => 'disetujui',
            ])
            ->assertSessionHas('success');

        $rec->refresh();
        $this->assertSame(12000, (int) $rec->total_nominal);
        $this->assertSame(160000, (int) $rec->views);
        $this->assertSame('Video Promosi Tas (Updated)', $rec->judul_atau_link);

        // 4. Ubah pengaturan tier min_views & nominal dinamis dari halaman FYP
        $tier50k = \App\Models\AturanKompensasi::where('kode', 'FYP-50K')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('host-live.konten.fyp-tiers.save'), [
                'tiers' => [
                    $tier50k->id => [
                        'nama_aturan' => 'Bonus Konten FYP > 30K Views',
                        'min_views' => '30000',
                        'nominal' => '35.000',
                        'is_aktif' => '1',
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $link2 = 'https://www.tiktok.com/@tweelyforbag/video/9999999999';
        $this->actingAs($admin)
            ->post(route('host-live.konten.store'), [
                'karyawan_ids' => [$k1->id],
                'tanggal' => '2026-12-10',
                'jenis' => 'konten',
                'jumlah' => 1,
                'views' => 35000,
                'judul' => 'Video 35K',
                'link_konten' => $link2,
            ])
            ->assertSessionHas('success');

        $this->assertSame(35000, (int) KontenGaRecord::where('karyawan_id', $k1->id)->where('link_konten', $link2)->where('jenis', 'bonus_fyp')->sum('total_nominal'));
    }
}
