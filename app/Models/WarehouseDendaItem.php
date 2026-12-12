<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseDendaItem extends Model
{
    protected $table = 'warehouse_denda_items';
    protected $guarded = ['id'];

    public function warehouseDenda(): BelongsTo
    {
        return $this->belongsTo(WarehouseDenda::class, 'warehouse_denda_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
