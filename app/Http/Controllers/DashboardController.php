<?php

namespace App\Http\Controllers;

use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\IzinPengajuan;
use App\Models\Karyawan;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tanggal = (string) $request->query('tanggal', now()->toDateString());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->toDateString();
        }
        $tanggalCarbon = Carbon::parse($tanggal);

        // 1. Presensi Reguler / CC hari terpilih
        $presensiToday = Presensi::with(['karyawan.divisi', 'karyawan.jabatan'])
            ->whereDate('tanggal', $tanggal)
            ->orderByDesc('jam_masuk')
            ->get();

        // 2. Host Live Sesi & Jadwal hari terpilih
        $sesiLiveToday = HostLiveSession::with(['karyawan.divisi', 'karyawan.jabatan', 'shift'])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('host_shift_id')
            ->orderBy('jam_checkin')
            ->get();

        $jadwalLiveToday = HostSchedule::with(['shift', 'karyawan.jabatan', 'backupOleh'])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('host_shift_id')
            ->orderBy('platform')
            ->get();

        // Map sesi by host_schedule_id or slot key
        $sesiByScheduleId = $sesiLiveToday->whereNotNull('host_schedule_id')->keyBy('host_schedule_id');
        $sesiBySlotKey = $sesiLiveToday->keyBy(fn ($s) => $s->platform . '|' . $s->host_shift_id);

        // 3. Pengajuan Izin/Sakit/Cuti disetujui yang mencakup tanggal terpilih
        $approvedIzinToday = IzinPengajuan::with(['karyawan.divisi', 'karyawan.jabatan', 'masterCuti'])
            ->where('status', 'disetujui')
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->get();

        // Hitung Hadir (Presensi reguler hadir + Host Live unik yang check-in)
        $hadirRegulerIds = $presensiToday->whereIn('status', ['hadir', 'setengah_hari'])->pluck('karyawan_id');
        $hadirHostIds = $sesiLiveToday->pluck('karyawan_id');
        $hadirTodayCount = $hadirRegulerIds->merge($hadirHostIds)->unique()->count();
        $hadirRegulerCount = $hadirRegulerIds->unique()->count();
        $hadirHostCount = $hadirHostIds->unique()->count();

        // Bangun daftar Sakit, Izin, Cuti (gabungan Presensi + Izin disetujui, deduplikasi per karyawan)
        $sakitMap = collect();
        $izinMap = collect();
        $cutiMap = collect();

        foreach ($presensiToday as $p) {
            if (!$p->karyawan) {
                continue;
            }
            $row = [
                'karyawan' => $p->karyawan,
                'info' => $p->keterangan ?: ucfirst($p->status),
                'badge' => null,
            ];
            if ($p->status === 'sakit') {
                $sakitMap->put($p->karyawan_id, $row);
            } elseif ($p->status === 'izin') {
                $izinMap->put($p->karyawan_id, $row);
            } elseif ($p->status === 'cuti') {
                $cutiMap->put($p->karyawan_id, $row);
            }
        }

        foreach ($approvedIzinToday as $iz) {
            if (!$iz->karyawan) {
                continue;
            }
            $kat = strtolower((string) ($iz->masterCuti->kategori ?? $iz->jenis));
            $row = [
                'karyawan' => $iz->karyawan,
                'info' => $iz->alasan ?: ($iz->masterCuti->nama_cuti ?? ucfirst($kat)),
                'badge' => $iz->ada_surat_dokter ? 'Surat Dokter' : ($iz->durasi_tipe === 'setengah_hari' ? '½ Hari' : null),
            ];
            if ($kat === 'sakit') {
                $sakitMap->put($iz->karyawan_id, $row);
            } elseif ($kat === 'cuti') {
                $cutiMap->put($iz->karyawan_id, $row);
            } else {
                $izinMap->put($iz->karyawan_id, $row);
            }
        }

        $sakitList = $sakitMap->values();
        $izinList = $izinMap->values();
        $cutiList = $cutiMap->values();

        // Daftar Telat (Presensi reguler + Host Live)
        $telatList = collect();
        foreach ($presensiToday->where('menit_telat', '>', 0) as $p) {
            if (!$p->karyawan) {
                continue;
            }
            $telatList->push([
                'karyawan' => $p->karyawan,
                'jam' => $p->jam_masuk ? substr($p->jam_masuk, 0, 5) . ' WIB' : '-',
                'menit_telat' => (int) $p->menit_telat,
                'konteks' => $p->karyawan->divisi->nama_divisi ?? 'Staff',
            ]);
        }
        foreach ($sesiLiveToday->where('menit_telat', '>', 0) as $sl) {
            if (!$sl->karyawan) {
                continue;
            }
            $telatList->push([
                'karyawan' => $sl->karyawan,
                'jam' => $sl->jam_checkin?->format('H:i') . ' WIB',
                'menit_telat' => (int) $sl->menit_telat,
                'konteks' => strtoupper($sl->platform) . ' · Shift ' . ($sl->shift->shift_ke ?? '-'),
            ]);
        }
        $telatList = $telatList->sortByDesc('menit_telat')->values();

        $pendingIzinCount = IzinPengajuan::where('status', 'pending')->count();
        $totalAktifKaryawan = Karyawan::where('is_aktif', true)->count();

        return view('dashboard.index', compact(
            'tanggal',
            'tanggalCarbon',
            'totalAktifKaryawan',
            'hadirTodayCount',
            'hadirRegulerCount',
            'hadirHostCount',
            'sakitList',
            'izinList',
            'cutiList',
            'telatList',
            'jadwalLiveToday',
            'sesiByScheduleId',
            'sesiBySlotKey',
            'pendingIzinCount'
        ));
    }
}
