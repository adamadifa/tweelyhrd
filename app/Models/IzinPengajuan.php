<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IzinPengajuan extends Model
{
    protected $table = 'izin_pengajuan';
    protected $guarded = ['id'];
    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'ada_surat_dokter' => 'boolean',
        'is_hari_larangan' => 'boolean',
        'is_bentrok_sedivisi' => 'boolean',
        'is_telat_pengajuan' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function masterCuti(): BelongsTo
    {
        return $this->belongsTo(MasterCuti::class, 'master_cuti_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
