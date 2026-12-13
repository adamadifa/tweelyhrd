<?php

namespace App\Http\Controllers;

use App\Models\AturanKeterlambatan;
use App\Models\AturanKompensasi;
use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\IzinPengajuan;
use App\Models\Karyawan;
use App\Models\MasterPelanggaran;
use App\Models\NegativePoint;
use App\Models\PengaturanPerusahaan;
use App\Models\Presensi;
use App\Models\WarehouseDenda;
use App\Models\WarehouseDendaItem;
use App\Support\HostScheduleAutoDetector;
use App\Support\Policy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NegativePointController extends Controller
{
    private const AUTO_SOURCES = ['otomatis_telat', 'otomatis_izin', 'jadwal_kosong', 'otomatis_pulang_cepat'];

    private function nilaiPerPoin(): int
    {
        return (int) (PengaturanPerusahaan::first()?->nilai_per_poin ?? 5000);
    }

    public function index(Request $request)
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));
        $karyawanId = $request->query('karyawan_id', '');
        $sumber = $request->query('sumber', '');

        $poinList = NegativePoint::with(['karyawan.divisi', 'masterPelanggaran'])
            ->where('periode_bulan', $bulan)
            ->when($karyawanId, fn ($q) => $q->where('karyawan_id', $karyawanId))
            ->when($sumber, fn ($q) => $q->where('sumber', $sumber))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $warehouseDenda = WarehouseDenda::with('items.karyawan')
            ->where('periode_bulan', $bulan)
            ->orderByDesc('tanggal_temuan')
            ->get();

        $karyawanList = Karyawan::with('divisi')->where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $pelanggaranList = MasterPelanggaran::where('is_aktif', true)->orderBy('kode')->get();
        $whRule = AturanKompensasi::where('kode', 'DENDA-WHS')->where('is_aktif', true)->first();

        $baseQuery = NegativePoint::where('periode_bulan', $bulan);
        $stats = [
            'total_poin' => (clone $baseQuery)->sum('poin'),
            'total_rupiah' => (clone $baseQuery)->sum('nilai_rupiah'),
            'poin_manual' => (clone $baseQuery)->where('sumber', 'manual')->sum('poin'),
            'poin_otomatis' => (clone $baseQuery)->where('sumber', '!=', 'manual')->sum('poin'),
            'total_wh' => $warehouseDenda->sum('total_denda'),
        ];

        $nilaiPerPoin = $this->nilaiPerPoin();

        return view('operasional.poin.index', compact(
            'poinList',
            'warehouseDenda',
            'karyawanList',
            'pelanggaranList',
            'whRule',
            'stats',
            'bulan',
            'karyawanId',
            'sumber',
            'nilaiPerPoin'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'master_pelanggaran_id' => ['nullable', 'exists:master_pelanggaran,id'],
            'tanggal' => ['required', 'date'],
            'poin' => ['required', 'integer', 'min:1', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:250'],
        ]);

        $nilaiPerPoin = $this->nilaiPerPoin();
        $tgl = Carbon::parse($data['tanggal']);

        NegativePoint::create([
            'karyawan_id' => $data['karyawan_id'],
            'master_pelanggaran_id' => $data['master_pelanggaran_id'] ?? null,
            'tanggal' => $tgl->toDateString(),
            'periode_bulan' => $tgl->format('Y-m'),
            'poin' => $data['poin'],
            'nilai_rupiah' => $data['poin'] * $nilaiPerPoin,
            'sumber' => 'manual',
            'keterangan' => $data['keterangan'] ?? null,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Poin pelanggaran berhasil dicatat.');
    }

    public function generateBulanan(Request $request)
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
        ]);
        $bulan = $data['bulan'];
        $start = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        HostScheduleAutoDetector::syncExpired();
        $nilaiPerPoin = $this->nilaiPerPoin();

        $pelanggaranMap = MasterPelanggaran::where('is_aktif', true)->get()->keyBy('kode');
        $aturanTelat = AturanKeterlambatan::where('is_aktif', true)->orderBy('menit_min')->get();

        $countTelat = 0;
        $countPulangCepat = 0;
        $countIzin = 0;
        $countKosong = 0;

        DB::transaction(function () use ($bulan, $start, $end, $nilaiPerPoin, $pelanggaranMap, $aturanTelat, &$countTelat, &$countPulangCepat, &$countIzin, &$countKosong) {
            // Reset hasil generate otomatis sebelumnya untuk periode bulan ini
            NegativePoint::where('periode_bulan', $bulan)
                ->whereIn('sumber', self::AUTO_SOURCES)
                ->delete();

            // 1. Engine Akumulasi Keterlambatan Bulanan (Staff Kantor dari Presensi; Host Live dari HostLiveSession; CC ikut Policy)
            $ccKenaTelat = Policy::enabled('cc_kena_poin_telat', false);
            $hostKenaTelat = Policy::enabled('host_kena_poin_telat', true);

            $telatPerKaryawan = Presensi::with('karyawan')
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where('menit_telat', '>', 0)
                ->selectRaw('karyawan_id, SUM(menit_telat) as total_menit')
                ->groupBy('karyawan_id')
                ->get();

            foreach ($telatPerKaryawan as $row) {
                $kar = $row->karyawan;
                if (!$kar || $kar->isHostLive()) {
                    continue;
                }
                if ($kar->isContentCreator() && !$ccKenaTelat) {
                    continue;
                }
                $totalMenit = (int) $row->total_menit;
                $poin = $this->hitungPoinTelat($totalMenit, $kar->kategori_kerja, $aturanTelat);
                if ($poin > 0) {
                    NegativePoint::create([
                        'karyawan_id' => $kar->id,
                        'tanggal' => $end->toDateString(),
                        'periode_bulan' => $bulan,
                        'poin' => $poin,
                        'nilai_rupiah' => $poin * $nilaiPerPoin,
                        'sumber' => 'otomatis_telat',
                        'keterangan' => "Akumulasi telat {$bulan}: {$totalMenit} menit",
                        'created_by' => Auth::id(),
                    ]);
                    $countTelat++;
                }
            }

            if ($hostKenaTelat) {
                $telatHost = HostLiveSession::with('karyawan')
                    ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                    ->where('menit_telat', '>', 0)
                    ->selectRaw('karyawan_id, SUM(menit_telat) as total_menit')
                    ->groupBy('karyawan_id')
                    ->get();

                foreach ($telatHost as $row) {
                    $kar = $row->karyawan;
                    if (!$kar) {
                        continue;
                    }
                    $totalMenit = (int) $row->total_menit;
                    $poin = $this->hitungPoinTelat($totalMenit, 'host_live', $aturanTelat);
                    if ($poin > 0) {
                        NegativePoint::create([
                            'karyawan_id' => $kar->id,
                            'tanggal' => $end->toDateString(),
                            'periode_bulan' => $bulan,
                            'poin' => $poin,
                            'nilai_rupiah' => $poin * $nilaiPerPoin,
                            'sumber' => 'otomatis_telat',
                            'keterangan' => "Akumulasi telat Host Live {$bulan}: {$totalMenit} menit",
                            'created_by' => Auth::id(),
                        ]);
                        $countTelat++;
                    }
                }
            }

            // 1b. Engine Pulang Cepat Tanpa Format Ketidakhadiran (A3)
            $poinPulangCepat = Policy::int('poin_pulang_cepat_tanpa_izin', 1);
            $rulePulangCepat = $pelanggaranMap->get('PULANG-CEPAT');
            if ($poinPulangCepat > 0) {
                $pulangCepatList = Presensi::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                    ->where('is_pulang_cepat_tanpa_izin', true)
                    ->get();

                foreach ($pulangCepatList as $pc) {
                    NegativePoint::create([
                        'karyawan_id' => $pc->karyawan_id,
                        'master_pelanggaran_id' => $rulePulangCepat?->id,
                        'tanggal' => $pc->tanggal->toDateString(),
                        'periode_bulan' => $bulan,
                        'poin' => $poinPulangCepat,
                        'nilai_rupiah' => $poinPulangCepat * $nilaiPerPoin,
                        'sumber' => 'otomatis_pulang_cepat',
                        'referensi_id' => $pc->id,
                        'keterangan' => 'Pulang cepat tanpa format ketidakhadiran (' . $pc->tanggal->format('d/m/Y') . ')',
                        'created_by' => Auth::id(),
                    ]);
                    $countPulangCepat++;
                }
            }

            // 2. Engine Izin / Sakit: Poin hanya aktif jika di hari larangan/event atau bentrok sedivisi (D3, D4, D6)
            $izinList = IzinPengajuan::with('masterCuti')
                ->where('status', 'disetujui')
                ->where(function ($q) {
                    $q->where('is_hari_larangan', true)
                      ->orWhere('is_bentrok_sedivisi', true);
                })
                ->whereBetween('tanggal_mulai', [$start->toDateString(), $end->toDateString()])
                ->get();

            $rule1D = $pelanggaranMap->get('IZIN-NO-DOC-1D');
            $ruleHalf = $pelanggaranMap->get('IZIN-NO-DOC-HALF');

            foreach ($izinList as $iz) {
                $kat = $iz->masterCuti?->kategori ?? (in_array($iz->jenis, ['izin', 'sakit'], true) ? $iz->jenis : null);
                if (!in_array($kat, ['izin', 'sakit'], true)) {
                    continue;
                }
                if ($kat === 'sakit' && $iz->ada_surat_dokter) {
                    continue;
                }

                $isHalf = $iz->durasi_tipe === 'setengah_hari';
                $rule = $isHalf ? $ruleHalf : $rule1D;
                if (!$rule) {
                    continue;
                }

                $hari = $isHalf ? 1 : max(1, $iz->tanggal_mulai->diffInDays($iz->tanggal_selesai) + 1);
                $poin = $rule->poin_default * $hari;

                $sebab = [];
                if ($iz->is_hari_larangan) {
                    $sebab[] = 'hari larangan/event';
                }
                if ($iz->is_bentrok_sedivisi) {
                    $sebab[] = 'bentrok sedivisi';
                }

                NegativePoint::create([
                    'karyawan_id' => $iz->karyawan_id,
                    'master_pelanggaran_id' => $rule->id,
                    'tanggal' => $iz->tanggal_mulai->toDateString(),
                    'periode_bulan' => $bulan,
                    'poin' => $poin,
                    'nilai_rupiah' => $poin * $nilaiPerPoin,
                    'sumber' => 'otomatis_izin',
                    'referensi_id' => $iz->id,
                    'keterangan' => ($iz->masterCuti?->nama_cuti ?? $iz->jenis) . ' di ' . implode(' & ', $sebab) . " ({$hari}x)",
                    'created_by' => Auth::id(),
                ]);
                $countIzin++;
            }

            // 3. Engine Jadwal Host Kosong & Backup Non-Host (SOP: semua host aktif kena, atau host lain jika dibackup kantor/freelancer)
            $ruleKosong = $pelanggaranMap->get('JADWAL-KOSONG') ?? $pelanggaranMap->get('HOST-NO-BACKUP');
            if ($ruleKosong) {
                $kosongList = HostSchedule::with('shift')
                    ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                    ->where(function ($qr) {
                        $qr->where('status', 'kosong')
                           ->orWhereIn('backup_tipe', ['staff_kantor', 'freelancer']);
                    })
                    ->get();

                if ($kosongList->isNotEmpty()) {
                    $allActiveHosts = Karyawan::whereIn('kategori_kerja', Karyawan::hostLiveCodes())
                        ->where('is_aktif', true)
                        ->get();

                    foreach ($kosongList as $hs) {
                        $isKosong = $hs->status === 'kosong';
                        $targets = $isKosong
                            ? $allActiveHosts
                            : $allActiveHosts->where('id', '!=', $hs->karyawan_id);

                        $ket = $isKosong
                            ? 'Jadwal host kosong Shift ' . ($hs->shift?->shift_ke ?? '-') . ' (' . strtoupper($hs->platform) . ')'
                            : 'Jadwal Shift ' . ($hs->shift?->shift_ke ?? '-') . ' (' . strtoupper($hs->platform) . ') dibackup ' . str_replace('_', ' ', $hs->backup_tipe);

                        foreach ($targets as $targetHost) {
                            NegativePoint::create([
                                'karyawan_id' => $targetHost->id,
                                'master_pelanggaran_id' => $ruleKosong->id,
                                'tanggal' => $hs->tanggal->toDateString(),
                                'periode_bulan' => $bulan,
                                'poin' => $ruleKosong->poin_default,
                                'nilai_rupiah' => $ruleKosong->poin_default * $nilaiPerPoin,
                                'sumber' => 'jadwal_kosong',
                                'referensi_id' => $hs->id,
                                'keterangan' => $ket,
                                'created_by' => Auth::id(),
                            ]);
                            $countKosong++;
                        }
                    }
                }
            }
        });

        return back()->with('success', "Generate poin {$bulan} selesai: {$countTelat} telat, {$countPulangCepat} pulang cepat, {$countIzin} izin larangan/bentrok, {$countKosong} jadwal kosong.");
    }

    public function resetGenerate(Request $request)
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
        ]);

        $deleted = NegativePoint::where('periode_bulan', $data['bulan'])
            ->whereIn('sumber', self::AUTO_SOURCES)
            ->delete();

        return back()->with('success', "Berhasil mereset {$deleted} catatan poin hasil generate pada periode {$data['bulan']} (input manual tetap tersimpan).");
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

    public function storeWarehouseDenda(Request $request)
    {
        $data = $request->validate([
            'tanggal_temuan' => ['required', 'date'],
            'jumlah_temuan' => ['required', 'integer', 'min:1', 'max:500'],
            'karyawan_ids' => ['required', 'array', 'min:1'],
            'karyawan_ids.*' => ['exists:karyawan,id'],
            'keterangan' => ['nullable', 'string', 'max:250'],
        ]);

        $whRule = AturanKompensasi::where('kode', 'DENDA-WHS')->where('is_aktif', true)->first();
        if (!$whRule) {
            return back()->with('error', 'Aturan DENDA-WHS sedang nonaktif di Pengaturan Aturan SOP.');
        }

        $toleransi = (int) $whRule->toleransi;
        $dendaPerTemuan = (int) $whRule->nominal;
        $kenaDenda = max(0, (int) $data['jumlah_temuan'] - $toleransi);
        $totalDenda = $kenaDenda * $dendaPerTemuan;
        $anggotaCount = count($data['karyawan_ids']);
        $perOrang = $anggotaCount > 0 ? (int) round($totalDenda / $anggotaCount) : 0;
        $tgl = Carbon::parse($data['tanggal_temuan']);

        DB::transaction(function () use ($data, $tgl, $toleransi, $dendaPerTemuan, $anggotaCount, $totalDenda, $perOrang) {
            $denda = WarehouseDenda::create([
                'periode_bulan' => $tgl->format('Y-m'),
                'tanggal_temuan' => $tgl->toDateString(),
                'jumlah_temuan' => $data['jumlah_temuan'],
                'toleransi' => $toleransi,
                'denda_per_temuan' => $dendaPerTemuan,
                'jumlah_anggota' => $anggotaCount,
                'total_denda' => $totalDenda,
                'denda_per_orang' => $perOrang,
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($data['karyawan_ids'] as $karId) {
                WarehouseDendaItem::create([
                    'warehouse_denda_id' => $denda->id,
                    'karyawan_id' => $karId,
                    'nominal_potongan' => $perOrang,
                ]);
            }
        });

        return back()->with('success', 'Denda kolektif Tim Warehouse berhasil dihitung & disimpan.');
    }

    public function destroy(NegativePoint $poin)
    {
        $poin->delete();
        return back()->with('success', 'Data poin pelanggaran dihapus.');
    }

    public function destroyWarehouse(WarehouseDenda $denda)
    {
        $denda->delete();
        return back()->with('success', 'Data denda warehouse dihapus.');
    }
}
