<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterPlatform extends Model
{
    protected $table = 'master_platforms';
    protected $guarded = ['id'];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];
}
