<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Pinjaman;
use App\Models\PinjamanCicilan;
use App\Models\User;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PinjamanScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pinjaman_generates_monthly_schedule_and_supports_adjustment_and_lunas(): void
    {
        $this->seed([RoleAndAdminSeeder::class]);

        $admin = User::factory()->create();
        $admin->assignRole('HRD');

        $kar = Karyawan::create([
            'nik' => 'TWL-PNJ-01',
            'nama_lengkap' => 'Karyawan Pinjaman',
            'kategori_kerja' => 'mj',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        // 1. Tambah pinjaman 1.000.000, cicilan 300.000/bln mulai 2026-12 -> 4 bulan (300k, 300k, 300k, 100k)
        $this->actingAs($admin)
            ->post(route('pinjaman.store'), [
                'karyawan_id' => $kar->id,
                'tanggal_pinjam' => '2026-12-01',
                'mulai_cicilan_bulan' => '2026-12',
                'jumlah_pinjaman' => '1.000.000',
                'cicilan_per_bulan' => '300.000',
                'keterangan' => 'Kasbon darurat',
            ])
            ->assertSessionHas('success');

        $pinjaman = Pinjaman::with('cicilan')->firstOrFail();
        $this->assertCount(4, $pinjaman->cicilan);
        $this->assertSame([300000, 300000, 300000, 100000], $pinjaman->cicilan->pluck('nominal')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(['2026-12', '2027-01', '2027-02', '2027-03'], $pinjaman->cicilan->pluck('periode_bulan')->all());

        // 2. Penyesuaian jadwal tidak seimbang -> ditolak
        $this->actingAs($admin)
            ->put(route('pinjaman.jadwal.update', $pinjaman), [
                'items' => [
                    ['periode_bulan' => '2026-12', 'nominal' => '500.000'],
                    ['periode_bulan' => '2027-01', 'nominal' => '200.000'],
                ],
            ])
            ->assertSessionHas('error');

        // 3. Penyesuaian jadwal seimbang (2 bulan x 500.000) -> berhasil
        $this->actingAs($admin)
            ->put(route('pinjaman.jadwal.update', $pinjaman), [
                'items' => [
                    ['periode_bulan' => '2026-12', 'nominal' => '500.000', 'keterangan' => 'Tahap 1'],
                    ['periode_bulan' => '2027-01', 'nominal' => '500.000', 'keterangan' => 'Tahap 2'],
                ],
            ])
            ->assertSessionHas('success');

        $pinjaman->refresh();
        $this->assertCount(2, $pinjaman->cicilan);
        $this->assertSame(1000000, (int) $pinjaman->sisa_pinjaman);

        // 4. Tandai cicilan pertama lunas -> sisa_pinjaman jadi 500.000
        $first = $pinjaman->cicilan->first();
        $this->actingAs($admin)
            ->post(route('pinjaman.cicilan.lunas', $first))
            ->assertSessionHas('success');

        $pinjaman->refresh();
        $this->assertSame(500000, (int) $pinjaman->sisa_pinjaman);
        $this->assertSame('lunas', $first->fresh()->status);

        // 5. Pinjaman dengan tenor_bulan = 3 (1.000.000 / 3 -> 333.333, 333.333, 333.334)
        $this->actingAs($admin)
            ->post(route('pinjaman.store'), [
                'karyawan_id' => $kar->id,
                'tanggal_pinjam' => '2026-12-05',
                'mulai_cicilan_bulan' => '2027-01',
                'jumlah_pinjaman' => '1.000.000',
                'tenor_bulan' => 3,
            ])
            ->assertSessionHas('success');

        $pinjamanTenor = Pinjaman::with('cicilan')->orderByDesc('id')->firstOrFail();
        $this->assertCount(3, $pinjamanTenor->cicilan);
        $this->assertSame([333333, 333333, 333334], $pinjamanTenor->cicilan->pluck('nominal')->map(fn ($v) => (int) $v)->all());

        // 6. Tandai cicilan 1 & 2 lunas -> batal cicilan 1 harus ditolak, batal cicilan 2 berhasil
        $c1 = $pinjamanTenor->cicilan[0];
        $c2 = $pinjamanTenor->cicilan[1];
        $this->actingAs($admin)->post(route('pinjaman.cicilan.lunas', $c1))->assertSessionHas('success');
        $this->actingAs($admin)->post(route('pinjaman.cicilan.lunas', $c2))->assertSessionHas('success');

        $this->actingAs($admin)->post(route('pinjaman.cicilan.batal-lunas', $c1))->assertSessionHas('error');
        $this->actingAs($admin)->post(route('pinjaman.cicilan.batal-lunas', $c2))->assertSessionHas('success');
        $this->assertSame('terjadwal', $c2->fresh()->status);
        $this->assertSame(666667, (int) $pinjamanTenor->fresh()->sisa_pinjaman);

        // 7. Halaman detail pinjaman render tabel rencana, realisasi & histori pembayaran
        $this->actingAs($admin)
            ->get(route('pinjaman.show', $pinjamanTenor))
            ->assertOk()
            ->assertSee('Rencana &amp; Realisasi Cicilan Per Bulan', false)
            ->assertSee('Histori Pembayaran Cicilan');

        // 8. Pembayaran 600.000 pada pinjaman 10x250.000 dialokasikan FIFO ke cicilan 1 (250k), 2 (250k), 3 (100k sebagian)
        $this->actingAs($admin)
            ->post(route('pinjaman.store'), [
                'karyawan_id' => $kar->id,
                'tanggal_pinjam' => '2026-12-15',
                'mulai_cicilan_bulan' => '2026-12',
                'jumlah_pinjaman' => '2.500.000',
                'tenor_bulan' => 10,
            ])
            ->assertSessionHas('success');

        $pFifo = Pinjaman::with('cicilan')->orderByDesc('id')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('pinjaman.cicilan', $pFifo), [
                'tanggal_bayar' => '2026-12-15',
                'nominal' => '600.000',
                'keterangan' => 'Bayar 600rb',
            ])
            ->assertSessionHas('success');

        $pFifo->refresh();
        $pFifo->load('cicilan', 'pembayaran');
        $this->assertCount(10, $pFifo->cicilan);
        $this->assertSame(1900000, (int) $pFifo->sisa_pinjaman);
        $this->assertSame('lunas', $pFifo->cicilan[0]->status);
        $this->assertSame(250000, (int) $pFifo->cicilan[0]->nominal_terbayar);
        $this->assertSame('lunas', $pFifo->cicilan[1]->status);
        $this->assertSame(250000, (int) $pFifo->cicilan[1]->nominal_terbayar);
        $this->assertSame('sebagian', $pFifo->cicilan[2]->status);
        $this->assertSame(100000, (int) $pFifo->cicilan[2]->nominal_terbayar);
        $this->assertCount(1, $pFifo->pembayaran);
        $this->assertSame(600000, (int) $pFifo->pembayaran->first()->nominal);
        $this->assertStringContainsString('Cicilan ke-1: Rp 250.000 (Lunas), Cicilan ke-2: Rp 250.000 (Lunas), Cicilan ke-3: Rp 100.000 (Sebagian)', $pFifo->pembayaran->first()->keterangan);

        // 9. Tambah pembayaran kedua (300.000) -> hapus pembayaran pertama harus ditolak, hapus pembayaran kedua berhasil & realokasi ulang
        $this->actingAs($admin)
            ->post(route('pinjaman.cicilan', $pFifo), [
                'tanggal_bayar' => '2026-12-20',
                'nominal' => '300.000',
                'keterangan' => 'Bayar 300rb',
            ])
            ->assertSessionHas('success');

        $pFifo->load('pembayaran');
        $payLatest = $pFifo->pembayaran->first(); // 300rb
        $payOlder = $pFifo->pembayaran->last();   // 600rb

        $this->actingAs($admin)->delete(route('pinjaman.pembayaran.destroy', $payOlder))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('pinjaman.pembayaran.destroy', $payLatest))->assertSessionHas('success');

        $pFifo->refresh();
        $pFifo->load('cicilan', 'pembayaran');
        $this->assertCount(1, $pFifo->pembayaran);
        $this->assertSame(1900000, (int) $pFifo->sisa_pinjaman);
        $this->assertSame('sebagian', $pFifo->cicilan[2]->status);
        $this->assertSame(100000, (int) $pFifo->cicilan[2]->nominal_terbayar);

        // 10. Generate potong gaji for 2027-02 settles remaining 150k on cicilan[2]
        $this->post(route('pinjaman.generate-potong-gaji'), [
            'periode_bulan' => '2027-02',
            'tanggal_bayar' => '2027-02-28',
        ])->assertRedirect();

        $pFifo->refresh();
        $pFifo->load('cicilan', 'pembayaran');
        $this->assertSame(1750000, (int) $pFifo->sisa_pinjaman);
        $this->assertSame('lunas', $pFifo->cicilan[2]->status);

        $potongGaji = $pFifo->pembayaran->where('sumber', 'potong_gaji')->first();
        $this->assertNotNull($potongGaji);
        $this->assertSame('2027-02', $potongGaji->periode_gaji);
        $this->assertSame(150000, (int) $potongGaji->nominal);
    }
}
