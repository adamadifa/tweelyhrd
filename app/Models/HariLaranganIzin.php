<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class HariLaranganIzin extends Model
{
    protected $table = 'hari_larangan_izin';
    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_khusus' => 'date',
        'is_aktif' => 'boolean',
    ];

    public function matchesDate(CarbonInterface $tgl): bool
    {
        return ($this->tipe_aturan === 'hari_mingguan' && (int) $tgl->dayOfWeekIso === (int) $this->hari_ke)
            || ($this->tipe_aturan === 'tanggal_kembar' && $tgl->day === $tgl->month)
            || ($this->tipe_aturan === 'tanggal_khusus' && $this->tanggal_khusus && $tgl->isSameDay($this->tanggal_khusus));
    }

    public function appliesToKaryawan(Karyawan $karyawan): bool
    {
        if ($karyawan->matchesTargetLabels($this->dikecualikan, false)) {
            return false;
        }

        return $karyawan->matchesTargetLabels($this->berlaku_untuk, true);
    }
}
