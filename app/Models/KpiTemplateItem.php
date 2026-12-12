<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiTemplateItem extends Model
{
    protected $table = 'kpi_template_items';
    protected $guarded = ['id'];
    protected $casts = ['is_aktif' => 'boolean'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(KpiTemplate::class, 'kpi_template_id');
    }
}
