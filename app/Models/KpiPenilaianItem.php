<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiPenilaianItem extends Model
{
    protected $table = 'kpi_penilaian_items';
    protected $guarded = ['id'];

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(KpiPenilaian::class, 'kpi_penilaian_id');
    }
}
