<?php

namespace App\Http\Controllers;

use App\Models\HostLiveReport;
use App\Models\HostShift;
use App\Models\IzinPengajuan;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\KontenGaRecord;
use App\Models\KpiPenilaian;
use App\Models\NegativePoint;
use App\Models\Pinjaman;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }
        $today = now()->toDateString();

        $aktifKaryawan = Karyawan::where('is_aktif', true)->get();
        $totalKaryawan = $aktifKaryawan->count();
        $totalStaff = $aktifKaryawan->filter->isStaffReguler()->count();
        $totalCc = $aktifKaryawan->filter->isContentCreator()->count();
        $totalHostLive = $aktifKaryawan->filter->isHostLive()->count();

        $totalJabatan = Jabatan::count();
        $totalShifts = HostShift::where('is_aktif', true)->count();
        $totalRoles = Role::count();

        // Presensi Hari Ini
        $presensiToday = Presensi::with('karyawan.jabatan')
            ->whereDate('tanggal', $today)
            ->orderByDesc('jam_masuk')
            ->get();
        $hadirToday = $presensiToday->whereIn('status', ['hadir', 'setengah_hari'])->count();
        $telatToday = $presensiToday->where('menit_telat', '>', 0)->count();
        $izinToday = $presensiToday->whereIn('status', ['izin', 'sakit', 'cuti'])->count();

        // Pending Approvals
        $pendingIzinList = IzinPengajuan::with('karyawan.jabatan')
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
        $pendingIzinCount = IzinPengajuan::where('status', 'pending')->count();
        $pendingReportCount = HostLiveReport::where('status', 'pending')->count();

        // Pinjaman Aktif
        $pinjamanAktifCount = Pinjaman::where('status', 'aktif')->count();
        $totalSisaPinjaman = (int) Pinjaman::where('status', 'aktif')->sum('sisa_pinjaman');

        // Ringkasan Bulan Terpilih
        $poinBulanIni = (int) NegativePoint::where('periode_bulan', $bulan)->sum('poin');
        $nominalPoinBulanIni = (int) NegativePoint::where('periode_bulan', $bulan)->sum('nilai_rupiah');

        $bonusKontenBulanIni = (int) KontenGaRecord::where('periode_bulan', $bulan)
            ->where('status', 'disetujui')
            ->sum('total_nominal');

        $startBulan = Carbon::parse($bulan . '-01')->startOfMonth()->toDateString();
        $endBulan = Carbon::parse($bulan . '-01')->endOfMonth()->toDateString();
        $hadirBulanIni = Presensi::whereBetween('tanggal', [$startBulan, $endBulan])
            ->whereIn('status', ['hadir', 'setengah_hari'])
            ->count();
        $alphaBulanIni = Presensi::whereBetween('tanggal', [$startBulan, $endBulan])
            ->where('status', 'alpha')
            ->count();

        $kpiQuery = KpiPenilaian::where('periode_bulan', $bulan);
        $kpiCount = (clone $kpiQuery)->count();
        $kpiAvg = $kpiCount > 0 ? round((float) (clone $kpiQuery)->avg('skor_akhir'), 1) : 0;

        return view('dashboard.index', compact(
            'bulan',
            'totalKaryawan',
            'totalStaff',
            'totalCc',
            'totalHostLive',
            'totalJabatan',
            'totalShifts',
            'totalRoles',
            'presensiToday',
            'hadirToday',
            'telatToday',
            'izinToday',
            'pendingIzinList',
            'pendingIzinCount',
            'pendingReportCount',
            'pinjamanAktifCount',
            'totalSisaPinjaman',
            'poinBulanIni',
            'nominalPoinBulanIni',
            'bonusKontenBulanIni',
            'hadirBulanIni',
            'alphaBulanIni',
            'kpiCount',
            'kpiAvg'
        ));
    }
}
