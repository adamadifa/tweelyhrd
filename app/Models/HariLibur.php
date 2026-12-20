<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    protected $table = 'hari_libur';
    protected $guarded = ['id'];

    protected $casts = [
        'tanggal' => 'date',
        'is_aktif' => 'boolean',
    ];

    public function appliesToKaryawan(Karyawan $karyawan): bool
    {
        return match ($this->cakupan_karyawan) {
            'semua' => true,
            'kecuali_host' => !$karyawan->isHostLive(),
            'staff_kantor_saja' => $karyawan->isStaffReguler(),
            'kustom' => $karyawan->matchesTargetLabels($this->target_khusus, true),
            default => false,
        };
    }
}
