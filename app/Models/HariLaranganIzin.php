<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HariLaranganIzin extends Model
{
    protected $table = 'hari_larangan_izin';
    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_khusus' => 'date',
        'is_aktif' => 'boolean',
    ];
}
