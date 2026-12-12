<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GajiKaryawanTunjangan extends Model
{
    protected $table = 'gaji_karyawan_tunjangan';
    protected $guarded = ['id'];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function masterTunjangan(): BelongsTo
    {
        return $this->belongsTo(MasterTunjangan::class, 'master_tunjangan_id');
    }
}
