<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\HariLaranganIzin;
use App\Models\HariLibur;
use App\Models\HostLiveReport;
use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\HostShift;
use App\Models\HostShiftRate;
use App\Models\IzinPengajuan;
use App\Models\Karyawan;
use App\Models\KontenGaRecord;
use App\Models\KpiPenilaian;
use App\Models\MasterCuti;
use App\Models\MasterPlatform;
use App\Models\NegativePoint;
use App\Models\PengaturanPerusahaan;
use App\Models\Pinjaman;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Models\User;
use App\Support\Policy;
use App\Support\WorkScheduleResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class MobilePortalController extends Controller
{
    private function resolveActiveRegulerPresensi(Karyawan $karyawan, string $today): ?Presensi
    {
        $todayRec = Presensi::where('karyawan_id', $karyawan->id)->whereDate('tanggal', $today)->first();
        if ($todayRec) {
            return $todayRec;
        }

        $yesterday = Carbon::parse($today)->subDay();
        $yestRec = Presensi::with('jamKerja')
            ->where('karyawan_id', $karyawan->id)
            ->whereDate('tanggal', $yesterday->toDateString())
            ->whereNull('jam_pulang')
            ->first();

        if ($yestRec) {
            $schedYest = $this->scheduledTimes($karyawan, $yesterday);
            if (($yestRec->jamKerja?->lintas_hari ?? false) || !empty($schedYest['lintas_hari'])) {
                return $yestRec;
            }
        }

        return null;
    }

    private function scheduledTimes(Karyawan $karyawan, ?Carbon $tanggal = null): array
    {
        $res = WorkScheduleResolver::resolveFor($karyawan, $tanggal ?? now());

        return [
            'jam_kerja_id' => $res['jam_kerja_id'],
            'masuk' => $res['jam_masuk'],
            'pulang' => $res['jam_pulang'],
            'is_libur' => $res['is_libur'],
            'lintas_hari' => $res['lintas_hari'],
            'nama' => $res['nama'],
            'source' => $res['source'],
        ];
    }

    private function evalRelativeWindow(string $baseTime, string $beforeKey, string $afterKey, Carbon $now): array
    {
        $beforeRaw = Policy::get($beforeKey);
        $afterRaw = Policy::get($afterKey);
        $anchor = Carbon::parse($now->toDateString() . ' ' . $baseTime . ':00');

        $start = $beforeRaw !== null ? $anchor->copy()->subMinutes(max(0, (int) $beforeRaw)) : null;
        $end = $afterRaw !== null ? $anchor->copy()->addMinutes(max(0, (int) $afterRaw)) : null;

        $allowed = true;
        if ($start && $now->lessThan($start)) {
            $allowed = false;
        }
        if ($end && $now->greaterThan($end)) {
            $allowed = false;
        }

        $label = match (true) {
            $start && $end => "{$start->format('H:i')} – {$end->format('H:i')}",
            (bool) $start => "mulai {$start->format('H:i')}",
            (bool) $end => "s/d {$end->format('H:i')}",
            default => 'Bebas',
        };

        return [
            'mulai' => $start?->format('H:i'),
            'berakhir' => $end?->format('H:i'),
            'allowed' => $allowed,
            'label' => $label,
        ];
    }

    private function currentKaryawan(): ?Karyawan
    {
        return Karyawan::with(['divisi', 'jabatan', 'cabang'])
            ->where('user_id', Auth::id())
            ->first()
            ?? Karyawan::with(['divisi', 'jabatan', 'cabang'])->where('is_aktif', true)->first();
    }

    public function dashboard()
    {
        $karyawan = $this->currentKaryawan();
        $bulan = now()->format('Y-m');
        $today = now()->toDateString();

        $presensiHariIni = $karyawan ? $this->resolveActiveRegulerPresensi($karyawan, $today) : null;

        $jadwalHariIni = $karyawan
            ? HostSchedule::with('shift')->where('karyawan_id', $karyawan->id)->whereDate('tanggal', $today)->get()
            : collect();
        $semuaJadwalHariIni = HostSchedule::with(['shift', 'karyawan'])->whereDate('tanggal', $today)->get();
        $semuaSesiHariIni = HostLiveSession::with('karyawan')->whereDate('tanggal', $today)->get();

        $sesiTerbaruHariIni = $karyawan
            ? HostLiveSession::with('shift')->where('karyawan_id', $karyawan->id)->whereDate('tanggal', $today)->orderByDesc('id')->first()
            : null;

        $poinBulanIni = $karyawan
            ? (int) NegativePoint::where('karyawan_id', $karyawan->id)->where('periode_bulan', $bulan)->sum('poin')
            : 0;

        $kpiBulanIni = $karyawan
            ? KpiPenilaian::where('karyawan_id', $karyawan->id)->where('periode_bulan', $bulan)->first()
            : null;

        $sisaPinjaman = $karyawan
            ? (int) Pinjaman::where('karyawan_id', $karyawan->id)->where('status', 'aktif')->sum('sisa_pinjaman')
            : 0;

        $hadirBulanIni = $karyawan
            ? Presensi::where('karyawan_id', $karyawan->id)
                ->whereYear('tanggal', now()->year)
                ->whereMonth('tanggal', now()->month)
                ->whereIn('status', ['hadir', 'setengah_hari'])
                ->count()
            : 0;

        $sesiBulanIni = $karyawan
            ? HostLiveSession::where('karyawan_id', $karyawan->id)
                ->whereYear('tanggal', now()->year)
                ->whereMonth('tanggal', now()->month)
                ->count()
            : 0;

        $izinBulanIni = $karyawan
            ? ($karyawan->isHostLive()
                ? IzinPengajuan::where('karyawan_id', $karyawan->id)
                    ->where('status', 'disetujui')
                    ->whereYear('tanggal_mulai', now()->year)
                    ->whereMonth('tanggal_mulai', now()->month)
                    ->count()
                : Presensi::where('karyawan_id', $karyawan->id)
                    ->whereYear('tanggal', now()->year)
                    ->whereMonth('tanggal', now()->month)
                    ->whereIn('status', ['izin', 'sakit', 'cuti'])
                    ->count())
            : 0;

        $telatBulanIni = $karyawan
            ? ($karyawan->isHostLive()
                ? HostLiveSession::where('karyawan_id', $karyawan->id)
                    ->whereYear('tanggal', now()->year)
                    ->whereMonth('tanggal', now()->month)
                    ->where('menit_telat', '>', 0)
                    ->count()
                : Presensi::where('karyawan_id', $karyawan->id)
                    ->whereYear('tanggal', now()->year)
                    ->whereMonth('tanggal', now()->month)
                    ->where('menit_telat', '>', 0)
                    ->count())
            : 0;

        $alpaBulanIni = $karyawan
            ? Presensi::where('karyawan_id', $karyawan->id)
                ->whereYear('tanggal', now()->year)
                ->whereMonth('tanggal', now()->month)
                ->where('status', 'alpa')
                ->count()
            : 0;

        $since30 = now()->subDays(30)->toDateString();
        $histori30Hari = collect();
        if ($karyawan) {
            $histori30Hari = $karyawan->isHostLive()
                ? HostLiveSession::with(['shift', 'report'])->where('karyawan_id', $karyawan->id)->whereDate('tanggal', '>=', $since30)->orderByDesc('tanggal')->orderByDesc('id')->get()
                : Presensi::where('karyawan_id', $karyawan->id)->whereDate('tanggal', '>=', $since30)->orderByDesc('tanggal')->get();
        }

        return view('mobile.dashboard', compact(
            'karyawan',
            'bulan',
            'presensiHariIni',
            'jadwalHariIni',
            'sesiTerbaruHariIni',
            'poinBulanIni',
            'kpiBulanIni',
            'sisaPinjaman',
            'hadirBulanIni',
            'sesiBulanIni',
            'izinBulanIni',
            'telatBulanIni',
            'alpaBulanIni',
            'histori30Hari'
        ));
    }

    public function presensi()
    {
        $karyawan = $this->currentKaryawan();
        $today = now()->toDateString();

        $presensiHariIni = $karyawan ? $this->resolveActiveRegulerPresensi($karyawan, $today) : null;

        $platforms = MasterPlatform::where('is_aktif', true)->orderBy('urutan')->orderBy('nama')->get();
        $shifts = HostShift::where('is_aktif', true)->orderBy('shift_ke')->get();
        $jadwalHariIni = $karyawan
            ? HostSchedule::with('shift')->where('karyawan_id', $karyawan->id)->whereDate('tanggal', $today)->get()
            : collect();
        $semuaJadwalHariIni = HostSchedule::with(['shift', 'karyawan'])->whereDate('tanggal', $today)->get();
        $semuaSesiHariIni = HostLiveSession::with('karyawan')->whereDate('tanggal', $today)->get();

        $yesterday = now()->subDay()->toDateString();
        $sesiTerbaruHariIni = $karyawan
            ? HostLiveSession::with('shift')
                ->where('karyawan_id', $karyawan->id)
                ->where(function ($q) use ($today, $yesterday) {
                    $q->whereDate('tanggal', $today)
                        ->orWhere(fn ($sub) => $sub->whereDate('tanggal', $yesterday)->whereNull('jam_checkout'));
                })
                ->orderByDesc('id')
                ->first()
            : null;
        $sesiHariIni = $karyawan
            ? HostLiveSession::with(['shift', 'report'])
                ->where('karyawan_id', $karyawan->id)
                ->where(function ($q) use ($today, $yesterday) {
                    $q->whereDate('tanggal', $today)
                        ->orWhere(fn ($sub) => $sub->whereDate('tanggal', $yesterday)->whereNull('jam_checkout'));
                })
                ->get()
            : collect();
        $hariLiburHariIni = HariLibur::where('is_aktif', true)
            ->whereDate('tanggal', $today)
            ->get()
            ->first(fn ($h) => $karyawan ? $h->appliesToKaryawan($karyawan) : false);
        $cabangList = $karyawan ? $karyawan->allowedCabangs() : collect();
        if ($cabangList->isEmpty()) {
            $cabangList = Cabang::where('is_aktif', true)->limit(1)->get();
        }
        $cabang = $cabangList->first();
        $absen4xAktif = ($karyawan?->isStaffReguler() ?? false) && Policy::enabled('absen_4x_aktif', true);
        $ccJamMasuk = Policy::time('cc_jam_masuk', '09:00');
        $ccJamPulang = Policy::time('cc_jam_pulang', '17:00');
        $staffJamMasuk = Policy::time('staff_jam_masuk', '08:00');
        $staffJamPulang = Policy::time('staff_jam_pulang', '17:00');
        $ccTargetMinggu = Policy::int('cc_target_hari_minggu', 4);

        $now = now();
        $sched = $karyawan ? $this->scheduledTimes($karyawan, $now) : ['masuk' => $staffJamMasuk, 'pulang' => $staffJamPulang, 'is_libur' => false, 'lintas_hari' => false, 'nama' => 'Default', 'source' => 'default'];
        $windowMasuk = $this->evalRelativeWindow($sched['masuk'], 'absen_masuk_sebelum_menit', 'absen_masuk_setelah_menit', $now);
        $windowPulang = $this->evalRelativeWindow($sched['pulang'], 'absen_pulang_sebelum_menit', 'absen_pulang_setelah_menit', $now);

        return view('mobile.presensi', compact(
            'karyawan',
            'presensiHariIni',
            'platforms',
            'shifts',
            'jadwalHariIni',
            'semuaJadwalHariIni',
            'semuaSesiHariIni',
            'sesiHariIni',
            'hariLiburHariIni',
            'cabang',
            'cabangList',
            'absen4xAktif',
            'ccJamMasuk',
            'ccJamPulang',
            'staffJamMasuk',
            'staffJamPulang',
            'ccTargetMinggu',
            'sched',
            'windowMasuk',
            'windowPulang'
        ));
    }

    public function histori(Request $request)
    {
        $karyawan = $this->currentKaryawan();
        $bulan = (string) $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }
        [$yr, $mo] = array_map('intval', explode('-', $bulan));

        $historiPresensi = $karyawan
            ? Presensi::where('karyawan_id', $karyawan->id)
                ->whereYear('tanggal', $yr)
                ->whereMonth('tanggal', $mo)
                ->orderByDesc('tanggal')
                ->get()
            : collect();

        $sesiList = $karyawan
            ? HostLiveSession::with(['shift', 'report'])
                ->where('karyawan_id', $karyawan->id)
                ->whereYear('tanggal', $yr)
                ->whereMonth('tanggal', $mo)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('mobile.histori', compact('karyawan', 'historiPresensi', 'sesiList', 'bulan'));
    }

    public function storePresensi(Request $request)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan) {
            return back()->with('error', 'Akun belum terhubung ke data karyawan.');
        }

        $today = now()->toDateString();
        $now = now();
        $nowTime = $now->format('H:i:s');
        $existing = $this->resolveActiveRegulerPresensi($karyawan, $today);

        $schedDate = $existing?->tanggal ?? $now;
        $sched = $this->scheduledTimes($karyawan, $schedDate);

        if (!$existing) {
            $winIn = $this->evalRelativeWindow($sched['masuk'], 'absen_masuk_sebelum_menit', 'absen_masuk_setelah_menit', $now);
            if (!$winIn['allowed']) {
                return back()->with('error', "Absen masuk hanya dibuka pukul {$winIn['label']} WIB.");
            }
        }

        if ($err = $this->validateRadiusGps($request, $karyawan, 'reguler_validasi_radius_aktif', false)) {
            return back()->with('error', $err);
        }

        $fotoPath = $this->saveBase64Selfie($request->input('foto_selfie'), $karyawan->nik . '-' . $today . '-' . ($existing ? 'out' : 'in'));
        $cabang = $this->resolveTargetCabang($request, $karyawan);
        $jarakMeter = $this->hitungJarakMeter($request->input('lokasi'), $cabang?->lokasi_cabang);

        if (!$existing) {
            $jamBaku = $sched['masuk'] . ':00';
            $masuk = Carbon::parse($today . ' ' . $nowTime);
            $baku = Carbon::parse($today . ' ' . $jamBaku);
            $menitTelat = $masuk->greaterThan($baku) ? (int) $baku->diffInMinutes($masuk) : 0;

            Presensi::create([
                'karyawan_id' => $karyawan->id,
                'jam_kerja_id' => $sched['jam_kerja_id'] ?? null,
                'tanggal' => $today,
                'jam_masuk' => $nowTime,
                'foto_masuk' => $fotoPath,
                'lokasi_masuk' => $request->input('lokasi'),
                'jarak_meter' => $jarakMeter,
                'menit_telat' => $menitTelat,
                'status' => 'hadir',
                'keterangan' => 'Absen masuk mobile',
            ]);

            return back()->with('success', "Check-in berhasil pukul {$nowTime}" . ($menitTelat > 0 ? " (Telat {$menitTelat} mnt)" : ''));
        }

        $absen4xAktif = $karyawan->isStaffReguler() && Policy::enabled('absen_4x_aktif', true);

        if ($absen4xAktif && !$existing->jam_istirahat_keluar) {
            $existing->update(['jam_istirahat_keluar' => $nowTime]);
            return back()->with('success', "Absen keluar istirahat berhasil pukul {$nowTime}.");
        }

        if ($absen4xAktif && !$existing->jam_istirahat_masuk) {
            $existing->update(['jam_istirahat_masuk' => $nowTime]);
            return back()->with('success', "Absen kembali istirahat berhasil pukul {$nowTime}.");
        }

        if (!$existing->jam_pulang) {
            $winOut = $this->evalRelativeWindow($sched['pulang'], 'absen_pulang_sebelum_menit', 'absen_pulang_setelah_menit', $now);
            if (!$winOut['allowed']) {
                return back()->with('error', "Absen pulang hanya dibuka pukul {$winOut['label']} WIB.");
            }

            $baseDateStr = $existing->tanggal?->format('Y-m-d') ?? $today;
            $batasPulangStr = $sched['pulang'] . ':00';
            $pulang = $now->copy();
            $masukRef = Carbon::parse($baseDateStr . ' ' . $sched['masuk'] . ':00');
            $batasPulang = Carbon::parse($baseDateStr . ' ' . $batasPulangStr);
            if (!empty($sched['lintas_hari']) && $batasPulang->lessThanOrEqualTo($masukRef)) {
                $batasPulang->addDay();
            }
            $menitLembur = $pulang->greaterThan($batasPulang) ? (int) $batasPulang->diffInMinutes($pulang) : 0;
            $isPulangCepatTanpaIzin = false;

            if ($karyawan->isStaffReguler() && $pulang->lessThan($batasPulang)) {
                $adaIzin = IzinPengajuan::where('karyawan_id', $karyawan->id)
                    ->where('status', 'disetujui')
                    ->whereDate('tanggal_mulai', '<=', $today)
                    ->whereDate('tanggal_selesai', '>=', $today)
                    ->where(function ($q) {
                        $q->where('jenis', 'IZIN-PULANG-CEPAT')
                          ->orWhereHas('masterCuti', fn ($mc) => $mc->where('kategori', 'pulang_cepat'));
                    })
                    ->exists();
                $isPulangCepatTanpaIzin = !$adaIzin;
            }

            $existing->update([
                'jam_pulang' => $nowTime,
                'menit_lembur' => $menitLembur,
                'is_pulang_cepat_tanpa_izin' => $isPulangCepatTanpaIzin,
                'foto_pulang' => $fotoPath ?? $existing->foto_pulang,
                'lokasi_pulang' => $request->input('lokasi') ?? $existing->lokasi_pulang,
                'jarak_meter' => $existing->jarak_meter ?? $jarakMeter,
            ]);
            return back()->with('success', "Check-out berhasil pukul {$nowTime}." . ($isPulangCepatTanpaIzin ? ' (Pulang cepat tanpa izin)' : ''));
        }

        return back()->with('info', 'Absensi masuk & pulang hari ini sudah lengkap.');
    }

    private function hitungJarakMeter(?string $coordA, ?string $coordB): ?int
    {
        if (!$coordA || !$coordB || !str_contains($coordA, ',') || !str_contains($coordB, ',')) {
            return null;
        }
        [$lat1, $lon1] = array_map('floatval', explode(',', $coordA));
        [$lat2, $lon2] = array_map('floatval', explode(',', $coordB));
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return (int) round(2 * $r * asin(sqrt($a)));
    }

    private function saveBase64Selfie(?string $base64, string $prefix, string $dir = 'absensi'): ?string
    {
        if (!$base64 || !str_contains($base64, 'base64,')) {
            return null;
        }
        [, $data] = explode('base64,', $base64, 2);
        $binary = base64_decode($data);
        if (!$binary) {
            return null;
        }
        $path = trim($dir, '/') . '/' . $prefix . '-' . time() . '.jpg';
        Storage::disk('public')->put($path, $binary);
        return $path;
    }

    public function storeLiveSesi(Request $request)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan) {
            return back()->with('error', 'Akun belum terhubung ke data karyawan.');
        }

        $data = $request->validate([
            'host_shift_id' => ['required', 'exists:host_shifts,id'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
            'jam_checkin' => ['required'],
            'jam_checkout' => ['required'],
            'status_selesai' => ['nullable', 'in:penuh,pulang_cepat_selesai,pulang_cepat_sakit,pulang_cepat_lain'],
            'qty_terjual' => ['nullable', 'integer', 'min:0'],
            'tap_layar' => ['nullable', 'integer', 'min:0'],
            'screenshot' => ['nullable', 'image', 'max:2048'],
        ]);

        $today = now()->toDateString();
        $shift = HostShift::findOrFail($data['host_shift_id']);
        $tarif = $this->resolveTarifShift($karyawan->id, $shift);

        $checkin = Carbon::parse($today . ' ' . $data['jam_checkin']);
        $checkout = Carbon::parse($today . ' ' . $data['jam_checkout']);
        if ($shift->lintas_hari && $checkout->lessThanOrEqualTo($checkin)) {
            $checkout->addDay();
        }

        $targetStart = Carbon::parse($today . ' ' . $shift->jam_mulai);
        $menitTelat = $checkin->greaterThan($targetStart) ? (int) $targetStart->diffInMinutes($checkin) : 0;
        $durasi = max(1, (int) $checkin->diffInMinutes($checkout));

        $statusSelesai = $data['status_selesai'] ?? 'penuh';
        if (!in_array($statusSelesai, ['penuh', 'pulang_cepat_sakit', 'pulang_cepat_lain'], true)) {
            $statusSelesai = 'penuh';
        }

        $upah = $this->hitungUpahSesi($tarif, $shift, $durasi, $statusSelesai);

        $fotoPath = $this->saveBase64Selfie($request->input('foto_selfie'), 'live-' . $karyawan->nik . '-' . $today);
        $screenshotPath = $request->hasFile('screenshot')
            ? $request->file('screenshot')->store('host_reports', 'public')
            : null;

        $session = HostLiveSession::create([
            'karyawan_id' => $karyawan->id,
            'host_shift_id' => $shift->id,
            'tanggal' => $today,
            'platform' => $data['platform'],
            'jam_checkin' => $checkin,
            'jam_checkout' => $checkout,
            'foto_checkin' => $fotoPath,
            'menit_telat' => $menitTelat,
            'durasi_menit_aktual' => $durasi,
            'status_selesai' => $statusSelesai,
            'tarif_shift_berlaku' => $tarif,
            'upah_terhitung' => $upah,
        ]);

        $this->simpanLaporanSesi($session, $request, $data, $screenshotPath);

        return back()->with('success', 'Sesi & laporan live berhasil disimpan.');
    }

    public function checkinLiveSesi(Request $request)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan) {
            return back()->with('error', 'Akun belum terhubung ke data karyawan.');
        }

        $data = $request->validate([
            'host_shift_id' => ['required', 'exists:host_shifts,id'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
            'host_schedule_id' => ['nullable', 'exists:host_schedules,id'],
        ]);

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $activeOther = HostLiveSession::with('shift')
            ->where('karyawan_id', $karyawan->id)
            ->whereDate('tanggal', '>=', $yesterday)
            ->whereNull('jam_checkout')
            ->first();

        if ($activeOther) {
            return back()->with(
                'error',
                "Anda masih memiliki sesi aktif (Shift " . ($activeOther->shift->shift_ke ?? '-') . " · " . strtoupper($activeOther->platform) . "). Selesaikan absen pulang terlebih dahulu."
            );
        }

        $exists = HostLiveSession::where('karyawan_id', $karyawan->id)
            ->whereDate('tanggal', $today)
            ->where('platform', $data['platform'])
            ->where('host_shift_id', $data['host_shift_id'])
            ->first();

        if ($exists) {
            return back()->with('error', 'Anda sudah melakukan check-in untuk shift dan platform ini hari ini.');
        }

        $takenByOther = HostLiveSession::whereDate('tanggal', $today)
            ->where('platform', $data['platform'])
            ->where('host_shift_id', $data['host_shift_id'])
            ->where('karyawan_id', '!=', $karyawan->id)
            ->exists();

        if ($takenByOther) {
            return back()->with('error', 'Shift dan platform ini sudah diisi oleh host lain hari ini.');
        }

        $shift = HostShift::findOrFail($data['host_shift_id']);
        $now = now();
        $window = $shift->checkinWindowState($now);
        if (!$window['allowed']) {
            return back()->with('error', $window['message']);
        }

        if ($err = $this->validateHostGpsAndSelfie($request, $karyawan)) {
            return back()->with('error', $err);
        }

        $targetStart = Carbon::parse($today . ' ' . $shift->jam_mulai);
        $tarif = $this->resolveTarifShift($karyawan->id, $shift);
        $menitTelat = $now->greaterThan($targetStart) ? (int) $targetStart->diffInMinutes($now) : 0;

        $fotoPath = $this->saveBase64Selfie($request->input('foto_selfie'), 'live-in-' . $karyawan->nik . '-' . $today . '-s' . $shift->shift_ke);

        $schedule = !empty($data['host_schedule_id'])
            ? HostSchedule::with('karyawan')->find($data['host_schedule_id'])
            : HostSchedule::with('karyawan')
                ->whereDate('tanggal', $today)
                ->where('platform', $data['platform'])
                ->where('host_shift_id', $shift->id)
                ->first();

        $isAutoBackup = false;
        $backupOwnerName = null;
        if ($schedule && (int) $schedule->karyawan_id !== (int) $karyawan->id) {
            $isAutoBackup = true;
            $backupOwnerName = $schedule->karyawan->nama_lengkap ?? null;
            $schedule->update([
                'backup_tipe' => $karyawan->isHostLive() ? 'host_lain' : 'staff_kantor',
                'backup_oleh_karyawan_id' => $karyawan->id,
                'status' => $schedule->status === 'kosong' ? 'terjadwal' : $schedule->status,
            ]);
        }

        HostLiveSession::create([
            'host_schedule_id' => $schedule?->id ?? ($data['host_schedule_id'] ?? null),
            'karyawan_id' => $karyawan->id,
            'host_shift_id' => $shift->id,
            'tanggal' => $today,
            'platform' => $data['platform'],
            'jam_checkin' => $now,
            'jam_checkout' => null,
            'foto_checkin' => $fotoPath,
            'menit_telat' => $menitTelat,
            'durasi_menit_aktual' => 0,
            'status_selesai' => 'penuh',
            'tarif_shift_berlaku' => $tarif,
            'upah_terhitung' => 0,
        ]);

        $backupNote = $isAutoBackup
            ? ' · Otomatis tercatat sebagai Backup' . ($backupOwnerName ? " ({$backupOwnerName})" : '')
            : '';

        return redirect()->route('mobile.dashboard')->with(
            'success',
            "Gas live! Absen Masuk Shift {$shift->shift_ke} (" . strtoupper($data['platform']) . ') tercatat pukul ' . $now->format('H:i') . " WIB{$backupNote}."
        );
    }

    public function checkoutLiveSesi(Request $request, HostLiveSession $session)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan || $session->karyawan_id !== $karyawan->id) {
            return back()->with('error', 'Akses sesi live tidak valid.');
        }

        if ($session->jam_checkout !== null) {
            return back()->with('error', 'Sesi live ini sudah di-checkout sebelumnya.');
        }

        $data = $request->validate([
            'alasan_sakit' => ['nullable', 'boolean'],
            'durasi_menit_aktual' => ['nullable', 'integer', 'min:1', 'max:720'],
            'qty_terjual' => ['nullable', 'integer', 'min:0'],
            'tap_layar' => ['nullable', 'integer', 'min:0'],
            'screenshot' => ['nullable', 'image', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        if ($err = $this->validateHostGpsAndSelfie($request, $karyawan)) {
            return back()->with('error', $err);
        }

        if (
            Policy::enabled('host_wajib_screenshot_aktif', false)
            && ((int) ($data['qty_terjual'] ?? 0) > 0 || (int) ($data['tap_layar'] ?? 0) > 0)
            && !$request->hasFile('screenshot')
        ) {
            return back()->with('error', 'Screenshot bukti live wajib diunggah saat mengisi Qty Terjual / Tap Layar.');
        }

        $now = now();
        $checkin = $session->jam_checkin ?? $now;
        $durasi = isset($data['durasi_menit_aktual'])
            ? (int) $data['durasi_menit_aktual']
            : max(1, (int) $checkin->diffInMinutes($now));

        $shift = $session->shift;
        $targetMenit = max(1, (int) $shift->durasi_jam * 60);
        if ($durasi >= $targetMenit) {
            $statusSelesai = 'penuh';
        } else {
            $statusSelesai = $request->boolean('alasan_sakit') ? 'pulang_cepat_sakit' : 'pulang_cepat_lain';
        }

        $upah = $this->hitungUpahSesi((int) $session->tarif_shift_berlaku, $shift, $durasi, $statusSelesai);

        $screenshotPath = $request->hasFile('screenshot')
            ? $request->file('screenshot')->store('host_reports', 'public')
            : null;
        $fotoCheckout = $this->saveBase64Selfie(
            $request->input('foto_selfie'),
            'live-out-' . $karyawan->nik . '-' . $now->toDateString() . '-s' . ($shift->shift_ke ?? $session->host_shift_id)
        );

        $session->update([
            'jam_checkout' => $now,
            'foto_checkout' => $fotoCheckout,
            'durasi_menit_aktual' => $durasi,
            'status_selesai' => $statusSelesai,
            'upah_terhitung' => $upah,
            'catatan' => $data['catatan'] ?? null,
        ]);

        if ($session->host_schedule_id) {
            HostSchedule::where('id', $session->host_schedule_id)->update(['status' => 'selesai']);
        }

        $this->simpanLaporanSesi($session, $request, $data, $screenshotPath);

        $hasSalesData = ((int) ($data['qty_terjual'] ?? 0) > 0) || ((int) ($data['tap_layar'] ?? 0) > 0) || $screenshotPath;
        $msg = $hasSalesData
            ? "Mantap! Absen Pulang & laporan Shift {$shift->shift_ke} tersimpan. Estimasi upah: Rp " . number_format($upah, 0, ',', '.')
            : "Absen Pulang Shift {$shift->shift_ke} berhasil! Estimasi upah: Rp " . number_format($upah, 0, ',', '.') . '. Silakan laporkan penjualan di Riwayat Presensi.';

        return redirect()->route('mobile.dashboard')->with('success', $msg);
    }

    public function storeHostLaporan(Request $request, HostLiveSession $session)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan || (int) $session->karyawan_id !== (int) $karyawan->id) {
            return back()->with('error', 'Akses sesi live tidak valid.');
        }

        $existing = $session->report;
        if ($existing && $existing->status === 'disetujui') {
            return back()->with('error', 'Laporan penjualan yang sudah disetujui tidak dapat diubah.');
        }

        $data = $request->validate([
            'qty_terjual' => ['required', 'integer', 'min:0'],
            'tap_layar' => ['required', 'integer', 'min:0'],
            'is_cohost' => ['nullable', 'boolean'],
            'screenshot' => ['nullable', 'image', 'max:2048'],
            'screenshot_base64' => ['nullable', 'string'],
        ], [
            'qty_terjual.required' => 'Qty terjual wajib diisi.',
            'tap_layar.required' => 'Tap layar wajib diisi.',
            'screenshot.image' => 'File screenshot harus berupa gambar.',
            'screenshot.max' => 'Ukuran screenshot maksimal 2 MB.',
        ]);

        $hasBase64Ss = str_starts_with(trim((string) ($data['screenshot_base64'] ?? '')), 'data:image');
        if (Policy::enabled('host_wajib_screenshot_aktif', false) && !$request->hasFile('screenshot') && !$hasBase64Ss && !$existing?->screenshot) {
            return back()->with('error', 'Screenshot bukti live wajib diunggah atau difoto.');
        }

        $screenshotPath = $existing?->screenshot;
        if ($request->hasFile('screenshot')) {
            if ($screenshotPath) {
                Storage::disk('public')->delete($screenshotPath);
            }
            $screenshotPath = $request->file('screenshot')->store('host_reports', 'public');
        } elseif ($hasBase64Ss) {
            $savedPath = $this->saveBase64Selfie($data['screenshot_base64'], 'host-ss-' . $session->id . '-' . time(), 'host_reports');
            if ($savedPath) {
                if ($screenshotPath) {
                    Storage::disk('public')->delete($screenshotPath);
                }
                $screenshotPath = $savedPath;
            }
        }

        $bagiDua = Policy::enabled('host_cohost_bagi_dua', false);
        $isCohost = $request->boolean('is_cohost');
        $qty = (int) $data['qty_terjual'];
        $qtyEfektif = ($isCohost && $bagiDua) ? round($qty / 2, 2) : (float) $qty;

        HostLiveReport::updateOrCreate(
            ['host_live_session_id' => $session->id],
            [
                'karyawan_id' => $session->karyawan_id,
                'tanggal' => $session->tanggal->toDateString(),
                'platform' => $session->platform,
                'qty_terjual' => $qty,
                'is_cohost' => $isCohost,
                'qty_efektif' => $qtyEfektif,
                'tap_layar' => (int) $data['tap_layar'],
                'screenshot' => $screenshotPath,
                'status' => 'pending',
            ]
        );

        return back()->with('success', 'Laporan penjualan live berhasil disimpan.');
    }

    private function validateHostGpsAndSelfie(Request $request, Karyawan $karyawan): ?string
    {
        if (Policy::enabled('host_wajib_selfie_aktif', false) && trim((string) $request->input('foto_selfie', '')) === '') {
            return 'Foto selfie wajib diambil sebelum melakukan presensi.';
        }

        return $this->validateRadiusGps($request, $karyawan, 'host_validasi_radius_aktif', true);
    }

    private function resolveTargetCabang(Request $request, Karyawan $karyawan): ?Cabang
    {
        $allowed = $karyawan->allowedCabangs();
        $selectedId = (int) $request->input('cabang_id', 0);
        if ($selectedId > 0 && $allowed->isNotEmpty()) {
            $found = $allowed->firstWhere('id', $selectedId);
            if ($found) {
                return $found;
            }
        }

        return $allowed->first() ?? Cabang::where('is_aktif', true)->first();
    }

    private function validateRadiusGps(Request $request, Karyawan $karyawan, string $policyKey, bool $default = true): ?string
    {
        $selectedId = (int) $request->input('cabang_id', 0);
        $allowed = $karyawan->allowedCabangs();
        if ($selectedId > 0 && $allowed->isNotEmpty() && !$allowed->contains('id', $selectedId)) {
            return 'Lokasi cabang tidak terdaftar untuk akun Anda.';
        }

        if (!Policy::enabled($policyKey, $default)) {
            return null;
        }

        $cabang = $this->resolveTargetCabang($request, $karyawan);
        if ($cabang && $cabang->lokasi_cabang) {
            $lokasi = trim((string) $request->input('lokasi', ''));
            if ($lokasi === '') {
                return 'Lokasi GPS tidak terdeteksi. Aktifkan GPS perangkat Anda.';
            }
            $jarak = $this->hitungJarakMeter($lokasi, $cabang->lokasi_cabang);
            if ($jarak !== null && $jarak > (int) $cabang->radius_cabang) {
                return "Posisi Anda berada di luar radius cabang {$cabang->nama_cabang} ({$jarak}m / maks {$cabang->radius_cabang}m).";
            }
        }

        return null;
    }

    private function resolveTarifShift(int $karyawanId, HostShift $shift): int
    {
        $specialRate = HostShiftRate::where('karyawan_id', $karyawanId)
            ->where('host_shift_id', $shift->id)
            ->where('is_aktif', true)
            ->first();

        return $specialRate ? (int) $specialRate->upah_khusus : (int) $shift->upah_default;
    }

    private function hitungUpahSesi(int $tarif, HostShift $shift, int $durasiMenit, string $statusSelesai): int
    {
        $targetMenit = max(1, $shift->durasi_jam * 60);
        $prorataNonSakit = Policy::enabled('host_prorata_non_sakit_aktif', true);

        if ($statusSelesai === 'penuh' || ($statusSelesai === 'pulang_cepat_lain' && !$prorataNonSakit)) {
            return $tarif;
        }

        return (int) round($tarif * min(1, $durasiMenit / $targetMenit));
    }

    private function simpanLaporanSesi(HostLiveSession $session, Request $request, array $data, ?string $screenshotPath): void
    {
        if (($data['qty_terjual'] ?? 0) <= 0 && ($data['tap_layar'] ?? 0) <= 0 && !$screenshotPath) {
            return;
        }

        $bagiDua = Policy::enabled('host_cohost_bagi_dua', false);
        $isCohost = $request->boolean('is_cohost');
        $qty = (int) ($data['qty_terjual'] ?? 0);
        $qtyEfektif = ($isCohost && $bagiDua) ? round($qty / 2, 2) : (float) $qty;

        HostLiveReport::create([
            'host_live_session_id' => $session->id,
            'karyawan_id' => $session->karyawan_id,
            'tanggal' => $session->tanggal->toDateString(),
            'platform' => $session->platform,
            'qty_terjual' => $qty,
            'is_cohost' => $isCohost,
            'qty_efektif' => $qtyEfektif,
            'tap_layar' => (int) ($data['tap_layar'] ?? 0),
            'screenshot' => $screenshotPath,
            'status' => 'pending',
        ]);
    }

    public function izin()
    {
        $karyawan = $this->currentKaryawan();
        $masterCutiList = MasterCuti::where('is_aktif', true)->orderBy('kategori')->orderBy('nama_cuti')->get();
        $izinList = $karyawan
            ? IzinPengajuan::with('masterCuti')->where('karyawan_id', $karyawan->id)->orderByDesc('created_at')->limit(20)->get()
            : collect();

        return view('mobile.izin', compact('karyawan', 'masterCutiList', 'izinList'));
    }

    public function storeIzin(Request $request)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan) {
            return back()->with('error', 'Akun belum terhubung ke data karyawan.');
        }

        $data = $request->validate([
            'master_cuti_id' => ['required', 'exists:master_cuti,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'durasi_tipe' => ['required', 'in:penuh,setengah_hari'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
            'lampiran' => ['nullable', 'required_if:ada_surat_dokter,1', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'master_cuti_id.required' => 'Jenis pengajuan wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'durasi_tipe.required' => 'Durasi pengajuan wajib dipilih.',
            'alasan.required' => 'Alasan / keterangan wajib diisi.',
            'alasan.min' => 'Alasan / keterangan minimal 5 karakter.',
            'alasan.max' => 'Alasan / keterangan maksimal 500 karakter.',
            'lampiran.required_if' => 'File surat dokter wajib diunggah jika melampirkan surat dokter.',
            'lampiran.mimes' => 'Format lampiran harus JPG, PNG, WEBP, atau PDF.',
            'lampiran.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $data['alasan'] = trim($data['alasan']);

        $masterCuti = MasterCuti::findOrFail($data['master_cuti_id']);
        $warnings = [];
        $isHariLarangan = false;
        $isBentrokSedivisi = false;
        $isTelatPengajuan = false;

        $batasHari = Policy::int('izin_batas_pengajuan_hari', 1);
        if ($batasHari > 0) {
            $selisihHari = Carbon::today()->diffInDays(Carbon::parse($data['tanggal_mulai']), false);
            if ($selisihHari < $batasHari) {
                $isTelatPengajuan = true;
                $warnings[] = "Pengajuan kurang dari batas H-{$batasHari}";
            }
        }

        $laranganList = HariLaranganIzin::where('is_aktif', true)->get();
        foreach (CarbonPeriod::create($data['tanggal_mulai'], $data['tanggal_selesai']) as $tgl) {
            foreach ($laranganList as $rule) {
                if ($rule->matchesDate($tgl) && $rule->appliesToKaryawan($karyawan)) {
                    $isHariLarangan = true;
                    $warnings[] = "Tanggal {$tgl->format('d/m/Y')} termasuk {$rule->nama_aturan}";
                }
            }
        }

        if ($masterCuti->wajib_surat_dokter && !$request->boolean('ada_surat_dokter')) {
            $warnings[] = "Kategori {$masterCuti->nama_cuti} wajib melampirkan surat dokter";
        }

        $cekBentrok = $masterCuti->is_aktif ? (bool) $masterCuti->cek_bentrok_sedivisi : false;
        if ($cekBentrok && $karyawan->divisi_id) {
            $bentrok = IzinPengajuan::with('karyawan')
                ->where('status', 'disetujui')
                ->where('karyawan_id', '!=', $karyawan->id)
                ->whereHas('karyawan', fn($q) => $q->where('divisi_id', $karyawan->divisi_id))
                ->whereDate('tanggal_mulai', '<=', $data['tanggal_selesai'])
                ->whereDate('tanggal_selesai', '>=', $data['tanggal_mulai'])
                ->first();
            if ($bentrok) {
                $isBentrokSedivisi = true;
                $warnings[] = "Bentrok jadwal sedivisi dengan {$bentrok->karyawan->nama_lengkap}";
            }
        }

        $lampiranPath = null;
        if ($request->boolean('ada_surat_dokter') && $request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('izin-lampiran', 'public');
        }

        IzinPengajuan::create([
            'karyawan_id' => $karyawan->id,
            'master_cuti_id' => $masterCuti->id,
            'jenis' => $masterCuti->kode_cuti,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'durasi_tipe' => $data['durasi_tipe'],
            'ada_surat_dokter' => $request->boolean('ada_surat_dokter'),
            'lampiran' => $lampiranPath,
            'is_hari_larangan' => $isHariLarangan,
            'is_bentrok_sedivisi' => $isBentrokSedivisi,
            'is_telat_pengajuan' => $isTelatPengajuan,
            'alasan' => $data['alasan'] ?? null,
            'peringatan_sop' => $warnings ? implode(' | ', array_unique($warnings)) : null,
        ]);

        return back()->with('success', 'Pengajuan izin/cuti berhasil dikirim.');
    }

    public function destroyIzin(IzinPengajuan $izin)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan || (int) $izin->karyawan_id !== (int) $karyawan->id) {
            return back()->with('error', 'Anda tidak memiliki akses untuk membatalkan ajuan ini.');
        }

        if ($izin->status !== 'pending') {
            return back()->with('error', 'Ajuan yang sudah diproses tidak dapat dibatalkan.');
        }

        if ($izin->lampiran) {
            Storage::disk('public')->delete($izin->lampiran);
        }

        $izin->delete();

        return back()->with('success', 'Pengajuan izin/cuti berhasil dibatalkan.');
    }

    public function slip()
    {
        $karyawan = $this->currentKaryawan();
        $slips = $karyawan
            ? SlipGaji::with(['period', 'items'])->where('karyawan_id', $karyawan->id)->orderByDesc('id')->limit(12)->get()
            : collect();

        return view('mobile.slip', compact('karyawan', 'slips'));
    }

    public function slipPdf(SlipGaji $slip)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan || (int) $slip->karyawan_id !== (int) $karyawan->id) {
            abort(403, 'Anda tidak memiliki akses ke slip gaji ini.');
        }

        return app(PayrollController::class)->cetakPdf($slip);
    }

    public function konten(Request $request)
    {
        return view('mobile.konten', $this->buildMobileKontenData($request));
    }

    public function kontenPdf(Request $request)
    {
        $data = $this->buildMobileKontenData($request);
        $videoGroups = $data['videoGroups'];
        $videoByKategori = $videoGroups->groupBy(fn ($v) => strtoupper($v['kategori'] ?: 'UMUM'));
        $setting = PengaturanPerusahaan::first();
        $bulanLabel = Carbon::createFromFormat('Y-m', $data['bulan'])->translatedFormat('F Y');
        $namaSlug = preg_replace('/[^a-zA-Z0-9]+/', '_', (string) ($data['karyawan']?->nama_lengkap ?? 'CC'));

        $pdf = Pdf::loadView('mobile.konten_pdf', [
            'karyawan' => $data['karyawan'],
            'bulan' => $data['bulan'],
            'bulanLabel' => $bulanLabel,
            'videoGroups' => $videoGroups,
            'videoByKategori' => $videoByKategori,
            'kontenKategoriRates' => $data['kontenKategoriRates'],
            'rekapKategoriCols' => $data['rekapKategoriCols'],
            'rekapTalent' => $data['rekapTalent'],
            'setting' => $setting,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Laporan_Video_{$data['bulan']}_{$namaSlug}.pdf");
    }

    public function kontenExcel(Request $request)
    {
        $data = $this->buildMobileKontenData($request);
        $videoGroups = $data['videoGroups'];
        $videoByKategori = $videoGroups->groupBy(fn ($v) => strtoupper($v['kategori'] ?: 'UMUM'));
        $bulanLabel = Carbon::createFromFormat('Y-m', $data['bulan'])->translatedFormat('F Y');
        $namaSlug = preg_replace('/[^a-zA-Z0-9]+/', '_', (string) ($data['karyawan']?->nama_lengkap ?? 'CC'));

        $spreadsheet = new Spreadsheet();
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C2185B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $groupStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '880E4F'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FCE7F3']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $totalStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $cellBorder = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ];

        // SHEET 1: LAPORAN VIDEO (GROUPED BY KATEGORI)
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('Laporan Video');
        $s1->setCellValue('A1', 'LAPORAN PRODUKSI VIDEO — ' . strtoupper($bulanLabel));
        $s1->mergeCells('A1:G1');
        $s1->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $row = 3;
        foreach (['No', 'Tanggal', 'Judul Konten', 'Tas / Varian', 'Views', 'Likes', 'Talent'] as $ci => $h) {
            $s1->setCellValue(Coordinate::stringFromColumnIndex($ci + 1) . $row, $h);
        }
        $s1->getStyle("A{$row}:G{$row}")->applyFromArray($headerStyle);
        $row++;

        foreach ($videoByKategori as $katName => $katItems) {
            $s1->setCellValue("A{$row}", $katName . ' (' . $katItems->count() . ' video)');
            $s1->mergeCells("A{$row}:G{$row}");
            $s1->getStyle("A{$row}:G{$row}")->applyFromArray($groupStyle);
            $row++;

            foreach ($katItems as $idx => $vr) {
                $s1->setCellValue("A{$row}", $idx + 1);
                $s1->setCellValue("B{$row}", $vr['tanggal']?->format('d/m/Y') ?? '-');
                $s1->setCellValue("C{$row}", $vr['judul_only'] ?: $vr['judul']);
                $s1->setCellValue("D{$row}", ($vr['nama_tas'] ?? '') !== '' ? $vr['nama_tas'] : '-');
                $s1->setCellValue("E{$row}", (int) $vr['views']);
                $s1->setCellValue("F{$row}", (int) $vr['likes']);
                $s1->setCellValue("G{$row}", $vr['talents']->implode(', ') ?: '-');
                $s1->getStyle("A{$row}:G{$row}")->applyFromArray($cellBorder);
                $s1->getStyle("E{$row}:F{$row}")->getNumberFormat()->setFormatCode('#,##0');
                $row++;
            }
        }
        foreach (range('A', 'G') as $col) {
            $s1->getColumnDimension($col)->setAutoSize(true);
        }

        // SHEET 2: REKAP PER TALENT
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('Rekap Talent');
        $katCols = $data['rekapKategoriCols'];
        $totalCols2 = 4 + $katCols->count();
        $lastCol2 = Coordinate::stringFromColumnIndex($totalCols2);

        $s2->setCellValue('A1', 'REKAP PRODUKSI PER TALENT — ' . strtoupper($bulanLabel));
        $s2->mergeCells("A1:{$lastCol2}1");
        $s2->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $row = 3;
        $c = 1;
        foreach (['No', 'Nama'] as $h) {
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, $h);
        }
        foreach ($katCols as $kCol) {
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, $kCol);
        }
        $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, 'Jumlah');
        $s2->setCellValue(Coordinate::stringFromColumnIndex($c) . $row, 'Rank');
        $s2->getStyle("A{$row}:{$lastCol2}{$row}")->applyFromArray($headerStyle);
        $row++;

        foreach ($data['rekapTalent'] as $i => $rt) {
            $c = 1;
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, $i + 1);
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, $rt['nama']);
            foreach ($katCols as $kCol) {
                $cnt = (int) ($rt['kat_counts'][$kCol] ?? 0);
                $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, $cnt > 0 ? $cnt : null);
            }
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, (int) $rt['jumlah']);
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c) . $row, $rt['rank']);
            $s2->getStyle("A{$row}:{$lastCol2}{$row}")->applyFromArray($cellBorder);
            $row++;
        }

        if ($data['rekapTalent']->isNotEmpty()) {
            $s2->setCellValue("A{$row}", 'TOTAL');
            $s2->mergeCells("A{$row}:B{$row}");
            $c = 3;
            foreach ($katCols as $kCol) {
                $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, (int) $data['rekapTalent']->sum(fn ($r) => $r['kat_counts'][$kCol] ?? 0));
            }
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c) . $row, (int) $data['rekapTalent']->sum('jumlah'));
            $s2->getStyle("A{$row}:{$lastCol2}{$row}")->applyFromArray($totalStyle);
        }
        for ($ci = 1; $ci <= $totalCols2; $ci++) {
            $s2->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, "Laporan_Video_{$data['bulan']}_{$namaSlug}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildMobileKontenData(Request $request): array
    {
        $karyawan = $this->currentKaryawan();
        $bulan = (string) $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $records = KontenGaRecord::with('karyawan')
            ->where('periode_bulan', $bulan)
            ->whereIn('jenis', ['konten', 'bonus_fyp', 'bonus_likes'])
            ->where(function ($q) use ($karyawan) {
                $q->where('created_by', Auth::id());
                if ($karyawan) {
                    $q->orWhere('karyawan_id', $karyawan->id);
                }
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        // Kelompokkan berdasarkan tanggal + judul ternormalisasi + platform agar 1 video multi-talent tampil sebagai 1 kartu
        $videoGroups = $records->groupBy(function ($r) {
            $raw = trim((string) ($r->judul_atau_link ?? ''));
            $normalized = trim((string) preg_replace('/^\[Bonus[^\]]*\]\s*/i', '', $raw));
            return ($r->tanggal?->format('Y-m-d') ?? '') . '|' . strtolower($normalized) . '|' . strtolower((string) ($r->platform ?? ''));
        })->map(function ($rows) {
            $first = $rows->first();
            $judulRaw = trim((string) ($first->judul_atau_link ?? 'Konten Video'));
            $normalized = trim((string) preg_replace('/^\[Bonus[^\]]*\]\s*/i', '', $judulRaw));
            $kategori = 'Lainnya';
            $judulClean = $normalized;
            if (preg_match('/^\[([^\]]+)\]\s*(.*)$/s', $normalized, $m)) {
                $kategori = trim($m[1]);
                $judulClean = trim($m[2]);
            }
            $namaTas = '';
            $judulOnly = $judulClean;
            if (str_contains($judulClean, ' · Tas: ')) {
                [$judulOnly, $namaTas] = array_pad(explode(' · Tas: ', $judulClean, 2), 2, '');
            }
            $canManage = $rows->contains(fn ($r) => (int) $r->created_by === (int) Auth::id());

            return [
                'id' => $first->id,
                'ids' => $rows->pluck('id')->values(),
                'tanggal' => $first->tanggal,
                'tanggal_iso' => $first->tanggal?->format('Y-m-d'),
                'kategori' => $kategori,
                'judul' => $judulClean,
                'judul_only' => trim($judulOnly),
                'nama_tas' => trim($namaTas),
                'platform' => $first->platform ?: 'tiktok',
                'link' => $rows->pluck('link_konten')->filter()->first(),
                'views' => (int) $rows->max('views'),
                'likes' => (int) $rows->max('likes'),
                'talent_ids' => $rows->pluck('karyawan_id')->map(fn ($id) => (int) $id)->unique()->values(),
                'talents' => $rows->map(fn ($r) => $r->karyawan?->nama_lengkap)->filter()->unique()->values(),
                'can_manage' => $canManage,
            ];
        })->values();

        $karyawanList = Karyawan::where('is_aktif', true)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'kategori_kerja']);
        $kontenKategoriRates = HostLiveReportController::ensureDefaultKontenCategories();

        $rekapKategoriCols = $kontenKategoriRates
            ->where('is_aktif', true)
            ->pluck('nama_aturan')
            ->merge($videoGroups->pluck('kategori')->filter())
            ->unique(fn ($n) => strtolower(trim((string) $n)))
            ->values();

        $talentNames = $karyawanList->keyBy('id');
        $talentIdsInVideos = $videoGroups->flatMap(fn ($v) => $v['talent_ids'])->unique()->values();
        $rekapRaw = $talentIdsInVideos->map(function ($tid) use ($videoGroups, $talentNames, $rekapKategoriCols) {
            $tid = (int) $tid;
            $karVideos = $videoGroups->filter(fn ($v) => $v['talent_ids']->contains($tid));
            $katCounts = [];
            foreach ($rekapKategoriCols as $kCol) {
                $katCounts[$kCol] = $karVideos->filter(fn ($v) => strcasecmp((string) $v['kategori'], (string) $kCol) === 0)->count();
            }
            return [
                'id' => $tid,
                'nama' => $talentNames->get($tid)?->nama_lengkap ?? 'Talent #' . $tid,
                'kat_counts' => $katCounts,
                'jumlah' => $karVideos->count(),
            ];
        })->sort(function ($a, $b) {
            if ($a['jumlah'] !== $b['jumlah']) {
                return $b['jumlah'] <=> $a['jumlah'];
            }
            return strcmp(strtolower($a['nama']), strtolower($b['nama']));
        })->values();

        $denseRank = 0;
        $prevJml = null;
        $rekapTalent = $rekapRaw->map(function ($row) use (&$denseRank, &$prevJml) {
            if ($row['jumlah'] > 0) {
                if ($prevJml === null || $row['jumlah'] < $prevJml) {
                    $denseRank++;
                    $prevJml = $row['jumlah'];
                }
                $row['rank'] = $denseRank;
            } else {
                $row['rank'] = null;
            }
            return $row;
        });

        return compact('karyawan', 'bulan', 'videoGroups', 'karyawanList', 'kontenKategoriRates', 'rekapKategoriCols', 'rekapTalent');
    }

    public function storeKonten(Request $request)
    {
        $karyawan = $this->currentKaryawan();
        if (!$karyawan) {
            return back()->with('error', 'Akun belum terhubung ke data karyawan.');
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'kategori_plan' => ['required', 'string', 'max:50'],
            'judul' => ['required', 'string', 'min:3', 'max:180'],
            'nama_tas' => ['nullable', 'string', 'max:80'],
            'platform' => ['nullable', 'string', 'max:30'],
            'link_konten' => ['nullable', 'url', 'max:500'],
            'views' => ['nullable', 'integer', 'min:0'],
            'likes' => ['nullable', 'integer', 'min:0'],
            'karyawan_ids' => ['nullable', 'array'],
            'karyawan_ids.*' => ['integer', 'exists:karyawan,id'],
        ], [
            'tanggal.required' => 'Tanggal konten wajib diisi.',
            'judul.required' => 'Judul konten wajib diisi.',
            'judul.min' => 'Judul konten minimal 3 karakter.',
            'link_konten.url' => 'Format link konten harus berupa URL valid (https://...).',
        ]);

        $judulFormatted = "[{$validated['kategori_plan']}] " . trim($validated['judul']);
        if (!empty(trim((string) ($validated['nama_tas'] ?? '')))) {
            $judulFormatted .= ' · Tas: ' . trim($validated['nama_tas']);
        }

        $ids = collect($validated['karyawan_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->values();
        if ($ids->isEmpty()) {
            $ids->push($karyawan->id);
        }

        $request->merge([
            'jenis' => 'konten',
            'jumlah' => 1,
            'judul_atau_link' => mb_substr($judulFormatted, 0, 250),
            'karyawan_ids' => $ids->all(),
            'views' => (int) ($validated['views'] ?? 0),
            'likes' => (int) ($validated['likes'] ?? 0),
        ]);

        return app(HostLiveReportController::class)->storeKontenGa($request);
    }

    public function updateKonten(Request $request, KontenGaRecord $record)
    {
        if ((int) $record->created_by !== (int) Auth::id()) {
            return back()->with('error', 'Anda tidak memiliki akses untuk mengubah laporan ini.');
        }

        $karyawan = $this->currentKaryawan();
        if (!$karyawan) {
            return back()->with('error', 'Akun belum terhubung ke data karyawan.');
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'kategori_plan' => ['required', 'string', 'max:50'],
            'judul' => ['required', 'string', 'min:3', 'max:180'],
            'nama_tas' => ['nullable', 'string', 'max:80'],
            'platform' => ['nullable', 'string', 'max:30'],
            'link_konten' => ['nullable', 'url', 'max:500'],
            'views' => ['nullable', 'integer', 'min:0'],
            'likes' => ['nullable', 'integer', 'min:0'],
            'karyawan_ids' => ['nullable', 'array'],
            'karyawan_ids.*' => ['integer', 'exists:karyawan,id'],
        ], [
            'tanggal.required' => 'Tanggal konten wajib diisi.',
            'judul.required' => 'Judul konten wajib diisi.',
            'judul.min' => 'Judul konten minimal 3 karakter.',
            'link_konten.url' => 'Format link konten harus berupa URL valid (https://...).',
        ]);

        $this->deleteVideoGroup($record);

        $judulFormatted = "[{$validated['kategori_plan']}] " . trim($validated['judul']);
        if (!empty(trim((string) ($validated['nama_tas'] ?? '')))) {
            $judulFormatted .= ' · Tas: ' . trim($validated['nama_tas']);
        }

        $ids = collect($validated['karyawan_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->values();
        if ($ids->isEmpty()) {
            $ids->push($karyawan->id);
        }

        $request->merge([
            'jenis' => 'konten',
            'jumlah' => 1,
            'judul_atau_link' => mb_substr($judulFormatted, 0, 250),
            'karyawan_ids' => $ids->all(),
            'views' => (int) ($validated['views'] ?? 0),
            'likes' => (int) ($validated['likes'] ?? 0),
        ]);

        app(HostLiveReportController::class)->storeKontenGa($request);

        return redirect()->route('mobile.konten', ['bulan' => Carbon::parse($validated['tanggal'])->format('Y-m')])
            ->with('success', 'Laporan video berhasil diperbarui.');
    }

    public function destroyKonten(KontenGaRecord $record)
    {
        if ((int) $record->created_by !== (int) Auth::id()) {
            return back()->with('error', 'Anda tidak memiliki akses untuk menghapus laporan ini.');
        }

        $this->deleteVideoGroup($record);

        return back()->with('success', 'Laporan video berhasil dihapus.');
    }

    private function deleteVideoGroup(KontenGaRecord $record): void
    {
        $raw = trim((string) ($record->judul_atau_link ?? ''));
        $normalized = strtolower(trim((string) preg_replace('/^\[Bonus[^\]]*\]\s*/i', '', $raw)));
        $tgl = $record->tanggal?->format('Y-m-d');
        $plat = strtolower((string) ($record->platform ?? ''));

        $candidates = KontenGaRecord::where('created_by', Auth::id())
            ->whereIn('jenis', ['konten', 'bonus_fyp', 'bonus_likes'])
            ->when($tgl, fn ($q) => $q->whereDate('tanggal', $tgl))
            ->get();

        $idsToDelete = $candidates->filter(function ($r) use ($normalized, $plat) {
            $rNorm = strtolower(trim((string) preg_replace('/^\[Bonus[^\]]*\]\s*/i', '', trim((string) ($r->judul_atau_link ?? '')))));
            $rPlat = strtolower((string) ($r->platform ?? ''));
            return $rNorm === $normalized && $rPlat === $plat;
        })->pluck('id')->all();

        if (!empty($idsToDelete)) {
            KontenGaRecord::whereIn('id', $idsToDelete)->delete();
        } else {
            $record->delete();
        }
    }

    public function poin(Request $request)
    {
        $karyawan = $this->currentKaryawan();
        $bulan = (string) $request->query('bulan', 'all');

        $availableMonths = collect();
        $poinList = collect();

        if ($karyawan) {
            $availableMonths = NegativePoint::where('karyawan_id', $karyawan->id)
                ->orderByDesc('tanggal')
                ->pluck('tanggal')
                ->map(fn($d) => Carbon::parse($d)->format('Y-m'))
                ->unique()
                ->values();

            $query = NegativePoint::where('karyawan_id', $karyawan->id)->orderByDesc('tanggal');
            if ($bulan !== 'all' && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
                [$yr, $mo] = explode('-', $bulan);
                $query->whereYear('tanggal', (int) $yr)->whereMonth('tanggal', (int) $mo);
            } else {
                $bulan = 'all';
                $query->limit(30);
            }
            $poinList = $query->get();
        }

        return view('mobile.poin', compact('karyawan', 'poinList', 'bulan', 'availableMonths'));
    }

    public function pinjaman()
    {
        $karyawan = $this->currentKaryawan();
        $pinjamanList = $karyawan
            ? Pinjaman::with(['cicilan', 'pembayaran'])->where('karyawan_id', $karyawan->id)->orderByDesc('id')->get()
            : collect();

        return view('mobile.pinjaman', compact('karyawan', 'pinjamanList'));
    }

    public function profil()
    {
        $karyawan = $this->currentKaryawan();
        return view('mobile.profil', compact('karyawan'));
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        User::where('id', Auth::id())->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
