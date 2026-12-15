<?php

namespace Tests\Feature;

use App\Models\AturanKebijakan;
use App\Models\Divisi;
use App\Models\GajiKaryawan;
use App\Models\HostLiveReport;
use App\Models\HostLiveSession;
use App\Models\HostShift;
use App\Models\HostShiftRate;
use App\Models\IzinPengajuan;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\KontenGaRecord;
use App\Models\KpiPenilaian;
use App\Models\KpiTemplate;
use App\Models\KpiTemplateItem;
use App\Models\MasterCuti;
use App\Models\MasterTunjangan;
use App\Models\NegativePoint;
use App\Models\PayrollPeriod;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Models\User;
use Database\Seeders\AturanKebijakanSeeder;
use Database\Seeders\KategoriSopSeeder;
use Database\Seeders\KpiTemplateSeeder;
use Database\Seeders\RoleAndAdminSeeder;
use Database\Seeders\SopMasterSeeder;
use Database\Seeders\SopRulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TweelySopPayrollTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Support\Policy::flush();
        $this->seed([
            RoleAndAdminSeeder::class,
            KategoriSopSeeder::class,
            SopMasterSeeder::class,
            SopRulesSeeder::class,
            AturanKebijakanSeeder::class,
            KpiTemplateSeeder::class,
        ]);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');
        $this->actingAs($this->admin);
    }

    public function test_4_2_batas_akumulasi_keterlambatan_sesuai_sop(): void
    {
        $divisi = Divisi::first();
        $jabatan = Jabatan::where('kode_jabatan', 'FINANCE')->first();
        $cases = [
            2 => 0,
            3 => 1,
            5 => 1,
            6 => 2,
            10 => 2,
            11 => 3,
        ];

        foreach ($cases as $menit => $expectedPoin) {
            $kar = Karyawan::create([
                'divisi_id' => $divisi->id,
                'jabatan_id' => $jabatan->id,
                'nik' => 'TST-TL-' . $menit,
                'nama_lengkap' => 'Test Telat ' . $menit,
                'kategori_kerja' => 'staff_kantor',
                'is_aktif' => true,
            ]);

            Presensi::create([
                'karyawan_id' => $kar->id,
                'tanggal' => '2026-12-05',
                'jam_masuk' => '08:00:00',
                'menit_telat' => $menit,
                'status' => 'hadir',
            ]);
        }

        $this->post(route('poin.generate'), ['bulan' => '2026-12'])->assertRedirect();

        foreach ($cases as $menit => $expectedPoin) {
            $kar = Karyawan::where('nik', 'TST-TL-' . $menit)->first();
            $poin = NegativePoint::where('karyawan_id', $kar->id)
                ->where('periode_bulan', '2026-12')
                ->where('sumber', 'otomatis_telat')
                ->sum('poin');

            $this->assertSame($expectedPoin, (int) $poin, "Menit {$menit} harus menghasilkan {$expectedPoin} poin");
        }
    }

    public function test_4_2_shift_6_lintas_tengah_malam_split_shift_dan_tarif_khusus(): void
    {
        $divisi = Divisi::first();
        $jabHost = Jabatan::where('kode_jabatan', 'HST-LIV')->first();

        $hostNormal = Karyawan::create([
            'divisi_id' => $divisi->id,
            'jabatan_id' => $jabHost->id,
            'nik' => 'HST-NORM',
            'nama_lengkap' => 'Host Normal',
            'kategori_kerja' => 'host_live',
            'is_aktif' => true,
        ]);

        $hostAdelia = Karyawan::create([
            'divisi_id' => $divisi->id,
            'jabatan_id' => $jabHost->id,
            'nik' => 'HST-ADEL',
            'nama_lengkap' => 'Adelia Khusus',
            'kategori_kerja' => 'host_live',
            'is_aktif' => true,
        ]);

        $shift1 = HostShift::where('shift_ke', 1)->first(); // 50.000
        $shift2 = HostShift::where('shift_ke', 2)->first(); // 40.000
        $shift4 = HostShift::where('shift_ke', 4)->first(); // 40.000
        $shift6 = HostShift::where('shift_ke', 6)->first(); // 60.000 lintas hari

        HostShiftRate::create([
            'karyawan_id' => $hostAdelia->id,
            'host_shift_id' => $shift1->id,
            'upah_khusus' => 70000,
            'is_aktif' => true,
        ]);

        // Host Normal ambil split shift (Shift 2 + Shift 4) & Shift 6 lintas malam
        $this->post(route('host-live.sesi.store'), [
            'karyawan_id' => $hostNormal->id,
            'host_shift_id' => $shift2->id,
            'tanggal' => '2026-12-10',
            'platform' => 'shopee',
            'jam_checkin' => '09:30',
            'jam_checkout' => '12:30',
            'status_selesai' => 'penuh',
        ])->assertRedirect();

        $this->post(route('host-live.sesi.store'), [
            'karyawan_id' => $hostNormal->id,
            'host_shift_id' => $shift4->id,
            'tanggal' => '2026-12-10',
            'platform' => 'shopee',
            'jam_checkin' => '15:30',
            'jam_checkout' => '18:30',
            'status_selesai' => 'penuh',
        ])->assertRedirect();

        $this->post(route('host-live.sesi.store'), [
            'karyawan_id' => $hostNormal->id,
            'host_shift_id' => $shift6->id,
            'tanggal' => '2026-12-11',
            'platform' => 'tiktok',
            'jam_checkin' => '21:30',
            'jam_checkout' => '00:30',
            'status_selesai' => 'penuh',
        ])->assertRedirect();

        // Adelia ambil Shift 1 (tarif khusus 70.000)
        $this->post(route('host-live.sesi.store'), [
            'karyawan_id' => $hostAdelia->id,
            'host_shift_id' => $shift1->id,
            'tanggal' => '2026-12-10',
            'platform' => 'shopee',
            'jam_checkin' => '05:00',
            'jam_checkout' => '08:00',
            'status_selesai' => 'penuh',
        ])->assertRedirect();

        $this->assertSame(140000, (int) HostLiveSession::where('karyawan_id', $hostNormal->id)->sum('upah_terhitung'));
        $this->assertSame(70000, (int) HostLiveSession::where('karyawan_id', $hostAdelia->id)->sum('upah_terhitung'));
    }

    public function test_4_1_full_payroll_staff_cc_host_warehouse_dan_pdf(): void
    {
        $divisi = Divisi::first();
        $jabFin = Jabatan::where('kode_jabatan', 'FINANCE')->first();
        $jabHost = Jabatan::where('kode_jabatan', 'HST-LIV')->first();

        // 1. Staff Kantor dengan Izin ½ hari potong gaji & Telat 5 mnt (1 poin = Rp 5.000)
        $staff = Karyawan::create([
            'divisi_id' => $divisi->id,
            'jabatan_id' => $jabFin->id,
            'nik' => 'STF-001',
            'nama_lengkap' => 'Staff Uji',
            'kategori_kerja' => 'staff_kantor',
            'is_aktif' => true,
        ]);
        GajiKaryawan::create([
            'karyawan_id' => $staff->id,
            'gaji_pokok' => 2600000,
            'tunjangan_jabatan' => 400000,
            'tunjangan_lain' => 0,
            'pembagi_harian' => 26,
            'is_aktif' => true,
        ]);

        Presensi::create([
            'karyawan_id' => $staff->id,
            'tanggal' => '2026-12-03',
            'jam_masuk' => '08:05:00',
            'menit_telat' => 5,
            'status' => 'hadir',
        ]);

        $izinPribadi = MasterCuti::where('kode_cuti', 'IZIN-PRIBADI')->first();
        IzinPengajuan::create([
            'karyawan_id' => $staff->id,
            'master_cuti_id' => $izinPribadi->id,
            'jenis' => $izinPribadi->kode_cuti,
            'tanggal_mulai' => '2026-12-04',
            'tanggal_selesai' => '2026-12-04',
            'durasi_tipe' => 'setengah_hari',
            'ada_surat_dokter' => false,
            'status' => 'disetujui',
        ]);

        // 2. Host Live dengan 1 sesi Shift 1 (50rb) + Co-Host 100 pcs (efektif 50 pcs * 100 = 5rb) + 2 konten (10rb)
        $host = Karyawan::create([
            'divisi_id' => $divisi->id,
            'jabatan_id' => $jabHost->id,
            'nik' => 'HST-001',
            'nama_lengkap' => 'Host Uji',
            'kategori_kerja' => 'host_live',
            'is_aktif' => true,
        ]);
        $shift1 = HostShift::where('shift_ke', 1)->first();
        HostLiveSession::create([
            'karyawan_id' => $host->id,
            'host_shift_id' => $shift1->id,
            'tanggal' => '2026-12-05',
            'platform' => 'shopee',
            'durasi_menit_aktual' => 180,
            'status_selesai' => 'penuh',
            'tarif_shift_berlaku' => 50000,
            'upah_terhitung' => 50000,
        ]);
        HostLiveReport::create([
            'karyawan_id' => $host->id,
            'tanggal' => '2026-12-05',
            'platform' => 'shopee',
            'qty_terjual' => 100,
            'is_cohost' => true,
            'qty_efektif' => 50,
            'tap_layar' => 1000,
            'status' => 'disetujui',
        ]);
        KontenGaRecord::create([
            'karyawan_id' => $host->id,
            'tanggal' => '2026-12-06',
            'periode_bulan' => '2026-12',
            'jenis' => 'konten',
            'jumlah' => 2,
            'nominal_satuan' => 5000,
            'total_nominal' => 10000,
            'status' => 'disetujui',
        ]);

        // 3. Denda Kolektif Warehouse (3 temuan, toleransi 1 -> 2 * 30.000 = 60.000 / 2 org = 30.000/org)
        $this->post(route('poin.warehouse.store'), [
            'tanggal_temuan' => '2026-12-07',
            'jumlah_temuan' => 3,
            'karyawan_ids' => [$staff->id, $host->id],
            'keterangan' => 'Uji denda WH',
        ])->assertRedirect();

        // Generate poin, KPI, dan Payroll
        AturanKebijakan::updateOrCreate(
            ['key' => 'payroll_auto_alpha_staff'],
            ['label' => 'Auto Alpha Staff', 'grup' => 'payroll', 'tipe' => 'boolean', 'nilai' => '0', 'is_aktif' => true]
        );
        \App\Support\Policy::flush();
        $this->post(route('poin.generate'), ['bulan' => '2026-12'])->assertRedirect();
        $this->post(route('kpi.penilaian.generate'), ['bulan' => '2026-12'])->assertRedirect();
        $this->post(route('payroll.generate'), ['bulan' => '2026-12'])->assertRedirect();

        $period = PayrollPeriod::where('kode_periode', '2026-12')->firstOrFail();
        $slipStaff = SlipGaji::where('payroll_period_id', $period->id)->where('karyawan_id', $staff->id)->firstOrFail();
        $slipHost = SlipGaji::where('payroll_period_id', $period->id)->where('karyawan_id', $host->id)->firstOrFail();

        // Staff Des 2026 (27 hr kerja): (2.600.000 + 400.000) - (55.556 izin 0.5 hr dari basis 3jt/27 + 5.000 telat 1 poin + 30.000 WH) = 2.909.444
        $this->assertSame(2909444, (int) $slipStaff->gaji_bersih);

        // Host: (50.000 shift + 5.000 insentif + 10.000 konten) - 30.000 WH = 35.000
        $this->assertSame(35000, (int) $slipHost->gaji_bersih);

        // Cek render PDF DomPDF sukses 200
        $this->get(route('payroll.pdf', $slipStaff))->assertStatus(200);
    }

    public function test_5e_studi_kasus_angka_nyata_klien_dan_kebijakan_dinamis(): void
    {
        $divDms = Divisi::where('kode_divisi', 'DMS')->firstOrFail();
        $jabStaff = Jabatan::where('kode_jabatan', 'FINANCE')->firstOrFail();
        $jabCc = Jabatan::where('kode_jabatan', 'CNT-CRT')->firstOrFail();
        $jabHost = Jabatan::where('kode_jabatan', 'HST-LIV')->firstOrFail();

        // 1. Staff Nov 2026 (25 hari kerja riil) + input berformat titik (Money::cleanRequest)
        $staff = Karyawan::create([
            'nik' => 'TW-5E-STF',
            'nama_lengkap' => 'Siti Staff Nov',
            'divisi_id' => $divDms->id,
            'jabatan_id' => $jabStaff->id,
            'kategori_kerja' => 'staff_kantor',
            'is_aktif' => true,
        ]);

        $tunjJab = MasterTunjangan::where('kode', 'TUNJ-JAB')->firstOrFail();
        $this->post(route('payroll.gaji.store'), [
            'karyawan_id' => $staff->id,
            'gaji_pokok' => '2.000.000',
            'tunjangan' => [$tunjJab->id => '500.000'],
        ])->assertRedirect();

        // Telat 60 menit (target 125 -> skor KPI = 52)
        Presensi::create([
            'karyawan_id' => $staff->id,
            'tanggal' => '2026-11-04',
            'jam_masuk' => '09:00:00',
            'menit_telat' => 60,
            'status' => 'hadir',
        ]);

        // Izin 1 hari di Senin (Hari Larangan -> is_hari_larangan = true -> kena 2 poin + potong 1 hari = 2.5jt / 25 = 100.000)
        $izinKat = MasterCuti::where('kode_cuti', 'IZIN-PRIBADI')->firstOrFail();
        $this->post(route('izin.store'), [
            'karyawan_id' => $staff->id,
            'master_cuti_id' => $izinKat->id,
            'tanggal_mulai' => '2026-11-09', // Senin
            'tanggal_selesai' => '2026-11-09',
            'durasi_tipe' => 'penuh',
        ])->assertRedirect();
        $iz = IzinPengajuan::where('karyawan_id', $staff->id)->firstOrFail();
        $this->assertTrue($iz->is_hari_larangan);
        $this->post(route('izin.approve', $iz))->assertRedirect();

        // 2. Content Creator: telat 45 menit (tidak kena poin), hadir 3 hr di M1 (-1) & 5 hr di M2 (+1) -> impas
        $cc = Karyawan::create([
            'nik' => 'TW-5E-CC',
            'nama_lengkap' => 'Budi Creator',
            'divisi_id' => $divDms->id,
            'jabatan_id' => $jabCc->id,
            'kategori_kerja' => 'content_creator',
            'is_aktif' => true,
        ]);
        foreach (['2026-11-02', '2026-11-03', '2026-11-04'] as $tgl) {
            Presensi::create([
                'karyawan_id' => $cc->id,
                'tanggal' => $tgl,
                'jam_masuk' => '09:45:00',
                'menit_telat' => 45,
                'status' => 'hadir',
            ]);
        }

        // 3. Host Live: 23 sesi masuk + 1 jadwal kosong = 95.83% kehadiran; prorata non-sakit 90 mnt; co-host tidak dibagi 2
        $host = Karyawan::create([
            'nik' => 'TW-5E-HST',
            'nama_lengkap' => 'Rina Host',
            'divisi_id' => $divDms->id,
            'jabatan_id' => $jabHost->id,
            'kategori_kerja' => 'host_live',
            'is_aktif' => true,
        ]);
        $shift2 = HostShift::where('shift_ke', 2)->firstOrFail(); // 09:30-12:30, 40.000
        for ($i = 1; $i <= 22; $i++) {
            HostLiveSession::create([
                'karyawan_id' => $host->id,
                'host_shift_id' => $shift2->id,
                'tanggal' => sprintf('2026-11-%02d', min(28, $i)),
                'platform' => 'shopee',
                'durasi_menit_aktual' => 180,
                'status_selesai' => 'penuh',
                'tarif_shift_berlaku' => 40000,
                'upah_terhitung' => 40000,
            ]);
        }
        \App\Models\HostSchedule::create([
            'tanggal' => '2026-11-29',
            'platform' => 'shopee',
            'host_shift_id' => $shift2->id,
            'karyawan_id' => $host->id,
            'status' => 'kosong',
        ]);

        // Prorata non-sakit 90 menit dari 180 menit tarif 40.000 -> 20.000
        $this->post(route('host-live.sesi.store'), [
            'karyawan_id' => $host->id,
            'host_shift_id' => $shift2->id,
            'tanggal' => '2026-11-30',
            'platform' => 'tiktok',
            'jam_checkin' => '09:30',
            'jam_checkout' => '11:00',
            'status_selesai' => 'pulang_cepat_lain',
        ])->assertRedirect();
        $lastSession = HostLiveSession::where('karyawan_id', $host->id)->whereDate('tanggal', '2026-11-30')->firstOrFail();
        $this->assertSame(20000, (int) $lastSession->upah_terhitung);

        // Co-host default tidak dibagi 2
        $this->post(route('host-live.laporan.store'), [
            'karyawan_id' => $host->id,
            'tanggal' => '2026-11-10',
            'platform' => 'shopee',
            'qty_terjual' => 100,
            'tap_layar' => 25000,
            'is_cohost' => '1',
        ])->assertRedirect();
        $report = HostLiveReport::where('karyawan_id', $host->id)->firstOrFail();
        $this->assertSame(100.0, (float) $report->qty_efektif);

        // Generate poin, KPI, dan Payroll Nov 2026
        AturanKebijakan::updateOrCreate(
            ['key' => 'payroll_auto_alpha_staff'],
            ['label' => 'Auto Alpha Staff', 'grup' => 'payroll', 'tipe' => 'boolean', 'nilai' => '0', 'is_aktif' => true]
        );
        \App\Support\Policy::flush();
        $this->post(route('poin.generate'), ['bulan' => '2026-11'])->assertRedirect();
        $this->post(route('kpi.penilaian.generate'), ['bulan' => '2026-11'])->assertRedirect();
        $this->post(route('payroll.generate'), ['bulan' => '2026-11'])->assertRedirect();

        // Verifikasi CC bebas poin telat
        $this->assertSame(0, (int) NegativePoint::where('karyawan_id', $cc->id)->where('periode_bulan', '2026-11')->sum('poin'));

        // Verifikasi KPI Staff: telat 60/125 -> skor 52.00
        $kpiStaff = KpiPenilaian::with('items')->where('karyawan_id', $staff->id)->where('periode_bulan', '2026-11')->firstOrFail();
        $telatItem = $kpiStaff->items->firstWhere('nama_indikator', 'Akumulasi Keterlambatan (Max 125 Mnt)');
        $this->assertEquals(52.0, (float) $telatItem->skor);

        // Verifikasi KPI Host: 23 masuk + 1 kosong -> 23/24 = 95.83
        $kpiHost = KpiPenilaian::with('items')->where('karyawan_id', $host->id)->where('periode_bulan', '2026-11')->firstOrFail();
        $hadirHostItem = $kpiHost->items->firstWhere('nama_indikator', 'Kehadiran Shift Host (%)');
        $this->assertEquals(95.83, (float) $hadirHostItem->skor);

        // Verifikasi Slip Gaji Staff Nov 2026 (25 hr): 2.500.000 - 100.000 (izin 1 hr) - 10.000 (izin larangan 2 poin) - 105.000 (telat 60 mnt = 13 poin? 3+floor(49/5)=12 -> 60.000)
        // Telat 60 mnt: 11+ = 3 poin + floor((60-11)/5) = 3 + 9 = 12 poin = Rp 60.000; izin larangan 2 poin = Rp 10.000; potong absen 1 hr = Rp 100.000
        $period = PayrollPeriod::where('kode_periode', '2026-11')->firstOrFail();
        $slipStaff = SlipGaji::where('payroll_period_id', $period->id)->where('karyawan_id', $staff->id)->firstOrFail();
        $this->assertSame(2330000, (int) $slipStaff->gaji_bersih);

        // Cek halaman master & operasional utama merespons 200
        foreach (['karyawan.index', 'divisi.index', 'jabatan.index', 'kategori-sop.index', 'cabang.index', 'aturan.index', 'poin.index', 'payroll.index', 'kpi.penilaian.index'] as $routeName) {
            $this->get(route($routeName))->assertStatus(200);
        }
    }
}
