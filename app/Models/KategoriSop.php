<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriSop extends Model
{
    protected $table = 'kategori_sop';
    protected $guarded = ['id'];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'kategori_kerja', 'kode');
    }

    public function jabatan(): HasMany
    {
        return $this->hasMany(Jabatan::class, 'kategori_default', 'kode');
    }

    /**
     * Kelas badge Tailwind berdasarkan warna_badge.
     */
    public function badgeClasses(): string
    {
        return match ($this->warna_badge) {
            'violet'  => 'bg-violet-50 text-violet-700 border-violet-200/70',
            'sky'     => 'bg-sky-50 text-sky-700 border-sky-200/70',
            'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200/70',
            'amber'   => 'bg-amber-50 text-amber-700 border-amber-200/70',
            'slate'   => 'bg-slate-100 text-slate-700 border-slate-200/70',
            default   => 'bg-rose-50 text-rose-700 border-rose-200/70',
        };
    }
}
