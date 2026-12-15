<?php

namespace Database\Seeders;

use App\Models\IzinPengajuan;
use App\Models\Karyawan;
use App\Models\MasterCuti;
use App\Models\User;
use Illuminate\Database\Seeder;

class DummyIzinPengajuanSeeder extends Seeder
{
    public function run(): void
    {
        $karyawanList = Karyawan::where('is_aktif', true)->orderBy('id')->get();
        if ($karyawanList->isEmpty()) {
            $this->command?->warn('Tidak ada karyawan aktif untuk seed ajuan izin.');
            return;
        }

        $cutiMap = MasterCuti::all()->keyBy('kode_cuti');
        $approverId = User::orderBy('id')->value('id');

        $pickKaryawan = fn (int $idx) => $karyawanList[$idx % $karyawanList->count()]->id;
        $byNik = fn (string $nik, int $fallbackIdx) => $karyawanList->firstWhere('nik', $nik)?->id ?? $pickKaryawan($fallbackIdx);

        $samples = [
            // 1. IZIN
            [
                'karyawan_id' => $byNik('TWL-STF-01', 1),
                'kode_cuti' => 'IZIN-PRIBADI',
                'mulai' => '2026-11-14',
                'selesai' => '2026-11-14',
                'durasi' => 'penuh',
                'surat' => false,
                'alasan' => 'Izin keperluan keluarga (dummy)',
                'status' => 'disetujui',
            ],
            [
                'karyawan_id' => $pickKaryawan(3),
                'kode_cuti' => 'IZIN-PRIBADI',
                'mulai' => '2026-12-16',
                'selesai' => '2026-12-16',
                'durasi' => 'penuh',
                'surat' => false,
                'alasan' => 'Urusan administrasi bank (dummy)',
                'status' => 'pending',
            ],
            // 2. SAKIT
            [
                'karyawan_id' => $byNik('TWL-WHS-01', 2),
                'kode_cuti' => 'IZIN-SAKIT',
                'mulai' => '2026-11-11',
                'selesai' => '2026-11-11',
                'durasi' => 'penuh',
                'surat' => true,
                'alasan' => 'Demam tinggi, ada surat dokter (dummy)',
                'status' => 'disetujui',
            ],
            [
                'karyawan_id' => $pickKaryawan(4),
                'kode_cuti' => 'IZIN-SAKIT',
                'mulai' => '2026-12-15',
                'selesai' => '2026-12-16',
                'durasi' => 'penuh',
                'surat' => false,
                'alasan' => 'Flu & istirahat di rumah (dummy)',
                'status' => 'pending',
            ],
            // 3. CUTI
            [
                'karyawan_id' => $byNik('TWL-STF-01', 1),
                'kode_cuti' => 'CUTI-TAHUN',
                'mulai' => '2026-11-28',
                'selesai' => '2026-11-28',
                'durasi' => 'penuh',
                'surat' => false,
                'alasan' => 'Cuti acara keluarga (dummy)',
                'status' => 'disetujui',
            ],
            [
                'karyawan_id' => $pickKaryawan(5),
                'kode_cuti' => 'CUTI-NIKAH',
                'mulai' => '2026-12-21',
                'selesai' => '2026-12-23',
                'durasi' => 'penuh',
                'surat' => false,
                'alasan' => 'Cuti menikah (dummy)',
                'status' => 'pending',
            ],
            // 4. PULANG CEPAT
            [
                'karyawan_id' => $pickKaryawan(0),
                'kode_cuti' => 'IZIN-PULANG-CEPAT',
                'mulai' => '2026-12-10',
                'selesai' => '2026-12-10',
                'durasi' => 'setengah_hari',
                'surat' => false,
                'alasan' => 'Pulang cepat jemput keluarga di stasiun (dummy)',
                'status' => 'disetujui',
            ],
            [
                'karyawan_id' => $pickKaryawan(2),
                'kode_cuti' => 'IZIN-PULANG-CEPAT',
                'mulai' => '2026-12-14',
                'selesai' => '2026-12-14',
                'durasi' => 'setengah_hari',
                'surat' => false,
                'alasan' => 'Pulang cepat kontrol kesehatan (dummy)',
                'status' => 'pending',
            ],
            [
                'karyawan_id' => $pickKaryawan(3),
                'kode_cuti' => 'IZIN-PULANG-CEPAT',
                'mulai' => '2026-12-12',
                'selesai' => '2026-12-12',
                'durasi' => 'setengah_hari',
                'surat' => false,
                'alasan' => 'Pulang cepat acara mendadak (dummy)',
                'status' => 'ditolak',
            ],
        ];

        $count = 0;
        foreach ($samples as $s) {
            $mc = $cutiMap->get($s['kode_cuti']);
            if (!$mc) {
                continue;
            }
            IzinPengajuan::firstOrCreate(
                [
                    'karyawan_id' => $s['karyawan_id'],
                    'master_cuti_id' => $mc->id,
                    'tanggal_mulai' => $s['mulai'],
                    'tanggal_selesai' => $s['selesai'],
                ],
                [
                    'jenis' => $mc->kode_cuti,
                    'durasi_tipe' => $s['durasi'],
                    'ada_surat_dokter' => $s['surat'],
                    'alasan' => $s['alasan'],
                    'status' => $s['status'],
                    'is_hari_larangan' => false,
                    'is_bentrok_sedivisi' => false,
                    'is_telat_pengajuan' => false,
                    'approved_by' => $s['status'] !== 'pending' ? $approverId : null,
                    'approved_at' => $s['status'] !== 'pending' ? now() : null,
                ]
            );
            $count++;
        }

        $this->command?->info("Berhasil seed {$count} data dummy ajuan (Izin, Sakit, Cuti, Pulang Cepat).");
    }
}
