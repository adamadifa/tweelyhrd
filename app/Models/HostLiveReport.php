<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostLiveReport extends Model
{
    protected $table = 'host_live_reports';
    protected $guarded = ['id'];
    protected $casts = [
        'tanggal' => 'date',
        'is_cohost' => 'boolean',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(HostLiveSession::class, 'host_live_session_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
