<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterCuti extends Model
{
    protected $table = 'master_cuti';
    protected $guarded = ['id'];
    protected $casts = [
        'potong_gaji' => 'boolean',
        'cek_bentrok_sedivisi' => 'boolean',
        'wajib_surat_dokter' => 'boolean',
        'is_aktif' => 'boolean',
    ];
}
