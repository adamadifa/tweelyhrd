<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterPelanggaran extends Model
{
    protected $table = 'master_pelanggaran';
    protected $guarded = ['id'];
    protected $casts = ['is_otomatis' => 'boolean', 'is_aktif' => 'boolean'];
}
