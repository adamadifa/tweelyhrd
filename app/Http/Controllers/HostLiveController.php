<?php

namespace App\Http\Controllers;

use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\HostShift;
use App\Models\HostShiftRate;
use App\Models\Karyawan;
use App\Models\MasterPlatform;
use App\Support\HostScheduleAutoDetector;
use App\Support\Policy;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HostLiveController extends Controller
{
    public function jadwal(Request $request)
    {
        return view('operasional.host-live.jadwal', $this->buildJadwalData($request));
    }

    public function cetakJadwal(Request $request)
    {
        return view('operasional.host-live.jadwal_cetak', $this->buildJadwalData($request));
    }

    private function buildJadwalData(Request $request): array
    {
        HostScheduleAutoDetector::syncExpired();
        $tanggal = $request->query('tanggal', now()->format('Y-m-d'));
        $platform = $request->query('platform', '');
        $karyawanId = $request->query('karyawan_id', '');
        $viewMode = $request->query('view', 'roster');
        if (!in_array($viewMode, ['roster', 'harian'], true)) {
            $viewMode = 'roster';
        }

        $platforms = MasterPlatform::where('is_aktif', true)->orderBy('urutan')->orderBy('nama')->get();
        $activePlatform = $platform ?: ($platforms->first()?->kode ?? 'shopee');

        $schedules = HostSchedule::with(['shift', 'karyawan', 'backupOleh'])
            ->whereDate('tanggal', $tanggal)
            ->when($platform, fn ($qr) => $qr->where('platform', $platform))
            ->when($karyawanId, fn ($qr) => $qr->where('karyawan_id', $karyawanId))
            ->orderBy('platform')
            ->orderBy('host_shift_id')
            ->get();

        $weekStart = Carbon::parse($tanggal)->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $weekDays[] = $weekStart->copy()->addDays($i);
        }

        $rosterSchedules = HostSchedule::with(['shift', 'karyawan', 'backupOleh'])
            ->whereBetween('tanggal', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->where('platform', $activePlatform)
            ->when($karyawanId, fn ($qr) => $qr->where('karyawan_id', $karyawanId))
            ->get();

        $rosterMap = $rosterSchedules->keyBy(fn ($sc) => $sc->tanggal->format('Y-m-d') . '_' . $sc->host_shift_id);
        $hostCounts = $rosterSchedules->groupBy('karyawan_id')->map->count();

        $shifts = HostShift::where('is_aktif', true)->orderBy('shift_ke')->get();
        $hosts = Karyawan::whereIn('kategori_kerja', Karyawan::hostLiveCodes())->where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $allStaff = Karyawan::with('jabatan:id,nama_jabatan')->where('is_aktif', true)->orderBy('nama_lengkap')->get();

        $statSource = $viewMode === 'roster' ? $rosterSchedules : $schedules;
        $stats = [
            'terjadwal' => $statSource->where('status', 'terjadwal')->count(),
            'selesai' => $statSource->where('status', 'selesai')->count(),
            'kosong' => $statSource->where('status', 'kosong')->count(),
            'backup' => $statSource->where('backup_tipe', '!=', 'none')->count(),
        ];

        return compact(
            'schedules',
            'shifts',
            'hosts',
            'allStaff',
            'stats',
            'tanggal',
            'platform',
            'karyawanId',
            'viewMode',
            'platforms',
            'activePlatform',
            'weekStart',
            'weekEnd',
            'weekDays',
            'rosterMap',
            'hostCounts'
        );
    }

    public function storeJadwal(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
            'host_shift_id' => ['required', 'exists:host_shifts,id'],
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        HostSchedule::updateOrCreate(
            [
                'tanggal' => $data['tanggal'],
                'platform' => $data['platform'],
                'host_shift_id' => $data['host_shift_id'],
            ],
            [
                'karyawan_id' => $data['karyawan_id'],
                'status' => 'terjadwal',
                'catatan' => $data['catatan'] ?? null,
            ]
        );

        return back()->with('success', 'Jadwal Host Live berhasil disimpan.');
    }

    public function backupJadwal(Request $request, HostSchedule $schedule)
    {
        $data = $request->validate([
            'backup_tipe' => ['required', 'in:host_lain,staff_kantor,freelancer'],
            'backup_oleh_karyawan_id' => ['required_if:backup_tipe,host_lain,staff_kantor', 'nullable', 'exists:karyawan,id'],
            'status' => ['required', 'in:terjadwal,kosong,dibatalkan'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        if ($data['backup_tipe'] === 'freelancer') {
            $data['backup_oleh_karyawan_id'] = null;
        }

        $schedule->update($data);
        $msg = in_array($data['backup_tipe'], ['staff_kantor', 'freelancer'], true)
            ? 'Backup disimpan. Perhatian SOP: jadwal dibackup kantor/freelancer memicu 4 poin untuk host lain yang tidak dikecualikan.'
            : 'Data backup jadwal berhasil disimpan.';

        return back()->with('success', $msg);
    }

    public function batalBackupJadwal(HostSchedule $schedule)
    {
        $schedule->update([
            'backup_tipe' => 'none',
            'backup_oleh_karyawan_id' => null,
            'status' => 'terjadwal',
        ]);

        return back()->with('success', 'Status backup jadwal berhasil dibatalkan.');
    }

    public function assignRosterSlot(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
            'host_shift_id' => ['required', 'exists:host_shifts,id'],
            'karyawan_id' => ['nullable', 'exists:karyawan,id'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        if (empty($data['karyawan_id'])) {
            HostSchedule::where('tanggal', $data['tanggal'])
                ->where('platform', $data['platform'])
                ->where('host_shift_id', $data['host_shift_id'])
                ->delete();

            return response()->json(['ok' => true, 'cleared' => true]);
        }

        $schedule = HostSchedule::updateOrCreate(
            [
                'tanggal' => $data['tanggal'],
                'platform' => $data['platform'],
                'host_shift_id' => $data['host_shift_id'],
            ],
            [
                'karyawan_id' => $data['karyawan_id'],
                'status' => 'terjadwal',
                'catatan' => $data['catatan'] ?? null,
            ]
        );
        $schedule->load(['karyawan', 'backupOleh']);

        return response()->json([
            'ok' => true,
            'cleared' => false,
            'id' => $schedule->id,
            'karyawan_id' => $schedule->karyawan_id,
            'karyawan_nama' => $schedule->karyawan?->nama_lengkap,
            'karyawan_warna' => $schedule->karyawan?->badgeColor(),
            'status' => $schedule->status,
            'backup_tipe' => $schedule->backup_tipe,
            'backup_oleh_id' => $schedule->backup_oleh_karyawan_id,
            'backup_oleh_nama' => $schedule->backupOleh?->nama_lengkap,
            'catatan' => $schedule->catatan,
        ]);
    }

    public function copyWeekRoster(Request $request)
    {
        $data = $request->validate([
            'week_start' => ['required', 'date'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
        ]);

        $targetStart = Carbon::parse($data['week_start'])->startOfWeek(Carbon::MONDAY);
        $srcStart = $targetStart->copy()->subWeek();
        $srcEnd = $srcStart->copy()->endOfWeek(Carbon::SUNDAY);

        $srcRows = HostSchedule::whereBetween('tanggal', [$srcStart->toDateString(), $srcEnd->toDateString()])
            ->where('platform', $data['platform'])
            ->get();

        $copied = 0;
        foreach ($srcRows as $src) {
            $offset = $srcStart->diffInDays($src->tanggal->copy()->startOfDay());
            $targetDate = $targetStart->copy()->addDays($offset)->toDateString();

            $exists = HostSchedule::where('tanggal', $targetDate)
                ->where('platform', $data['platform'])
                ->where('host_shift_id', $src->host_shift_id)
                ->exists();

            if (!$exists) {
                HostSchedule::create([
                    'tanggal' => $targetDate,
                    'platform' => $data['platform'],
                    'host_shift_id' => $src->host_shift_id,
                    'karyawan_id' => $src->karyawan_id,
                    'status' => 'terjadwal',
                    'backup_tipe' => 'none',
                    'catatan' => $src->catatan,
                ]);
                $copied++;
            }
        }

        return back()->with('success', $copied > 0
            ? "Berhasil menyalin {$copied} slot jadwal dari minggu sebelumnya."
            : 'Tidak ada slot baru untuk disalin (minggu lalu kosong atau semua slot sudah terisi).');
    }

    public function destroyJadwal(HostSchedule $schedule)
    {
        $schedule->delete();
        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    public function sesi(Request $request)
    {
        $tanggal = $request->query('tanggal', now()->toDateString());
        $platform = trim((string) $request->query('platform', ''));
        $q = trim((string) $request->query('q', ''));

        $sessions = HostLiveSession::with(['karyawan.divisi', 'karyawan.jabatan', 'shift', 'report'])
            ->whereDate('tanggal', $tanggal)
            ->when($platform !== '', fn ($qr) => $qr->where('platform', $platform))
            ->when($q !== '', fn ($qr) => $qr->whereHas('karyawan', fn ($k) => $k->where('nama_lengkap', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%")))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $shifts = HostShift::where('is_aktif', true)->orderBy('shift_ke')->get();
        $platforms = MasterPlatform::where('is_aktif', true)->orderBy('urutan')->orderBy('nama')->get();
        $hosts = Karyawan::whereIn('kategori_kerja', Karyawan::hostLiveCodes())->where('is_aktif', true)->orderBy('nama_lengkap')->get();

        $baseQuery = HostLiveSession::whereDate('tanggal', $tanggal);
        $stats = [
            'total_sesi' => (clone $baseQuery)->count(),
            'total_upah' => (clone $baseQuery)->sum('upah_terhitung'),
            'total_telat_menit' => (clone $baseQuery)->sum('menit_telat'),
            'pulang_cepat' => (clone $baseQuery)->whereNotNull('jam_checkout')->where('status_selesai', '!=', 'penuh')->count(),
        ];

        return view('operasional.host-live.sesi', compact('sessions', 'shifts', 'platforms', 'hosts', 'stats', 'tanggal', 'platform', 'q'));
    }

    public function storeSesi(Request $request)
    {
        $data = $this->validateSesiRequest($request);
        $payload = $this->buildSesiPayload($data);
        HostLiveSession::create($payload);

        return back()->with('success', 'Sesi Host Live tersimpan. Upah sesi: Rp ' . number_format($payload['upah_terhitung'], 0, ',', '.'));
    }

    public function updateSesi(Request $request, HostLiveSession $sesi)
    {
        $data = $this->validateSesiRequest($request, false);
        $data['karyawan_id'] = $sesi->karyawan_id;
        $payload = $this->buildSesiPayload($data);
        $sesi->update($payload);

        return back()->with('success', 'Koreksi sesi Host Live tersimpan. Upah sesi: Rp ' . number_format($payload['upah_terhitung'], 0, ',', '.'));
    }

    private function validateSesiRequest(Request $request, bool $requireKaryawan = true): array
    {
        $rules = [
            'host_shift_id' => ['required', 'exists:host_shifts,id'],
            'tanggal' => ['required', 'date'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
            'jam_checkin' => ['required'],
            'jam_checkout' => ['required'],
            'status_selesai' => ['required', 'in:penuh,pulang_cepat_sakit,pulang_cepat_lain'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ];

        if ($requireKaryawan) {
            $rules['karyawan_id'] = ['required', 'exists:karyawan,id'];
        }

        return $request->validate($rules);
    }

    private function buildSesiPayload(array $data): array
    {
        $shift = HostShift::findOrFail($data['host_shift_id']);
        $specialRate = HostShiftRate::where('karyawan_id', $data['karyawan_id'])
            ->where('host_shift_id', $shift->id)
            ->where('is_aktif', true)
            ->first();
        $tarif = $specialRate ? $specialRate->upah_khusus : $shift->upah_default;

        $checkin = Carbon::parse($data['tanggal'] . ' ' . $data['jam_checkin']);
        $checkout = Carbon::parse($data['tanggal'] . ' ' . $data['jam_checkout']);
        if ($shift->lintas_hari && $checkout->lessThanOrEqualTo($checkin)) {
            $checkout->addDay();
        }

        $targetStart = Carbon::parse($data['tanggal'] . ' ' . $shift->jam_mulai);
        $menitTelat = $checkin->greaterThan($targetStart) ? (int) $targetStart->diffInMinutes($checkin) : 0;
        $durasiMenit = max(0, (int) $checkin->diffInMinutes($checkout));

        $targetMenit = $shift->durasi_jam * 60;
        $prorataNonSakit = Policy::enabled('host_prorata_non_sakit_aktif', true);
        if ($data['status_selesai'] === 'penuh' || ($data['status_selesai'] === 'pulang_cepat_lain' && !$prorataNonSakit)) {
            $upah = $tarif;
        } else {
            $ratio = min(1, $targetMenit > 0 ? ($durasiMenit / $targetMenit) : 1);
            $upah = (int) round($tarif * $ratio);
        }

        return [
            'karyawan_id' => $data['karyawan_id'],
            'host_shift_id' => $shift->id,
            'tanggal' => $data['tanggal'],
            'platform' => $data['platform'],
            'jam_checkin' => $checkin,
            'jam_checkout' => $checkout,
            'menit_telat' => $menitTelat,
            'durasi_menit_aktual' => $durasiMenit,
            'status_selesai' => $data['status_selesai'],
            'tarif_shift_berlaku' => $tarif,
            'upah_terhitung' => $upah,
            'catatan' => $data['catatan'] ?? null,
        ];
    }

    public function destroySesi(HostLiveSession $sesi)
    {
        $sesi->delete();
        return back()->with('success', 'Data sesi live berhasil dihapus.');
    }
}
