<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalKerjaTanggal extends Model
{
    protected $table = 'jadwal_kerja_tanggal';
    protected $guarded = ['id'];
    protected $casts = [
        'tanggal' => 'date',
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
