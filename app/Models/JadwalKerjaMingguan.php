<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalKerjaMingguan extends Model
{
    protected $table = 'jadwal_kerja_mingguan';
    protected $guarded = ['id'];
    protected $casts = [
        'hari_ke' => 'integer',
        'is_libur' => 'boolean',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function jamKerja(): BelongsTo
    {
        return $this->belongsTo(JamKerja::class, 'jam_kerja_id');
    }
}
