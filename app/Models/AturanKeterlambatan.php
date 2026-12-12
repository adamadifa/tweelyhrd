<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanKeterlambatan extends Model
{
    protected $table = 'aturan_keterlambatan';
    protected $guarded = ['id'];
    protected $casts = ['is_aktif' => 'boolean'];
}
