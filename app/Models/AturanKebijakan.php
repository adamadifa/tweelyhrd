<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanKebijakan extends Model
{
    protected $table = 'aturan_kebijakan';
    protected $guarded = ['id'];

    protected $casts = [
        'opsi' => 'array',
        'is_aktif' => 'boolean',
    ];
}
