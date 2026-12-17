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
        $karyawan->loadMissing(['divisi', 'jabatan']);

        $labels = [];
        $katKode = strtolower(trim((string) $karyawan->kategori_kerja));
        if ($katKode !== '') {
            $labels[] = $katKode;
            $labels[] = str_replace('_', ' ', $katKode);
            if ($karyawan->isStaffReguler()) {
                $labels[] = 'staff kantor';
            } elseif ($karyawan->isContentCreator()) {
                $labels[] = 'content creator';
            } elseif ($karyawan->isHostLive()) {
                $labels[] = 'host live';
            }
            $katNama = KategoriSop::where('kode', $karyawan->kategori_kerja)->value('nama_kategori');
            if ($katNama) {
                $labels[] = strtolower(trim($katNama));
            }
        }
        if ($karyawan->divisi?->nama_divisi) {
            $div = strtolower(trim($karyawan->divisi->nama_divisi));
            $labels[] = $div;
            $labels[] = 'divisi ' . $div;
        }
        if ($karyawan->jabatan?->nama_jabatan) {
            $labels[] = strtolower(trim($karyawan->jabatan->nama_jabatan));
        }
        $labels = array_values(array_unique(array_filter($labels)));

        if ($this->matchesTokenList($this->dikecualikan, $labels, false)) {
            return false;
        }

        return $this->matchesTokenList($this->berlaku_untuk, $labels, true);
    }

    private function matchesTokenList(?string $csv, array $karLabels, bool $allowAll): bool
    {
        if (trim((string) $csv) === '') {
            return false;
        }

        $tokens = array_filter(array_map(fn ($t) => strtolower(trim($t)), explode(',', (string) $csv)));
        foreach ($tokens as $tok) {
            if ($allowAll && in_array($tok, ['semua', 'semua karyawan', 'all'], true)) {
                return true;
            }
            $normalized = trim((string) preg_replace('/^(semua|divisi)\s+/i', '', $tok));
            foreach ($karLabels as $lbl) {
                $lblNorm = trim((string) preg_replace('/^(semua|divisi)\s+/i', '', $lbl));
                if ($lbl === $tok || $lblNorm === $normalized) {
                    return true;
                }
            }
        }

        return false;
    }
}
