<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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

    public function cabangs(): BelongsToMany
    {
        return $this->belongsToMany(Cabang::class, 'karyawan_cabang', 'karyawan_id', 'cabang_id')->withTimestamps();
    }

    public function allowedCabangs(): Collection
    {
        $this->loadMissing(['cabang', 'cabangs']);
        $list = $this->cabangs->where('is_aktif', true)->values();
        if ($list->isEmpty() && $this->cabang && $this->cabang->is_aktif) {
            return collect([$this->cabang]);
        }
        return $list;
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

    public function badgeColor(): string
    {
        if (is_string($this->warna_badge) && preg_match('/^#[0-9A-Fa-f]{6}$/', $this->warna_badge)) {
            return strtoupper($this->warna_badge);
        }
        $palette = ['#EC4899', '#0EA5E9', '#8B5CF6', '#10B981', '#F59E0B', '#6366F1'];
        return $palette[((int) $this->id) % count($palette)];
    }

    public function matchesTargetLabels(?string $csv, bool $allowAll = false): bool
    {
        if (trim((string) $csv) === '') {
            return false;
        }

        $this->loadMissing(['divisi', 'jabatan']);

        $labels = [];
        $katKode = strtolower(trim((string) $this->kategori_kerja));
        if ($katKode !== '') {
            $labels[] = $katKode;
            $labels[] = str_replace('_', ' ', $katKode);
            if ($this->isStaffReguler()) {
                $labels[] = 'staff kantor';
            } elseif ($this->isContentCreator()) {
                $labels[] = 'content creator';
            } elseif ($this->isHostLive()) {
                $labels[] = 'host live';
            }
            $katNama = KategoriSop::where('kode', $this->kategori_kerja)->value('nama_kategori');
            if ($katNama) {
                $labels[] = strtolower(trim($katNama));
            }
        }
        if ($this->divisi?->nama_divisi) {
            $div = strtolower(trim($this->divisi->nama_divisi));
            $labels[] = $div;
            $labels[] = 'divisi ' . $div;
        }
        if ($this->jabatan?->nama_jabatan) {
            $labels[] = strtolower(trim($this->jabatan->nama_jabatan));
        }
        $labels = array_values(array_unique(array_filter($labels)));

        $tokens = array_filter(array_map(fn ($t) => strtolower(trim($t)), explode(',', (string) $csv)));
        foreach ($tokens as $tok) {
            if ($allowAll && in_array($tok, ['semua', 'semua karyawan', 'all'], true)) {
                return true;
            }
            $normalized = trim((string) preg_replace('/^(semua|divisi)\s+/i', '', $tok));
            foreach ($labels as $lbl) {
                $lblNorm = trim((string) preg_replace('/^(semua|divisi)\s+/i', '', $lbl));
                if ($lbl === $tok || $lblNorm === $normalized) {
                    return true;
                }
            }
        }

        return false;
    }
}
