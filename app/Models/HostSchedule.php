<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostSchedule extends Model
{
    protected $table = 'host_schedules';
    protected $guarded = ['id'];
    protected $casts = ['tanggal' => 'date'];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(HostShift::class, 'host_shift_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function backupOleh(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'backup_oleh_karyawan_id');
    }
}
