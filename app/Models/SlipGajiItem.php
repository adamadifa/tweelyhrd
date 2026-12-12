<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlipGajiItem extends Model
{
    protected $table = 'slip_gaji_items';
    protected $guarded = ['id'];

    public function slip(): BelongsTo
    {
        return $this->belongsTo(SlipGaji::class, 'slip_gaji_id');
    }
}
