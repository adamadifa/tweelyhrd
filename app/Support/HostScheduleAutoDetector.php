<?php

namespace App\Support;

use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use Carbon\Carbon;

class HostScheduleAutoDetector
{
    /**
     * Tandai otomatis jadwal 'terjadwal' tanpa backup yang sudah melewati jam_selesai + 2 jam
     * dan tidak memiliki sesi check-in sebagai 'kosong'.
     */
    public static function syncExpired(?Carbon $asOf = null): int
    {
        $now = $asOf?->copy() ?? now();

        $candidates = HostSchedule::with('shift')
            ->where('status', 'terjadwal')
            ->where('backup_tipe', 'none')
            ->whereDate('tanggal', '<=', $now->toDateString())
            ->get();

        if ($candidates->isEmpty()) {
            return 0;
        }

        $minDate = $candidates->min(fn ($sc) => $sc->tanggal->toDateString());
        $maxDate = $candidates->max(fn ($sc) => $sc->tanggal->toDateString());

        $sessions = HostLiveSession::whereDate('tanggal', '>=', $minDate)
            ->whereDate('tanggal', '<=', $maxDate)
            ->get(['id', 'host_schedule_id', 'tanggal', 'platform', 'host_shift_id', 'jam_checkout']);

        $byScheduleId = $sessions->whereNotNull('host_schedule_id')->keyBy('host_schedule_id');
        $bySlotKey = $sessions->keyBy(fn ($s) => $s->tanggal->format('Y-m-d') . '|' . $s->platform . '|' . $s->host_shift_id);

        $markedKosong = 0;

        foreach ($candidates as $sc) {
            $shift = $sc->shift;
            if (!$shift) {
                continue;
            }

            $tgl = $sc->tanggal->format('Y-m-d');
            $mulai = Carbon::parse($tgl . ' ' . $shift->jam_mulai);
            $selesai = Carbon::parse($tgl . ' ' . $shift->jam_selesai);
            if ($selesai->lessThanOrEqualTo($mulai)) {
                $selesai->addDay();
            }

            // Toleransi 2 jam setelah jam selesai shift (selaras batas check-in mobile)
            if ($selesai->copy()->addHours(2)->greaterThan($now)) {
                continue;
            }

            $slotKey = $tgl . '|' . $sc->platform . '|' . $sc->host_shift_id;
            $session = $byScheduleId->get($sc->id) ?? $bySlotKey->get($slotKey);

            if ($session) {
                if ($session->jam_checkout !== null) {
                    $sc->update(['status' => 'selesai']);
                }
                continue;
            }

            $sc->update([
                'status' => 'kosong',
                'catatan' => $sc->catatan ?: 'Auto-deteksi: Host tidak check-in',
            ]);
            $markedKosong++;
        }

        return $markedKosong;
    }
}
