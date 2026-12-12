<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Karyawan extends Model
{
    protected $table = 'karyawan';
    protected $guarded = ['id'];

    protected $casts = [
        'is_aktif' => 'boolean',
        'tanggal_masuk' => 'date',
        'tanggal_lahir' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'divisi_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function hostShiftRates(): HasMany
    {
        return $this->hasMany(HostShiftRate::class, 'karyawan_id');
    }

    public static function hostLiveCodes(): array
    {
        return ['host_live', 'hl'];
    }

    public static function contentCreatorCodes(): array
    {
        return ['content_creator', 'cc'];
    }

    public static function staffRegulerCodes(): array
    {
        return ['staff_kantor', 'mj'];
    }

    public function isHostLive(): bool
    {
        return in_array(strtolower((string) $this->kategori_kerja), self::hostLiveCodes(), true);
    }

    public function isContentCreator(): bool
    {
        return in_array(strtolower((string) $this->kategori_kerja), self::contentCreatorCodes(), true);
    }

    public function isStaffReguler(): bool
    {
        return in_array(strtolower((string) $this->kategori_kerja), self::staffRegulerCodes(), true);
    }
}
