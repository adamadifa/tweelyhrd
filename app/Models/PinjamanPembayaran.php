<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PinjamanPembayaran extends Model
{
    protected $table = 'pinjaman_pembayaran';
    protected $guarded = ['id'];
    protected $casts = ['tanggal_bayar' => 'date'];

    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(Pinjaman::class, 'pinjaman_id');
    }
}
