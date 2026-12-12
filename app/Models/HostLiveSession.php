<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HostLiveSession extends Model
{
    protected $table = 'host_live_sessions';
    protected $guarded = ['id'];
    protected $casts = [
        'tanggal' => 'date',
        'jam_checkin' => 'datetime',
        'jam_checkout' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(HostSchedule::class, 'host_schedule_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(HostShift::class, 'host_shift_id');
    }

    public function report(): HasOne
    {
        return $this->hasOne(HostLiveReport::class, 'host_live_session_id');
    }
}
