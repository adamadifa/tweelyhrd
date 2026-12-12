<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriPelanggaran extends Model
{
    protected $table = 'kategori_pelanggaran';
    protected $guarded = ['id'];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(MasterPelanggaran::class, 'kategori_pelanggaran', 'kode');
    }

    public function badgeClasses(): string
    {
        return match ($this->warna_badge) {
            'rose'    => 'bg-rose-50 text-rose-700',
            'amber'   => 'bg-amber-50 text-amber-700',
            'emerald' => 'bg-emerald-50 text-emerald-700',
            'sky'     => 'bg-sky-50 text-sky-700',
            'violet'  => 'bg-violet-50 text-violet-700',
            default   => 'bg-slate-100 text-slate-700',
        };
    }
}
