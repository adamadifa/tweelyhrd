<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pinjaman extends Model
{
    protected $table = 'pinjaman';
    protected $guarded = ['id'];
    protected $casts = ['tanggal_pinjam' => 'date'];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function cicilan(): HasMany
    {
        return $this->hasMany(PinjamanCicilan::class, 'pinjaman_id')
            ->orderBy('cicilan_ke')
            ->orderBy('periode_bulan')
            ->orderBy('id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PinjamanPembayaran::class, 'pinjaman_id')
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id');
    }
}
