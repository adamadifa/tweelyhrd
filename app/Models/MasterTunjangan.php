<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterTunjangan extends Model
{
    protected $table = 'master_tunjangan';
    protected $guarded = ['id'];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function gajiKaryawanTunjangan(): HasMany
    {
        return $this->hasMany(GajiKaryawanTunjangan::class, 'master_tunjangan_id');
    }
}
