<?php

namespace App\Support;

use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CcWeeklyCalculator
{
    /**
     * Hitung rekap mingguan Content Creator untuk 1 bulan dengan menghormati kebijakan:
     * - cc_target_hari_minggu (default 4)
     * - cc_minggu_parsial_mode: prorata | abaikan_parsial | gabung_lintas_bulan
     * - cc_kompensasi_antar_minggu: bool (saling menutupi vs terpisah per minggu)
     *
     * @param  iterable<int>  $karyawanIds
     * @return array{
     *   target_minggu: int,
     *   parsial_mode: string,
     *   kompensasi_antar_minggu: bool,
     *   weeks: array<int, array<string, mixed>>,
     *   by_karyawan: array<int, array<string, mixed>>
     * }
     */
    public static function evaluateMonth(
        Carbon $monthStart,
        Carbon $monthEnd,
        iterable $karyawanIds,
        ?Carbon $asOfDate = null
    ): array {
        $ids = collect($karyawanIds)->filter()->unique()->values()->all();
        $targetMinggu = max(1, Policy::int('cc_target_hari_minggu', 4));
        $parsialMode = (string) Policy::get('cc_minggu_parsial_mode', 'prorata');
        if (!in_array($parsialMode, ['abaikan_parsial', 'prorata', 'gabung_lintas_bulan'], true)) {
            $parsialMode = 'prorata';
        }
        $kompensasi = Policy::enabled('cc_kompensasi_antar_minggu', false);

        $weeks = [];
        $cursor = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $wIdx = 1;
        while ($cursor->lte($monthEnd)) {
            $wStart = $cursor->copy();
            $wEnd = $cursor->copy()->endOfWeek(Carbon::SUNDAY);

            $inMonthStart = $wStart->greaterThan($monthStart) ? $wStart->copy()->startOfDay() : $monthStart->copy()->startOfDay();
            $inMonthEnd = $wEnd->lessThan($monthEnd) ? $wEnd->copy()->endOfDay() : $monthEnd->copy()->endOfDay();
            $daysInMonth = $inMonthStart->lte($inMonthEnd)
                ? ((int) $inMonthStart->copy()->startOfDay()->diffInDays($inMonthEnd->copy()->startOfDay()) + 1)
                : 0;
            $isPartial = $daysInMonth < 7;
            $isFuture = $asOfDate !== null && $wStart->greaterThan($asOfDate);

            if ($parsialMode === 'gabung_lintas_bulan' || !$isPartial) {
                $evalStart = $wStart->copy();
                $evalEnd = $wEnd->copy();
                $target = $targetMinggu;
            } elseif ($parsialMode === 'abaikan_parsial') {
                $evalStart = $inMonthStart->copy();
                $evalEnd = $inMonthEnd->copy();
                $target = null; // minggu parsial tidak dihitung potongan/bonus
            } else {
                // prorata
                $evalStart = $inMonthStart->copy();
                $evalEnd = $inMonthEnd->copy();
                $target = max(1, (int) round($targetMinggu * ($daysInMonth / 7)));
            }

            if ($isFuture) {
                $target = null;
            }

            $weeks[] = [
                'index' => $wIdx,
                'label' => "M{$wIdx} ({$evalStart->format('d/m')}–{$evalEnd->format('d/m')})",
                'start' => $evalStart,
                'end' => $evalEnd,
                'days_in_month' => $daysInMonth,
                'is_partial' => $isPartial,
                'is_future' => $isFuture,
                'target' => $target,
            ];

            $cursor->addWeek();
            $wIdx++;
        }

        $byKaryawan = [];
        if (empty($ids) || empty($weeks)) {
            return [
                'target_minggu' => $targetMinggu,
                'parsial_mode' => $parsialMode,
                'kompensasi_antar_minggu' => $kompensasi,
                'weeks' => $weeks,
                'by_karyawan' => $byKaryawan,
            ];
        }

        $queryStart = collect($weeks)->min(fn ($w) => $w['start']->toDateString());
        $queryEnd = collect($weeks)->max(fn ($w) => $w['end']->toDateString());

        $grouped = Presensi::whereIn('karyawan_id', $ids)
            ->whereBetween('tanggal', [$queryStart, $queryEnd])
            ->whereIn('status', ['hadir', 'setengah_hari'])
            ->get()
            ->groupBy('karyawan_id');

        foreach ($ids as $kid) {
            /** @var Collection<int, Presensi> $rows */
            $rows = $grouped->get($kid, collect());
            $mingguan = [];
            $totalKurang = 0;
            $totalLebih = 0;

            foreach ($weeks as $w) {
                $hadir = $rows->filter(fn ($p) => $p->tanggal->between($w['start'], $w['end']))->count();
                $target = $w['target'];
                if ($target === null) {
                    $selisih = null;
                } else {
                    $selisih = $hadir - $target;
                    if ($selisih < 0) {
                        $totalKurang += abs($selisih);
                    } elseif ($selisih > 0) {
                        $totalLebih += $selisih;
                    }
                }

                $mingguan[] = [
                    'hadir' => $hadir,
                    'target' => $target,
                    'selisih' => $selisih,
                    'is_partial' => $w['is_partial'],
                    'is_future' => $w['is_future'],
                ];
            }

            if ($kompensasi) {
                $net = $totalLebih - $totalKurang;
                $totalKurang = $net < 0 ? abs($net) : 0;
                $totalLebih = $net > 0 ? $net : 0;
            }

            $byKaryawan[$kid] = [
                'mingguan' => $mingguan,
                'total_kurang' => $totalKurang,
                'total_lebih' => $totalLebih,
            ];
        }

        return [
            'target_minggu' => $targetMinggu,
            'parsial_mode' => $parsialMode,
            'kompensasi_antar_minggu' => $kompensasi,
            'weeks' => $weeks,
            'by_karyawan' => $byKaryawan,
        ];
    }
}
