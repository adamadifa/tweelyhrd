<?php

namespace App\Http\Controllers;

use App\Models\AturanKeterlambatan;
use App\Models\Cabang;
use App\Models\IzinPengajuan;
use App\Models\Karyawan;
use App\Models\PengaturanPerusahaan;
use App\Models\Presensi;
use App\Support\Policy;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PresensiController extends Controller
{
    public function index(Request $request)
    {
        $tanggal = $request->query('tanggal', now()->toDateString());
        $kategori = $request->query('kategori', '');
        $q = trim((string) $request->query('q', ''));

        $tglObj = Carbon::parse($tanggal);
        $tahun = $tglObj->year;
        $bln = $tglObj->month;
        $bulan = $tglObj->format('Y-m');

        $presensi = Presensi::with(['karyawan.divisi', 'karyawan.jabatan', 'karyawan.cabang'])
            ->whereDate('tanggal', $tanggal)
            ->when($kategori, function ($qr) use ($kategori) {
                $codes = match ($kategori) {
                    'staff_kantor' => Karyawan::staffRegulerCodes(),
                    'content_creator' => Karyawan::contentCreatorCodes(),
                    default => [$kategori],
                };
                $qr->whereHas('karyawan', fn ($k) => $k->whereIn('kategori_kerja', $codes));
            })
            ->when($q, fn ($qr) => $qr->whereHas('karyawan', fn ($k) => $k->where('nama_lengkap', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%")))
            ->orderBy('karyawan_id')
            ->paginate(20)
            ->withQueryString();

        $karyawanList = Karyawan::whereIn('kategori_kerja', array_merge(Karyawan::staffRegulerCodes(), Karyawan::contentCreatorCodes()))
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        $baseQuery = Presensi::whereDate('tanggal', $tanggal);
        $stats = [
            'hadir' => (clone $baseQuery)->whereIn('status', ['hadir', 'setengah_hari'])->count(),
            'telat_total_menit' => (clone $baseQuery)->sum('menit_telat'),
            'izin_sakit' => (clone $baseQuery)->whereIn('status', ['izin', 'sakit', 'cuti'])->count(),
            'alpha' => (clone $baseQuery)->where('status', 'alpha')->count(),
        ];

        // Akumulasi telat bulanan & poin keterlambatan per karyawan dari AturanKeterlambatan aktif
        $aturanTelat = AturanKeterlambatan::where('is_aktif', true)->orderBy('menit_min')->get();
        $nilaiPerPoin = (int) (PengaturanPerusahaan::first()?->nilai_per_poin ?? 5000);
        $akumulasiTelat = Presensi::whereYear('tanggal', (int) $tahun)
            ->whereMonth('tanggal', (int) $bln)
            ->selectRaw('karyawan_id, SUM(menit_telat) as total_menit')
            ->groupBy('karyawan_id')
            ->pluck('total_menit', 'karyawan_id');

        $poinTelatMap = [];
        foreach ($presensi as $p) {
            if (!$p->karyawan || isset($poinTelatMap[$p->karyawan_id])) {
                continue;
            }
            $totMenit = (int) ($akumulasiTelat[$p->karyawan_id] ?? 0);
            $poin = $this->hitungPoinTelat($totMenit, $p->karyawan->kategori_kerja, $aturanTelat);
            $poinTelatMap[$p->karyawan_id] = [
                'total_menit' => $totMenit,
                'poin' => $poin,
                'rupiah' => $poin * $nilaiPerPoin,
            ];
        }

        $defaultCabang = Cabang::where('is_aktif', true)->first();

        // Rekap mingguan Content Creator (Senin-Minggu, target dinamis Policy)
        $ccTargetMinggu = Policy::int('cc_target_hari_minggu', 4);
        $ccList = Karyawan::whereIn('kategori_kerja', Karyawan::contentCreatorCodes())->where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $ccPresensi = Presensi::whereIn('karyawan_id', $ccList->pluck('id'))
            ->whereYear('tanggal', (int) $tahun)
            ->whereMonth('tanggal', (int) $bln)
            ->whereIn('status', ['hadir', 'setengah_hari'])
            ->get()
            ->groupBy('karyawan_id');

        $startMonth = Carbon::createFromDate((int) $tahun, (int) $bln, 1);
        $endMonth = $startMonth->copy()->endOfMonth();
        $weeks = [];
        $cursor = $startMonth->copy()->startOfWeek(Carbon::MONDAY);
        $wIdx = 1;
        while ($cursor->lte($endMonth)) {
            $wStart = $cursor->copy();
            $wEnd = $cursor->copy()->endOfWeek(Carbon::SUNDAY);
            $weeks[] = ['label' => "M{$wIdx} ({$wStart->format('d/m')}–{$wEnd->format('d/m')})", 'start' => $wStart, 'end' => $wEnd];
            $cursor->addWeek();
            $wIdx++;
        }

        $ccWeeklySummary = $ccList->map(function ($cc) use ($ccPresensi, $weeks, $ccTargetMinggu) {
            $rows = $ccPresensi->get($cc->id, collect());
            $mingguan = [];
            $totalKurang = 0;
            $totalLebih = 0;
            foreach ($weeks as $w) {
                $hadir = $rows->filter(fn ($p) => $p->tanggal->between($w['start'], $w['end']))->count();
                $selisih = $hadir - $ccTargetMinggu;
                if ($selisih < 0) {
                    $totalKurang += abs($selisih);
                } elseif ($selisih > 0) {
                    $totalLebih += $selisih;
                }
                $mingguan[] = ['hadir' => $hadir, 'selisih' => $selisih];
            }
            return [
                'karyawan' => $cc,
                'mingguan' => $mingguan,
                'total_kurang' => $totalKurang,
                'total_lebih' => $totalLebih,
            ];
        });

        return view('operasional.presensi.index', compact(
            'presensi',
            'karyawanList',
            'stats',
            'tanggal',
            'bulan',
            'kategori',
            'q',
            'poinTelatMap',
            'nilaiPerPoin',
            'defaultCabang',
            'weeks',
            'ccWeeklySummary',
            'ccTargetMinggu'
        ));
    }

    private function hitungPoinTelat(int $totalMenit, string $kategoriKerja, $aturanList): int
    {
        $filtered = $aturanList->filter(fn ($a) => $a->berlaku_untuk === 'semua' || $a->berlaku_untuk === $kategoriKerja);
        foreach ($filtered as $rule) {
            $inMin = $totalMenit >= $rule->menit_min;
            $inMax = is_null($rule->menit_max) || $totalMenit <= $rule->menit_max;
            if ($inMin && $inMax) {
                $poin = (int) $rule->poin;
                if ($rule->kelipatan_menit && $rule->poin_per_kelipatan && $totalMenit > $rule->menit_min) {
                    $extra = (int) floor(($totalMenit - $rule->menit_min) / $rule->kelipatan_menit);
                    $poin += $extra * (int) $rule->poin_per_kelipatan;
                }
                return $poin;
            }
        }
        return 0;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'tanggal' => ['required', 'date'],
            'jam_masuk' => ['nullable'],
            'jam_istirahat_keluar' => ['nullable'],
            'jam_istirahat_masuk' => ['nullable'],
            'jam_pulang' => ['nullable'],
            'status' => ['required', 'in:hadir,setengah_hari,izin,sakit,cuti,alpha'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);

        $karyawan = Karyawan::findOrFail($data['karyawan_id']);
        $menitTelat = 0;
        $menitLembur = 0;
        $isPulangCepatTanpaIzin = $request->boolean('is_pulang_cepat_tanpa_izin');

        if (in_array($data['status'], ['hadir', 'setengah_hari'], true) && !empty($data['jam_masuk'])) {
            $batas = $karyawan->isContentCreator() ? '09:00:00' : '08:00:00';
            $masuk = Carbon::parse($data['tanggal'] . ' ' . $data['jam_masuk']);
            $target = Carbon::parse($data['tanggal'] . ' ' . $batas);
            if ($masuk->greaterThan($target)) {
                $menitTelat = (int) $target->diffInMinutes($masuk);
            }
        }

        if ($data['status'] === 'hadir' && !empty($data['jam_pulang'])) {
            $pulang = Carbon::parse($data['tanggal'] . ' ' . $data['jam_pulang']);
            $batasPulang = Carbon::parse($data['tanggal'] . ' 17:00:00');
            if ($pulang->greaterThan($batasPulang)) {
                $menitLembur = (int) $batasPulang->diffInMinutes($pulang);
            } elseif ($karyawan->isStaffReguler() && $pulang->lessThan($batasPulang)) {
                $adaIzin = IzinPengajuan::where('karyawan_id', $karyawan->id)
                    ->where('status', 'disetujui')
                    ->whereDate('tanggal_mulai', '<=', $data['tanggal'])
                    ->whereDate('tanggal_selesai', '>=', $data['tanggal'])
                    ->exists();
                if (!$adaIzin) {
                    $isPulangCepatTanpaIzin = true;
                }
            }
        }

        Presensi::updateOrCreate(
            ['karyawan_id' => $data['karyawan_id'], 'tanggal' => $data['tanggal']],
            [
                'jam_masuk' => $data['jam_masuk'] ?? null,
                'jam_istirahat_keluar' => $data['jam_istirahat_keluar'] ?? null,
                'jam_istirahat_masuk' => $data['jam_istirahat_masuk'] ?? null,
                'jam_pulang' => $data['jam_pulang'] ?? null,
                'menit_telat' => $menitTelat,
                'menit_lembur' => $menitLembur,
                'is_pulang_cepat_tanpa_izin' => $isPulangCepatTanpaIzin,
                'status' => $data['status'],
                'keterangan' => $data['keterangan'] ?? null,
            ]
        );

        return back()->with('success', "Absensi {$karyawan->nama_lengkap} disimpan (telat: {$menitTelat} menit).");
    }

    public function destroy(Presensi $presensi)
    {
        $presensi->delete();
        return back()->with('success', 'Data presensi berhasil dihapus.');
    }
}
