<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\Presensi;
use App\Support\WorkScheduleResolver;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DummyManajemenNovemberSeeder extends Seeder
{
    public function run(): void
    {
        $karyawanList = Karyawan::whereNotIn(
            'kategori_kerja',
            array_merge(Karyawan::hostLiveCodes(), Karyawan::contentCreatorCodes())
        )
            ->where('is_aktif', true)
            ->orderBy('id')
            ->get();

        if ($karyawanList->isEmpty()) {
            $this->command?->warn('Tidak ada karyawan aktif kategori Manajemen.');
            return;
        }

        // Kasus khusus per NIK di November 2026
        $specialCases = [
            '14.06.075' => [
                '2026-11-04' => ['status' => 'hadir', 'in' => '08:08:00', 'out' => '17:05:00'], // telat 8 mnt
                '2026-11-12' => ['status' => 'hadir', 'in' => '07:50:00', 'out' => '18:30:00'], // lembur 90 mnt
            ],
            'TWL-STF-01' => [
                '2026-11-06' => ['status' => 'hadir', 'in' => '08:12:00', 'out' => '17:04:00'], // telat 12 mnt
                '2026-11-14' => ['status' => 'izin', 'ket' => 'Izin urusan keluarga'],
                '2026-11-23' => ['status' => 'hadir', 'in' => '08:25:00', 'out' => '17:10:00'], // telat 25 mnt
                '2026-11-28' => ['status' => 'cuti', 'ket' => 'Cuti tahunan'],
            ],
            'TWL-WHS-01' => [
                '2026-11-03' => ['status' => 'hadir', 'in' => '08:15:00', 'out' => '18:00:00'], // telat 15 mnt + lembur 60 mnt
                '2026-11-11' => ['status' => 'sakit', 'ket' => 'Sakit demam'],
                '2026-11-17' => ['status' => 'hadir', 'in' => '08:35:00', 'out' => '17:05:00'], // telat 35 mnt
                '2026-11-21' => ['status' => 'setengah_hari', 'in' => '08:00:00', 'out' => '12:30:00', 'ket' => 'Setengah hari izin'],
            ],
            'TWL-WHS-02' => [
                '2026-11-07' => ['status' => 'hadir', 'in' => '07:55:00', 'out' => '16:20:00', 'pulang_cepat' => true, 'ket' => 'Pulang cepat tanpa izin'],
                '2026-11-18' => ['status' => 'alpha', 'ket' => 'Tidak hadir tanpa keterangan'],
                '2026-11-25' => ['status' => 'izin', 'ket' => 'Izin keperluan pribadi'],
            ],
            'TWL-WHS-03' => [
                '2026-11-05' => ['status' => 'hadir', 'in' => '08:06:00', 'out' => '17:10:00'],
                '2026-11-10' => ['status' => 'hadir', 'in' => '08:10:00', 'out' => '18:15:00'],
                '2026-11-19' => ['status' => 'hadir', 'in' => '08:18:00', 'out' => '18:20:00'],
            ],
            'TWL-WHS-04' => [
                '2026-11-05' => ['status' => 'sakit', 'ket' => 'Sakit flu'],
                '2026-11-19' => ['status' => 'cuti', 'ket' => 'Cuti keluarga'],
                '2026-11-20' => ['status' => 'cuti', 'ket' => 'Cuti keluarga'],
                '2026-11-26' => ['status' => 'hadir', 'in' => '07:52:00', 'out' => '18:05:00'],
            ],
        ];

        $start = Carbon::parse('2026-11-01');
        $end = Carbon::parse('2026-11-30');
        $created = 0;

        foreach ($karyawanList as $idx => $kar) {
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $tglStr = $d->toDateString();
                $sched = WorkScheduleResolver::resolveFor($kar, $d);

                if ($sched['is_libur']) {
                    continue;
                }

                $case = $specialCases[$kar->nik][$tglStr] ?? null;

                if ($case && in_array($case['status'], ['izin', 'sakit', 'cuti', 'alpha'], true)) {
                    Presensi::updateOrCreate(
                        ['karyawan_id' => $kar->id, 'tanggal' => $tglStr],
                        [
                            'jam_masuk' => null,
                            'jam_istirahat_keluar' => null,
                            'jam_istirahat_masuk' => null,
                            'jam_pulang' => null,
                            'menit_telat' => 0,
                            'menit_lembur' => 0,
                            'is_pulang_cepat_tanpa_izin' => false,
                            'status' => $case['status'],
                            'keterangan' => $case['ket'] ?? 'Dummy Nov 2026',
                        ]
                    );
                    $created++;
                    continue;
                }

                $status = $case['status'] ?? 'hadir';
                $jamMasukTarget = $sched['jam_masuk'] . ':00';
                $jamPulangTarget = $sched['jam_pulang'] . ':00';

                // Variasi jam masuk/pulang normal agar realistis
                $inOffset = ($idx + $d->day) % 12; // 0..11 menit sebelum jam masuk
                $defaultIn = Carbon::parse($tglStr . ' ' . $jamMasukTarget)->subMinutes($inOffset + 2)->format('H:i:s');
                $outBonus = (($idx * 3 + $d->day) % 18); // 2..19 menit sesudah jam pulang
                $defaultOut = Carbon::parse($tglStr . ' ' . $jamPulangTarget)->addMinutes($outBonus + 2)->format('H:i:s');

                $jamIn = $case['in'] ?? $defaultIn;
                $jamOut = $case['out'] ?? $defaultOut;

                $inCarbon = Carbon::parse($tglStr . ' ' . $jamIn);
                $targetIn = Carbon::parse($tglStr . ' ' . $jamMasukTarget);
                $menitTelat = $inCarbon->greaterThan($targetIn) ? (int) $targetIn->diffInMinutes($inCarbon) : 0;

                $outCarbon = Carbon::parse($tglStr . ' ' . $jamOut);
                $targetOut = Carbon::parse($tglStr . ' ' . $jamPulangTarget);
                if (!empty($sched['lintas_hari']) && $targetOut->lessThanOrEqualTo($targetIn)) {
                    $targetOut->addDay();
                    if ($outCarbon->lessThan($targetIn)) {
                        $outCarbon->addDay();
                    }
                }
                $menitLembur = ($status === 'hadir' && $outCarbon->greaterThan($targetOut))
                    ? (int) $targetOut->diffInMinutes($outCarbon)
                    : 0;

                $istKeluar = $status === 'hadir' ? ($sched['jam_istirahat_keluar'] ? $sched['jam_istirahat_keluar'] . ':00' : '12:00:00') : null;
                $istMasuk = $status === 'hadir' ? ($sched['jam_istirahat_masuk'] ? $sched['jam_istirahat_masuk'] . ':00' : '13:00:00') : null;

                Presensi::updateOrCreate(
                    ['karyawan_id' => $kar->id, 'tanggal' => $tglStr],
                    [
                        'jam_kerja_id' => $sched['jam_kerja_id'] ?? null,
                        'jam_masuk' => $jamIn,
                        'jam_istirahat_keluar' => $istKeluar,
                        'jam_istirahat_masuk' => $istMasuk,
                        'jam_pulang' => $jamOut,
                        'menit_telat' => $menitTelat,
                        'menit_lembur' => $menitLembur,
                        'is_pulang_cepat_tanpa_izin' => (bool) ($case['pulang_cepat'] ?? false),
                        'status' => $status,
                        'keterangan' => $case['ket'] ?? 'Dummy presensi Manajemen Nov 2026',
                    ]
                );
                $created++;
            }
        }

        $this->command?->info("Berhasil generate {$created} data presensi Manajemen periode November 2026 untuk {$karyawanList->count()} karyawan.");
    }
}
