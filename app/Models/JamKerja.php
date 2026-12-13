<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JamKerja extends Model
{
    protected $table = 'jam_kerja';
    protected $guarded = ['id'];
    protected $casts = [
        'lintas_hari' => 'boolean',
        'is_aktif' => 'boolean',
    ];

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'jam_kerja_id');
    }
}
