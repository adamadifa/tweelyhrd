<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanKompensasi extends Model
{
    protected $table = 'aturan_kompensasi';
    protected $guarded = ['id'];
    protected $casts = ['is_aktif' => 'boolean'];
}
