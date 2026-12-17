<?php

namespace App\Http\Controllers;

use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\Karyawan;
use App\Models\MasterPlatform;
use App\Models\NegativePoint;
use App\Models\Presensi;
use App\Support\CcWeeklyCalculator;
use App\Support\HostScheduleAutoDetector;
use App\Support\Policy;
use App\Support\StaffAlphaResolver;
use App\Support\WorkScheduleResolver;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function presensiReguler(Request $request)
    {
        return view('laporan.presensi_reguler', $this->buildPresensiRegulerData($request));
    }

    public function cetakPresensiReguler(Request $request)
    {
        return view('laporan.presensi_reguler_cetak', $this->buildPresensiRegulerData($request));
    }

    private function buildPresensiRegulerData(Request $request): array
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }
        $kategori = $request->query('kategori', '');
        $karyawanId = $request->query('karyawan_id', '');

        $start = Carbon::parse($bulan . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $allKaryawan = Karyawan::with(['divisi', 'jabatan'])
            ->whereNotIn('kategori_kerja', Karyawan::hostLiveCodes())
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        $filteredKaryawan = $allKaryawan->when($kategori === 'cc', fn ($c) => $c->filter->isContentCreator())
            ->when($kategori === 'staff', fn ($c) => $c->filter->isStaffReguler())
            ->when($karyawanId, fn ($c) => $c->where('id', (int) $karyawanId))
            ->values();

        $targetIds = $filteredKaryawan->pluck('id')->all();

        $presensiList = Presensi::with(['karyawan.divisi', 'karyawan.jabatan', 'jamKerja'])
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->whereIn('karyawan_id', $targetIds ?: [0])
            ->orderBy('tanggal')
            ->orderBy('karyawan_id')
            ->get();

        $poinList = NegativePoint::with(['karyawan', 'masterPelanggaran'])
            ->where('periode_bulan', $bulan)
            ->whereIn('karyawan_id', $targetIds ?: [0])
            ->orderBy('tanggal')
            ->get();

        $ccIds = $filteredKaryawan->filter->isContentCreator()->pluck('id')->all();
        $ccEval = CcWeeklyCalculator::evaluateMonth($start->copy()->startOfDay(), $end->copy()->endOfDay(), $ccIds);
        $ccJamMasuk = Policy::time('cc_jam_masuk', '09:00');
        $ccJamPulang = Policy::time('cc_jam_pulang', '17:00');
        $staffJamMasuk = Policy::time('staff_jam_masuk', '08:00');
        $staffJamPulang = Policy::time('staff_jam_pulang', '17:00');
        $jadwalMatrix = WorkScheduleResolver::resolveRangeForEmployees($filteredKaryawan, $start, $end);

        $presensiByKar = $presensiList->groupBy('karyawan_id');
        $poinByKar = $poinList->groupBy('karyawan_id');

        $days = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $days[] = $d->copy();
        }
        $presensiMatrix = [];
        foreach ($presensiList as $p) {
            if ($p->tanggal) {
                $presensiMatrix[$p->karyawan_id][$p->tanggal->format('Y-m-d')] = $p;
            }
        }

        // View-only virtual alpha untuk Staff/Manajemen pada hari kerja yang sudah lewat (< hari ini)
        $virtualAlphaMap = StaffAlphaResolver::missingWorkdays($filteredKaryawan, $start, $end, $jadwalMatrix);
        foreach ($virtualAlphaMap as $karId => $missingDates) {
            if (!$presensiByKar->has($karId)) {
                $presensiByKar->put($karId, collect());
            }
            foreach ($missingDates as $tglStr => $info) {
                if (isset($presensiMatrix[$karId][$tglStr])) {
                    continue;
                }
                $virtualAlpha = new Presensi([
                    'karyawan_id' => $karId,
                    'tanggal' => $info['tanggal']->copy(),
                    'status' => 'alpha',
                    'jam_kerja_id' => $info['jam_kerja_id'],
                    'menit_telat' => 0,
                    'menit_lembur' => 0,
                ]);
                $virtualAlpha->setAttribute('is_virtual_alpha', true);
                $presensiMatrix[$karId][$tglStr] = $virtualAlpha;
                $presensiByKar->get($karId)->push($virtualAlpha);
                $presensiList->push($virtualAlpha);
            }
        }
        $poinMatrix = [];
        foreach ($poinList as $pt) {
            if ($pt->tanggal) {
                $tglKey = $pt->tanggal->format('Y-m-d');
                $poinMatrix[$pt->karyawan_id][$tglKey] = ($poinMatrix[$pt->karyawan_id][$tglKey] ?? 0) + (int) $pt->poin;
            }
        }

        $rekapKaryawan = $filteredKaryawan->map(function ($kar) use ($presensiByKar, $poinByKar, $ccEval) {
            $rows = $presensiByKar->get($kar->id, collect());
            $poinRows = $poinByKar->get($kar->id, collect());
            $ccRes = $ccEval['by_karyawan'][$kar->id] ?? null;

            return [
                'karyawan' => $kar,
                'hadir' => $rows->where('status', 'hadir')->count(),
                'setengah_hari' => $rows->where('status', 'setengah_hari')->count(),
                'izin' => $rows->where('status', 'izin')->count(),
                'sakit' => $rows->where('status', 'sakit')->count(),
                'cuti' => $rows->where('status', 'cuti')->count(),
                'alpha' => $rows->where('status', 'alpha')->count(),
                'pulang_cepat' => $rows->where('is_pulang_cepat_tanpa_izin', true)->count(),
                'total_menit_telat' => (int) $rows->sum('menit_telat'),
                'total_menit_lembur' => (int) $rows->sum('menit_lembur'),
                'total_poin' => (int) $poinRows->sum('poin'),
                'total_potongan_poin' => (int) $poinRows->sum('nilai_rupiah'),
                'cc_res' => $ccRes,
            ];
        })->values();

        $ccWeeklySummary = $filteredKaryawan->filter->isContentCreator()->map(function ($cc) use ($ccEval) {
            $res = $ccEval['by_karyawan'][$cc->id] ?? ['mingguan' => [], 'total_kurang' => 0, 'total_lebih' => 0];
            return [
                'karyawan' => $cc,
                'mingguan' => $res['mingguan'],
                'total_kurang' => $res['total_kurang'],
                'total_lebih' => $res['total_lebih'],
            ];
        })->values();

        $stats = [
            'hadir' => $presensiList->where('status', 'hadir')->count(),
            'setengah_hari' => $presensiList->where('status', 'setengah_hari')->count(),
            'alpha' => $presensiList->where('status', 'alpha')->count(),
            'izin_sakit' => $presensiList->whereIn('status', ['izin', 'sakit', 'cuti'])->count(),
            'total_menit_telat' => (int) $presensiList->sum('menit_telat'),
            'total_menit_lembur' => (int) $presensiList->sum('menit_lembur'),
            'total_poin' => (int) $poinList->sum('poin'),
            'total_potongan_poin' => (int) $poinList->sum('nilai_rupiah'),
        ];

        return compact(
            'bulan',
            'start',
            'end',
            'kategori',
            'karyawanId',
            'allKaryawan',
            'rekapKaryawan',
            'presensiList',
            'days',
            'presensiMatrix',
            'poinMatrix',
            'jadwalMatrix',
            'poinList',
            'ccWeeklySummary',
            'ccEval',
            'ccJamMasuk',
            'ccJamPulang',
            'staffJamMasuk',
            'staffJamPulang',
            'stats'
        );
    }

    public function presensiHost(Request $request)
    {
        return view('laporan.presensi_host', $this->buildPresensiHostData($request));
    }

    public function cetakPresensiHost(Request $request)
    {
        return view('laporan.presensi_host_cetak', $this->buildPresensiHostData($request));
    }

    private function buildPresensiHostData(Request $request): array
    {
        HostScheduleAutoDetector::syncExpired();
        $bulan = $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }
        $platform = $request->query('platform', '');
        $karyawanId = $request->query('karyawan_id', '');

        $start = Carbon::parse($bulan . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $platforms = MasterPlatform::where('is_aktif', true)->orderBy('urutan')->orderBy('nama')->get();
        $hosts = Karyawan::whereIn('kategori_kerja', Karyawan::hostLiveCodes())
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        $sessions = HostLiveSession::with(['karyawan', 'shift', 'report', 'schedule.karyawan'])
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->when($platform, fn ($qr) => $qr->where('platform', $platform))
            ->when($karyawanId, fn ($qr) => $qr->where('karyawan_id', $karyawanId))
            ->orderBy('tanggal')
            ->orderBy('jam_checkin')
            ->get();

        $schedules = HostSchedule::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->when($platform, fn ($qr) => $qr->where('platform', $platform))
            ->when($karyawanId, fn ($qr) => $qr->where('karyawan_id', $karyawanId))
            ->get();

        $targetHosts = $karyawanId ? $hosts->where('id', (int) $karyawanId) : $hosts;
        $sessionsByHost = $sessions->groupBy('karyawan_id');
        $schedulesByHost = $schedules->groupBy('karyawan_id');

        $poinList = NegativePoint::with(['karyawan', 'masterPelanggaran'])
            ->where('periode_bulan', $bulan)
            ->whereIn('karyawan_id', $targetHosts->pluck('id'))
            ->orderBy('tanggal')
            ->get();
        $poinByHost = $poinList->groupBy('karyawan_id');

        $rekapHost = $targetHosts->map(function ($host) use ($sessionsByHost, $schedulesByHost, $poinByHost) {
            $sesiRows = $sessionsByHost->get($host->id, collect());
            $schedRows = $schedulesByHost->get($host->id, collect());
            $poinRows = $poinByHost->get($host->id, collect());

            $hadir = $sesiRows->count();
            $penuh = $sesiRows->where('status_selesai', 'penuh')->count();
            $pulangCepatSakit = $sesiRows->where('status_selesai', 'pulang_cepat_sakit')->count();
            $pulangCepatLain = $sesiRows->where('status_selesai', 'pulang_cepat_lain')->count();
            $backupSesi = $sesiRows->filter(fn ($s) => $s->schedule && (int) $s->schedule->karyawan_id !== (int) $host->id)->count();
            $dibackup = $schedRows->where('backup_tipe', '!=', 'none')->count();
            $kosong = $schedRows->where('status', 'kosong')->count();
            $denom = $hadir + $kosong;
            $rasio = $denom > 0 ? round(($hadir / $denom) * 100, 1) : 100.0;

            return [
                'karyawan' => $host,
                'dijadwalkan' => $schedRows->count(),
                'hadir' => $hadir,
                'backup_sesi' => $backupSesi,
                'dibackup' => $dibackup,
                'penuh' => $penuh,
                'pulang_cepat_sakit' => $pulangCepatSakit,
                'pulang_cepat_lain' => $pulangCepatLain,
                'kosong' => $kosong,
                'rasio' => $rasio,
                'sesi_telat' => $sesiRows->where('menit_telat', '>', 0)->count(),
                'total_menit_telat' => (int) $sesiRows->sum('menit_telat'),
                'total_durasi' => (int) $sesiRows->sum('durasi_menit_aktual'),
                'total_upah' => (int) $sesiRows->sum('upah_terhitung'),
                'total_poin' => (int) $poinRows->sum('poin'),
                'total_potongan_poin' => (int) $poinRows->sum('nilai_rupiah'),
            ];
        })->values();

        $totalDurasiMenit = (int) $sessions->sum('durasi_menit_aktual');
        $stats = [
            'total_sesi' => $sessions->count(),
            'penuh' => $sessions->where('status_selesai', 'penuh')->count(),
            'prorata' => $sessions->whereIn('status_selesai', ['pulang_cepat_sakit', 'pulang_cepat_lain'])->count(),
            'durasi_jam' => intdiv($totalDurasiMenit, 60),
            'durasi_sisa_menit' => $totalDurasiMenit % 60,
            'sesi_telat' => $sessions->where('menit_telat', '>', 0)->count(),
            'total_menit_telat' => (int) $sessions->sum('menit_telat'),
            'total_upah' => (int) $sessions->sum('upah_terhitung'),
            'total_poin' => (int) $poinList->sum('poin'),
            'total_potongan_poin' => (int) $poinList->sum('nilai_rupiah'),
        ];

        return compact(
            'bulan',
            'start',
            'end',
            'platform',
            'karyawanId',
            'platforms',
            'hosts',
            'rekapHost',
            'sessions',
            'poinList',
            'stats'
        );
    }
}
