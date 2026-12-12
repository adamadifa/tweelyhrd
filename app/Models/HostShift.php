<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostShift extends Model
{
    protected $table = 'host_shifts';
    protected $guarded = ['id'];

    protected $casts = [
        'lintas_hari' => 'boolean',
        'is_aktif' => 'boolean',
    ];

    public function specialRates(): HasMany
    {
        return $this->hasMany(HostShiftRate::class, 'host_shift_id');
    }

    /**
     * Cek jendela waktu absen masuk:
     * - Maksimal 1 jam sebelum jam_mulai
     * - Maksimal 2 jam setelah jam_selesai
     *
     * @return array{allowed: bool, label: ?string, message: ?string}
     */
    public function checkinWindowState(?Carbon $now = null): array
    {
        $now = $now ? $now->copy() : now();
        $today = $now->toDateString();
        $start = Carbon::parse($today . ' ' . $this->jam_mulai);
        $end = Carbon::parse($today . ' ' . $this->jam_selesai);
        if ($this->lintas_hari || $end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        if ($now->lt($start) && $now->diffInMinutes($start) > 60) {
            $buka = $start->copy()->subHour()->format('H:i');
            return [
                'allowed' => false,
                'label' => "Buka {$buka}",
                'message' => "Absen masuk Shift {$this->shift_ke} baru dibuka pukul {$buka} WIB (1 jam sebelum jadwal).",
            ];
        }

        if ($now->gt($end) && $end->diffInMinutes($now) > 120) {
            return [
                'allowed' => false,
                'label' => 'Sesi Lewat',
                'message' => "Absen masuk Shift {$this->shift_ke} sudah ditutup (melebihi 2 jam setelah jam selesai).",
            ];
        }

        return ['allowed' => true, 'label' => null, 'message' => null];
    }
}
