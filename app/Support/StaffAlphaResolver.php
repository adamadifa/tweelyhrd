<?php

namespace App\Support;

use App\Models\IzinPengajuan;
use App\Models\Karyawan;
use App\Models\Presensi;
use Carbon\Carbon;

class StaffAlphaResolver
{
    /**
     * Deteksi tanggal hari kerja Staff/Manajemen yang sudah lewat (< $today),
     * tidak libur sesuai jadwal, belum ada record Presensi, dan tidak ada Izin disetujui.
     *
     * @param  iterable<Karyawan>  $karyawanList
     * @param  array<int, array<string, array<string, mixed>>>|null  $jadwalMatrix
     * @return array<int, array<string, array{tanggal: Carbon, jam_kerja_id: ?int}>>
     */
    public static function missingWorkdays(
        iterable $karyawanList,
        Carbon $start,
        Carbon $end,
        ?array $jadwalMatrix = null,
        ?Carbon $today = null
    ): array {
        $staffList = collect($karyawanList)->filter->isStaffReguler()->values();
        if ($staffList->isEmpty()) {
            return [];
        }

        $todayStart = ($today ? $today->copy() : now())->startOfDay();
        $yesterday = $todayStart->copy()->subDay();
        $limitEnd = $end->copy()->startOfDay()->min($yesterday);
        $rangeStart = $start->copy()->startOfDay();

        if ($rangeStart->gt($limitEnd)) {
            return [];
        }

        $jadwalMatrix ??= WorkScheduleResolver::resolveRangeForEmployees($staffList, $rangeStart, $limitEnd);
        $staffIds = $staffList->pluck('id')->all();

        $existingPresensi = Presensi::whereIn('karyawan_id', $staffIds)
            ->whereBetween('tanggal', [$rangeStart->toDateString(), $limitEnd->toDateString()])
            ->get(['karyawan_id', 'tanggal'])
            ->groupBy('karyawan_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->tanggal->format('Y-m-d') => true]));

        $approvedIzin = IzinPengajuan::whereIn('karyawan_id', $staffIds)
            ->where('status', 'disetujui')
            ->whereDate('tanggal_mulai', '<=', $limitEnd->toDateString())
            ->whereDate('tanggal_selesai', '>=', $rangeStart->toDateString())
            ->get(['karyawan_id', 'tanggal_mulai', 'tanggal_selesai'])
            ->groupBy('karyawan_id');

        $missing = [];
        foreach ($staffList as $kar) {
            $joinDate = $kar->tanggal_masuk ? $kar->tanggal_masuk->copy()->startOfDay() : null;
            $karPresensi = $existingPresensi->get($kar->id, collect());
            $karIzin = $approvedIzin->get($kar->id, collect());

            for ($d = $rangeStart->copy(); $d->lte($limitEnd); $d->addDay()) {
                if ($joinDate && $d->lt($joinDate)) {
                    continue;
                }

                $tglStr = $d->format('Y-m-d');
                if ($karPresensi->has($tglStr)) {
                    continue;
                }

                $jadwal = $jadwalMatrix[$kar->id][$tglStr] ?? null;
                if ($jadwal && ($jadwal['is_libur'] ?? false)) {
                    continue;
                }

                $hasIzin = $karIzin->contains(
                    fn ($iz) => $d->betweenIncluded($iz->tanggal_mulai->copy()->startOfDay(), $iz->tanggal_selesai->copy()->startOfDay())
                );
                if ($hasIzin) {
                    continue;
                }

                $missing[$kar->id][$tglStr] = [
                    'tanggal' => $d->copy(),
                    'jam_kerja_id' => $jadwal['jam_kerja_id'] ?? null,
                ];
            }
        }

        return $missing;
    }
}
