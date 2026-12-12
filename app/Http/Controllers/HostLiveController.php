<?php

namespace App\Http\Controllers;

use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\HostShift;
use App\Models\HostShiftRate;
use App\Models\Karyawan;
use App\Models\MasterPlatform;
use App\Support\Policy;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HostLiveController extends Controller
{
    public function jadwal(Request $request)
    {
        $tanggal = $request->query('tanggal', now()->format('Y-m-d'));
        $platform = $request->query('platform', '');

        $schedules = HostSchedule::with(['shift', 'karyawan', 'backupOleh'])
            ->whereDate('tanggal', $tanggal)
            ->when($platform, fn ($qr) => $qr->where('platform', $platform))
            ->orderBy('platform')
            ->orderBy('host_shift_id')
            ->get();

        $shifts = HostShift::where('is_aktif', true)->orderBy('shift_ke')->get();
        $hosts = Karyawan::whereIn('kategori_kerja', Karyawan::hostLiveCodes())->where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $allStaff = Karyawan::where('is_aktif', true)->orderBy('nama_lengkap')->get();

        $stats = [
            'terjadwal' => $schedules->where('status', 'terjadwal')->count(),
            'selesai' => $schedules->where('status', 'selesai')->count(),
            'kosong' => $schedules->where('status', 'kosong')->count(),
            'backup' => $schedules->where('backup_tipe', '!=', 'none')->count(),
        ];

        return view('operasional.host-live.jadwal', compact('schedules', 'shifts', 'hosts', 'allStaff', 'stats', 'tanggal', 'platform'));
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
            'backup_oleh_karyawan_id' => ['nullable', 'exists:karyawan,id'],
            'status' => ['required', 'in:terjadwal,kosong,dibatalkan'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        $schedule->update($data);
        $msg = in_array($data['backup_tipe'], ['staff_kantor', 'freelancer'], true)
            ? 'Backup disimpan. Perhatian SOP: jadwal dibackup kantor/freelancer memicu 4 poin untuk host lain yang tidak dikecualikan.'
            : 'Data backup jadwal berhasil disimpan.';

        return back()->with('success', $msg);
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
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'host_shift_id' => ['required', 'exists:host_shifts,id'],
            'tanggal' => ['required', 'date'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
            'jam_checkin' => ['required'],
            'jam_checkout' => ['required'],
            'status_selesai' => ['required', 'in:penuh,pulang_cepat_sakit,pulang_cepat_lain'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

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
            // SOP (C3, C4): (tarif / 180) x durasi_menit_aktual untuk sakit & non-sakit
            $ratio = min(1, $targetMenit > 0 ? ($durasiMenit / $targetMenit) : 1);
            $upah = (int) round($tarif * $ratio);
        }

        HostLiveSession::create([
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
        ]);

        return back()->with('success', 'Sesi Host Live tersimpan. Upah sesi: Rp ' . number_format($upah, 0, ',', '.'));
    }

    public function destroySesi(HostLiveSession $sesi)
    {
        $sesi->delete();
        return back()->with('success', 'Data sesi live berhasil dihapus.');
    }
}
