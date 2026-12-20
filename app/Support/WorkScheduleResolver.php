<?php

namespace App\Support;

use App\Models\HariLibur;
use App\Models\JadwalKerjaMingguan;
use App\Models\JadwalKerjaTanggal;
use App\Models\JamKerja;
use App\Models\Karyawan;
use Carbon\Carbon;

class WorkScheduleResolver
{
    /**
     * Resolusi jadwal kerja karyawan pada tanggal tertentu.
     * Prioritas:
     * 1. Jadwal Per Tanggal (jadwal_kerja_tanggal)
     * 2. Jadwal Mingguan Senin-Minggu (jadwal_kerja_mingguan)
     * 3. Pengaturan Default Kategori (aturan_kebijakan)
     *
     * @return array{
     *   source: string,
     *   nama: string,
     *   is_libur: bool,
     *   lintas_hari: bool,
     *   jam_masuk: string,
     *   jam_istirahat_keluar: ?string,
     *   jam_istirahat_masuk: ?string,
     *   jam_pulang: string,
     *   jam_kerja_id: ?int
     * }
     */
    public static function resolveFor(Karyawan $karyawan, Carbon|string $tanggal): array
    {
        $date = $tanggal instanceof Carbon ? $tanggal->copy() : Carbon::parse($tanggal);
        $tglStr = $date->toDateString();
        $hariKe = (int) $date->dayOfWeekIso;

        $override = JadwalKerjaTanggal::with('jamKerja')
            ->where('karyawan_id', $karyawan->id)
            ->whereDate('tanggal', $tglStr)
            ->first();

        if ($override) {
            return self::formatFromRecord($karyawan, 'tanggal', $override->is_libur, $override->jamKerja, $hariKe);
        }

        $libur = HariLibur::where('is_aktif', true)
            ->whereDate('tanggal', $tglStr)
            ->get()
            ->first(fn ($h) => $h->appliesToKaryawan($karyawan));

        if ($libur) {
            return self::formatLibur($karyawan, $libur->nama_libur, $hariKe);
        }

        $weekly = JadwalKerjaMingguan::with('jamKerja')
            ->where('karyawan_id', $karyawan->id)
            ->where('hari_ke', $hariKe)
            ->first();

        if ($weekly) {
            return self::formatFromRecord($karyawan, 'mingguan', $weekly->is_libur, $weekly->jamKerja, $hariKe);
        }

        return self::defaultFor($karyawan, $hariKe);
    }

    /**
     * Bulk-resolve jadwal kerja untuk banyak karyawan selama 1 rentang tanggal (zero N+1).
     *
     * @param  iterable<Karyawan>  $karyawanList
     * @return array<int, array<string, array<string, mixed>>>
     */
    public static function resolveRangeForEmployees(iterable $karyawanList, Carbon $start, Carbon $end): array
    {
        $list = collect($karyawanList);
        $ids = $list->pluck('id')->all();
        if (empty($ids)) {
            return [];
        }

        $overrides = JadwalKerjaTanggal::with('jamKerja')
            ->whereIn('karyawan_id', $ids)
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $end->toDateString())
            ->get()
            ->groupBy('karyawan_id')
            ->map(fn ($rows) => $rows->keyBy(fn ($r) => $r->tanggal->format('Y-m-d')));

        $weeklies = JadwalKerjaMingguan::with('jamKerja')
            ->whereIn('karyawan_id', $ids)
            ->get()
            ->groupBy('karyawan_id')
            ->map(fn ($rows) => $rows->keyBy('hari_ke'));

        $liburByDate = HariLibur::where('is_aktif', true)
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $end->toDateString())
            ->get()
            ->groupBy(fn ($h) => $h->tanggal->format('Y-m-d'));

        $result = [];
        foreach ($list as $kar) {
            $karOverrides = $overrides->get($kar->id, collect());
            $karWeeklies = $weeklies->get($kar->id, collect());

            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $tglStr = $d->format('Y-m-d');
                $hariKe = (int) $d->dayOfWeekIso;

                if ($ov = $karOverrides->get($tglStr)) {
                    $result[$kar->id][$tglStr] = self::formatFromRecord($kar, 'tanggal', $ov->is_libur, $ov->jamKerja, $hariKe);
                } elseif ($libur = $liburByDate->get($tglStr, collect())->first(fn ($h) => $h->appliesToKaryawan($kar))) {
                    $result[$kar->id][$tglStr] = self::formatLibur($kar, $libur->nama_libur, $hariKe);
                } elseif ($wk = $karWeeklies->get($hariKe)) {
                    $result[$kar->id][$tglStr] = self::formatFromRecord($kar, 'mingguan', $wk->is_libur, $wk->jamKerja, $hariKe);
                } else {
                    $result[$kar->id][$tglStr] = self::defaultFor($kar, $hariKe);
                }
            }
        }

        return $result;
    }

    private static function formatLibur(Karyawan $karyawan, string $namaLibur, int $hariKe): array
    {
        $def = self::defaultFor($karyawan, $hariKe);
        return array_merge($def, [
            'source' => 'hari_libur',
            'nama' => $namaLibur,
            'is_libur' => true,
            'jam_kerja_id' => null,
        ]);
    }

    private static function formatFromRecord(Karyawan $karyawan, string $source, bool $isLibur, ?JamKerja $jk, int $hariKe): array
    {
        if ($isLibur || !$jk) {
            $def = self::defaultFor($karyawan, $hariKe);
            return array_merge($def, [
                'source' => $source,
                'nama' => 'Libur',
                'is_libur' => true,
                'jam_kerja_id' => null,
            ]);
        }

        return [
            'source' => $source,
            'nama' => $jk->nama,
            'is_libur' => false,
            'lintas_hari' => (bool) $jk->lintas_hari,
            'jam_masuk' => substr((string) $jk->jam_masuk, 0, 5),
            'jam_istirahat_keluar' => $jk->jam_istirahat_keluar ? substr((string) $jk->jam_istirahat_keluar, 0, 5) : null,
            'jam_istirahat_masuk' => $jk->jam_istirahat_masuk ? substr((string) $jk->jam_istirahat_masuk, 0, 5) : null,
            'jam_pulang' => substr((string) $jk->jam_pulang, 0, 5),
            'jam_kerja_id' => $jk->id,
        ];
    }

    public static function defaultFor(Karyawan $karyawan, int $hariKe): array
    {
        if ($karyawan->isContentCreator()) {
            $ccDefaultId = Policy::int('cc_default_jam_kerja_id', 0);
            if ($ccDefaultId > 0 && ($jk = JamKerja::find($ccDefaultId))) {
                return self::formatFromRecord($karyawan, 'default', false, $jk, $hariKe);
            }

            return [
                'source' => 'default',
                'nama' => 'Default CC',
                'is_libur' => false,
                'lintas_hari' => false,
                'jam_masuk' => Policy::time('cc_jam_masuk', '09:00'),
                'jam_istirahat_keluar' => null,
                'jam_istirahat_masuk' => null,
                'jam_pulang' => Policy::time('cc_jam_pulang', '17:00'),
                'jam_kerja_id' => null,
            ];
        }

        $hariLibur = Policy::int('hari_libur_mingguan', 7);
        if ($hariKe === $hariLibur) {
            return [
                'source' => 'default',
                'nama' => 'Libur Mingguan',
                'is_libur' => true,
                'lintas_hari' => false,
                'jam_masuk' => Policy::time('staff_jam_masuk', '08:00'),
                'jam_istirahat_keluar' => Policy::time('staff_jam_istirahat_keluar', '12:00'),
                'jam_istirahat_masuk' => Policy::time('staff_jam_istirahat_masuk', '13:00'),
                'jam_pulang' => Policy::time('staff_jam_pulang', '17:00'),
                'jam_kerja_id' => null,
            ];
        }

        $staffDefaultId = Policy::int('staff_default_jam_kerja_id', 0);
        if ($staffDefaultId > 0 && ($jk = JamKerja::find($staffDefaultId))) {
            return self::formatFromRecord($karyawan, 'default', false, $jk, $hariKe);
        }

        return [
            'source' => 'default',
            'nama' => 'Default Manajemen',
            'is_libur' => false,
            'lintas_hari' => false,
            'jam_masuk' => Policy::time('staff_jam_masuk', '08:00'),
            'jam_istirahat_keluar' => Policy::time('staff_jam_istirahat_keluar', '12:00'),
            'jam_istirahat_masuk' => Policy::time('staff_jam_istirahat_masuk', '13:00'),
            'jam_pulang' => Policy::time('staff_jam_pulang', '17:00'),
            'jam_kerja_id' => null,
        ];
    }
}
