<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\HariLaranganIzin;
use App\Models\IzinPengajuan;
use App\Models\Karyawan;
use App\Models\MasterCuti;
use App\Models\Presensi;
use App\Support\Policy;
use App\Support\WorkScheduleResolver;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class IzinPengajuanController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'semua');
        if (!in_array($tab, ['semua', 'izin', 'sakit', 'cuti', 'pulang_cepat'], true)) {
            $tab = 'semua';
        }
        $status = $request->query('status', '');
        $karyawanId = $request->query('karyawan_id', '');
        $divisiId = $request->query('divisi_id', '');

        $applyCommonFilter = function ($query) use ($status, $karyawanId, $divisiId) {
            return $query
                ->when($status, fn ($qr) => $qr->where('status', $status))
                ->when($karyawanId, fn ($qr) => $qr->where('karyawan_id', $karyawanId))
                ->when($divisiId, fn ($qr) => $qr->whereHas('karyawan', fn ($kq) => $kq->where('divisi_id', $divisiId)));
        };

        $applyTabFilter = function ($query, string $tabKey) {
            if ($tabKey === 'semua') {
                return $query;
            }
            return $query->where(function ($q) use ($tabKey) {
                $q->whereHas('masterCuti', fn ($mc) => $mc->where('kategori', $tabKey));
                if ($tabKey === 'pulang_cepat') {
                    $q->orWhere('jenis', 'IZIN-PULANG-CEPAT');
                } else {
                    $q->orWhere('jenis', $tabKey);
                }
            });
        };

        $izinQuery = $applyCommonFilter(IzinPengajuan::with(['karyawan.divisi', 'masterCuti', 'approver']));
        $applyTabFilter($izinQuery, $tab);

        $izin = $izinQuery
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $applyPendingBase = function () use ($karyawanId, $divisiId) {
            return IzinPengajuan::where('status', 'pending')
                ->when($karyawanId, fn ($qr) => $qr->where('karyawan_id', $karyawanId))
                ->when($divisiId, fn ($qr) => $qr->whereHas('karyawan', fn ($kq) => $kq->where('divisi_id', $divisiId)));
        };

        $tabCounts = [
            'semua' => $applyPendingBase()->count(),
            'izin' => $applyTabFilter($applyPendingBase(), 'izin')->count(),
            'sakit' => $applyTabFilter($applyPendingBase(), 'sakit')->count(),
            'cuti' => $applyTabFilter($applyPendingBase(), 'cuti')->count(),
            'pulang_cepat' => $applyTabFilter($applyPendingBase(), 'pulang_cepat')->count(),
        ];

        $karyawanList = Karyawan::where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $divisiList = Divisi::orderBy('nama_divisi')->get();
        $masterCutiList = MasterCuti::where('is_aktif', true)->orderBy('kategori')->orderBy('nama_cuti')->get();
        $stats = [
            'total' => IzinPengajuan::count(),
            'pending' => IzinPengajuan::where('status', 'pending')->count(),
            'disetujui' => IzinPengajuan::where('status', 'disetujui')->count(),
            'tanpa_surat' => IzinPengajuan::where('ada_surat_dokter', false)
                ->where(function ($q) {
                    $q->whereHas('masterCuti', fn ($mc) => $mc->whereIn('kategori', ['izin', 'sakit']))
                      ->orWhereIn('jenis', ['izin', 'sakit']);
                })->count(),
        ];

        return view('operasional.izin.index', compact('izin', 'karyawanList', 'divisiList', 'masterCutiList', 'stats', 'status', 'karyawanId', 'divisiId', 'tab', 'tabCounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'master_cuti_id' => ['required', 'exists:master_cuti,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'durasi_tipe' => ['required', 'in:penuh,setengah_hari'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $karyawan = Karyawan::with('divisi')->findOrFail($data['karyawan_id']);
        $masterCuti = MasterCuti::findOrFail($data['master_cuti_id']);
        $warnings = [];
        $isHariLarangan = false;
        $isBentrokSedivisi = false;
        $isTelatPengajuan = false;

        // 0. Cek batas pengajuan H-N (default H-1)
        $batasHari = Policy::int('izin_batas_pengajuan_hari', 1);
        if ($batasHari > 0) {
            $selisihHari = Carbon::today()->diffInDays(Carbon::parse($data['tanggal_mulai']), false);
            if ($selisihHari < $batasHari) {
                $isTelatPengajuan = true;
                $warnings[] = "Pengajuan kurang dari batas H-{$batasHari}";
            }
        }

        // 1. Cek Hari Larangan Izin SOP
        $laranganList = HariLaranganIzin::where('is_aktif', true)->get();
        $period = CarbonPeriod::create($data['tanggal_mulai'], $data['tanggal_selesai']);
        foreach ($period as $tgl) {
            foreach ($laranganList as $rule) {
                $match = ($rule->tipe_aturan === 'hari_mingguan' && (int) $tgl->dayOfWeekIso === (int) $rule->hari_ke)
                    || ($rule->tipe_aturan === 'tanggal_kembar' && $tgl->day === $tgl->month)
                    || ($rule->tipe_aturan === 'tanggal_khusus' && $rule->tanggal_khusus && $tgl->isSameDay($rule->tanggal_khusus));

                if ($match) {
                    $isHariLarangan = true;
                    $warnings[] = "Tanggal {$tgl->format('d/m/Y')} termasuk {$rule->nama_aturan} ({$rule->berlaku_untuk})";
                }
            }
        }

        // 2. Cek bentrok libur teman sedivisi & syarat surat dokter (berdasarkan MasterCuti aktif)
        $cekBentrok = $masterCuti->is_aktif ? (bool) $masterCuti->cek_bentrok_sedivisi : false;
        if ($masterCuti->wajib_surat_dokter && !$request->boolean('ada_surat_dokter')) {
            $warnings[] = "Kategori {$masterCuti->nama_cuti} wajib melampirkan surat dokter";
        }
        if ($cekBentrok && $karyawan->divisi_id) {
            $bentrok = IzinPengajuan::with('karyawan')
                ->where('status', 'disetujui')
                ->where('karyawan_id', '!=', $karyawan->id)
                ->whereHas('karyawan', fn ($q) => $q->where('divisi_id', $karyawan->divisi_id))
                ->whereDate('tanggal_mulai', '<=', $data['tanggal_selesai'])
                ->whereDate('tanggal_selesai', '>=', $data['tanggal_mulai'])
                ->first();
            if ($bentrok) {
                $isBentrokSedivisi = true;
                $warnings[] = "Bentrok jadwal sedivisi dengan {$bentrok->karyawan->nama_lengkap} ({$bentrok->tanggal_mulai->format('d/m')}–{$bentrok->tanggal_selesai->format('d/m')})";
            }
        }

        IzinPengajuan::create([
            'karyawan_id' => $data['karyawan_id'],
            'master_cuti_id' => $masterCuti->id,
            'jenis' => $masterCuti->kode_cuti,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'durasi_tipe' => $data['durasi_tipe'],
            'ada_surat_dokter' => $request->boolean('ada_surat_dokter'),
            'is_hari_larangan' => $isHariLarangan,
            'is_bentrok_sedivisi' => $isBentrokSedivisi,
            'is_telat_pengajuan' => $isTelatPengajuan,
            'alasan' => $data['alasan'] ?? null,
            'peringatan_sop' => $warnings ? implode(' | ', array_unique($warnings)) : null,
        ]);

        return back()->with('success', 'Pengajuan izin/cuti berhasil dibuat.');
    }

    public function approve(IzinPengajuan $izin)
    {
        $izin->load(['masterCuti', 'karyawan']);
        $izin->update([
            'status' => 'disetujui',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $kategori = $izin->masterCuti?->kategori ?? 'izin';
        $period = CarbonPeriod::create($izin->tanggal_mulai, $izin->tanggal_selesai);

        if ($kategori === 'pulang_cepat' || $izin->jenis === 'IZIN-PULANG-CEPAT') {
            Presensi::where('karyawan_id', $izin->karyawan_id)
                ->whereBetween('tanggal', [$izin->tanggal_mulai->toDateString(), $izin->tanggal_selesai->toDateString()])
                ->where('is_pulang_cepat_tanpa_izin', true)
                ->update(['is_pulang_cepat_tanpa_izin' => false]);
        } elseif (in_array($kategori, ['izin', 'sakit', 'cuti'], true)) {
            $ket = ($izin->masterCuti?->nama_cuti ?? ucfirst($kategori)) . ($izin->alasan ? ' — ' . $izin->alasan : '');
            foreach ($period as $d) {
                if ($izin->karyawan && WorkScheduleResolver::resolveFor($izin->karyawan, $d)['is_libur']) {
                    continue;
                }
                Presensi::updateOrCreate(
                    ['karyawan_id' => $izin->karyawan_id, 'tanggal' => $d->toDateString()],
                    [
                        'status' => $kategori,
                        'menit_telat' => 0,
                        'menit_lembur' => 0,
                        'is_pulang_cepat_tanpa_izin' => false,
                        'keterangan' => $ket,
                    ]
                );
            }
        }

        return back()->with('success', 'Pengajuan disetujui & presensi disinkronkan.');
    }

    public function reject(IzinPengajuan $izin)
    {
        $izin->update([
            'status' => 'ditolak',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);
        return back()->with('success', 'Pengajuan ditolak.');
    }

    public function cancel(IzinPengajuan $izin)
    {
        $izin->update([
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
        ]);
        return back()->with('success', 'Persetujuan dibatalkan, status dikembalikan ke Pending.');
    }

    public function destroy(IzinPengajuan $izin)
    {
        $izin->delete();
        return back()->with('success', 'Pengajuan berhasil dihapus.');
    }
}
