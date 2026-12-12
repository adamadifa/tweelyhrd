<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GajiKaryawan extends Model
{
    protected $table = 'gaji_karyawan';
    protected $guarded = ['id'];
    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
