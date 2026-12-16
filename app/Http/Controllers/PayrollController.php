<?php

namespace App\Http\Controllers;

use App\Models\AturanKompensasi;
use App\Models\GajiKaryawan;
use App\Models\GajiKaryawanTunjangan;
use App\Models\HostLiveReport;
use App\Models\HostLiveSession;
use App\Models\IzinPengajuan;
use App\Models\Karyawan;
use App\Models\KategoriSop;
use App\Models\KontenGaRecord;
use App\Models\KpiPenilaian;
use App\Models\MasterTunjangan;
use App\Models\NegativePoint;
use App\Models\PayrollPeriod;
use App\Models\PengaturanPerusahaan;
use App\Models\Pinjaman;
use App\Models\PinjamanCicilan;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Models\SlipGajiItem;
use App\Models\WarehouseDendaItem;
use App\Support\CcWeeklyCalculator;
use App\Support\Money;
use App\Support\Policy;
use App\Support\StaffAlphaResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        return view('payroll.index', $this->buildPayrollIndexData($request));
    }

    public function cetakRekap(Request $request)
    {
        $data = $this->buildPayrollIndexData($request);
        $data['setting'] = PengaturanPerusahaan::first();

        return view('payroll.cetak', $data);
    }

    public function cetakSlipMassal(Request $request)
    {
        $data = $this->buildPayrollIndexData($request);
        $kategori = (string) $request->query('kategori', '');
        $slips = $data['slips']->when($kategori !== '', function ($col) use ($kategori) {
            return match ($kategori) {
                'manajemen' => $col->filter(fn ($s) => $s->karyawan && !$s->karyawan->isContentCreator() && !$s->karyawan->isHostLive())->values(),
                'cc' => $col->filter(fn ($s) => $s->karyawan?->isContentCreator())->values(),
                'host' => $col->filter(fn ($s) => $s->karyawan?->isHostLive())->values(),
                default => $col,
            };
        });

        return view('payroll.cetak_slip_massal', [
            'slips' => $slips,
            'bulan' => $data['bulan'],
            'mode' => $data['mode'],
            'kategori' => $kategori,
            'period' => $data['period'],
            'setting' => PengaturanPerusahaan::first(),
        ]);
    }

    private function buildPayrollIndexData(Request $request): array
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));
        $tab = $request->query('tab', 'slip');
        $mode = $request->query('mode', '');

        $period = PayrollPeriod::where('kode_periode', $bulan)->first();

        $slips = $period
            ? SlipGaji::with(['karyawan.divisi', 'karyawan.jabatan', 'items'])
                ->where('payroll_period_id', $period->id)
                ->when($mode, fn ($q) => $q->where('mode_gaji', $mode))
                ->orderBy('mode_gaji')
                ->get()
            : collect();

        $gajiMaster = GajiKaryawan::with(['karyawan.divisi', 'karyawan.jabatan'])
            ->get()
            ->keyBy('karyawan_id');

        $karyawanList = Karyawan::with(['divisi', 'jabatan'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        $stats = [
            'total_slip' => $slips->count(),
            'total_pendapatan' => $slips->sum(fn ($s) => $s->gaji_pokok + $s->tunjangan + $s->total_pendapatan_lain),
            'total_potongan' => $slips->sum('total_potongan'),
            'total_bersih' => $slips->sum('gaji_bersih'),
        ];

        $kategoriMap = KategoriSop::all()->keyBy('kode');
        $modePembagi = Policy::get('payroll_mode_pembagi', 'dinamis_tanpa_minggu');
        $masterTunjangan = MasterTunjangan::orderBy('id')->get();
        $gajiTunjanganMap = GajiKaryawanTunjangan::with('masterTunjangan')->get()->groupBy('karyawan_id');

        $categoryTables = collect([
            $this->buildCategoryTable('manajemen', 'Manajemen / Staff Kantor', 'Bulanan', $slips->filter(fn ($s) => $s->karyawan && !$s->karyawan->isContentCreator() && !$s->karyawan->isHostLive())->values(), true),
            $this->buildCategoryTable('cc', 'Content Creator', 'Bulanan + Target Mingguan', $slips->filter(fn ($s) => $s->karyawan?->isContentCreator())->values(), true),
            $this->buildCategoryTable('host', 'Host Live', 'Per Shift Live', $slips->filter(fn ($s) => $s->karyawan?->isHostLive())->values(), false),
        ]);

        return compact(
            'bulan',
            'tab',
            'mode',
            'period',
            'slips',
            'categoryTables',
            'gajiMaster',
            'karyawanList',
            'stats',
            'kategoriMap',
            'modePembagi',
            'masterTunjangan',
            'gajiTunjanganMap'
        );
    }

    private function buildCategoryTable(string $key, string $title, string $badge, \Illuminate\Support\Collection $slips, bool $includeGp): array
    {
        $pendapatanCols = [];
        $potonganCols = [
            'POT-PINJ' => 'Cicilan Pinjaman / Kasbon',
        ];

        foreach ($slips as $s) {
            foreach ($s->items as $it) {
                $kode = $it->kode ?: $it->nama_item;
                if ($it->tipe === 'pendapatan') {
                    $pendapatanCols[$kode] = $it->nama_item;
                } elseif ($it->tipe === 'potongan') {
                    $potonganCols[$kode] = $it->nama_item;
                }
            }
        }

        return [
            'key' => $key,
            'title' => $title,
            'badge' => $badge,
            'slips' => $slips,
            'include_gp' => $includeGp,
            'pendapatan_cols' => $pendapatanCols,
            'potongan_cols' => $potonganCols,
        ];
    }

    public function storeGajiKaryawan(Request $request)
    {
        Money::cleanRequest($request, ['gaji_pokok', 'tunjangan']);
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'gaji_pokok' => ['required', 'integer', 'min:0'],
            'pembagi_harian' => ['nullable', 'integer', 'min:1', 'max:31'],
            'tunjangan' => ['nullable', 'array'],
            'tunjangan.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $tunjanganInput = $data['tunjangan'] ?? [];
        $masterTunj = MasterTunjangan::all()->keyBy('id');
        $tunjJab = 0;
        $tunjLain = 0;

        foreach ($tunjanganInput as $mtId => $nom) {
            $nomInt = max(0, (int) $nom);
            $mt = $masterTunj->get((int) $mtId);
            if (!$mt) {
                continue;
            }
            GajiKaryawanTunjangan::updateOrCreate(
                ['karyawan_id' => $data['karyawan_id'], 'master_tunjangan_id' => $mt->id],
                ['nominal' => $nomInt]
            );
            if ($mt->kode === 'TUNJ-JAB') {
                $tunjJab = $nomInt;
            } else {
                $tunjLain += $nomInt;
            }
        }

        GajiKaryawan::updateOrCreate(
            ['karyawan_id' => $data['karyawan_id']],
            [
                'gaji_pokok' => $data['gaji_pokok'],
                'tunjangan_jabatan' => $tunjJab,
                'tunjangan_lain' => $tunjLain,
                'pembagi_harian' => $data['pembagi_harian'] ?? 26,
                'is_aktif' => true,
            ]
        );

        return redirect()->route('payroll.index', ['tab' => 'master'])->with('success', 'Master gaji & tunjangan karyawan disimpan.');
    }

    public function storeMasterTunjangan(Request $request)
    {
        Money::cleanRequest($request, ['nominal_default']);
        $kode = strtoupper(trim((string) $request->input('kode')));
        $request->merge(['kode' => $kode]);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:master_tunjangan,kode'],
            'nama_tunjangan' => ['required', 'string', 'max:100'],
            'nominal_default' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);
        $data['nominal_default'] = $data['nominal_default'] ?? 0;
        $data['is_aktif'] = true;

        MasterTunjangan::create($data);
        return redirect()->route('payroll.index', ['tab' => 'master'])->with('success', 'Jenis tunjangan berhasil ditambahkan.');
    }

    public function updateMasterTunjangan(Request $request, MasterTunjangan $tunjangan)
    {
        Money::cleanRequest($request, ['nominal_default']);
        $kode = strtoupper(trim((string) $request->input('kode')));
        $request->merge(['kode' => $kode]);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:master_tunjangan,kode,' . $tunjangan->id],
            'nama_tunjangan' => ['required', 'string', 'max:100'],
            'nominal_default' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);
        $data['nominal_default'] = $data['nominal_default'] ?? 0;

        $tunjangan->update($data);
        return redirect()->route('payroll.index', ['tab' => 'master'])->with('success', 'Jenis tunjangan diperbarui.');
    }

    public function destroyMasterTunjangan(MasterTunjangan $tunjangan)
    {
        if ($tunjangan->gajiKaryawanTunjangan()->where('nominal', '>', 0)->exists()) {
            return redirect()->route('payroll.index', ['tab' => 'master'])->with('error', 'Jenis tunjangan masih dipakai pada data gaji karyawan.');
        }

        $tunjangan->delete();
        return redirect()->route('payroll.index', ['tab' => 'master'])->with('success', 'Jenis tunjangan dihapus.');
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
        ]);
        $bulan = $data['bulan'];
        $start = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $existingPeriod = PayrollPeriod::where('kode_periode', $bulan)->first();
        if ($existingPeriod && $existingPeriod->status === 'final') {
            return back()->with('error', "Periode {$bulan} sudah berstatus FINAL dan dikunci.");
        }

        DB::transaction(function () use ($bulan, $start, $end) {
            $period = PayrollPeriod::updateOrCreate(
                ['kode_periode' => $bulan],
                [
                    'nama_periode' => $start->translatedFormat('F Y'),
                    'tanggal_mulai' => $start->toDateString(),
                    'tanggal_selesai' => $end->toDateString(),
                    'status' => 'draft',
                    'created_by' => Auth::id(),
                ]
            );

            $karyawanList = Karyawan::where('is_aktif', true)->get();
            $gajiMap = GajiKaryawan::where('is_aktif', true)->get()->keyBy('karyawan_id');

            // Hitung hari kerja riil bulan (total hari - hari libur mingguan) sesuai Policy
            $modePembagi = Policy::get('payroll_mode_pembagi', 'dinamis_tanpa_minggu');
            $hariLiburMingguan = Policy::int('hari_libur_mingguan', 7);
            $hariKerjaRiil = 0;
            foreach (CarbonPeriod::create($start, $end) as $dt) {
                if ((int) $dt->dayOfWeekIso !== $hariLiburMingguan) {
                    $hariKerjaRiil++;
                }
            }
            $hariKerjaRiil = max(1, $hariKerjaRiil);
            $basisPotonganMode = Policy::get('payroll_basis_potongan', 'total_penghasilan');
            $batasSakitBebas = Policy::int('izin_sakit_surat_bebas_potong', 2);
            $ccEval = CcWeeklyCalculator::evaluateMonth(
                $start->copy()->startOfDay(),
                $end->copy()->endOfDay(),
                $karyawanList->filter->isContentCreator()->pluck('id')
            );
            $ccTargetMinggu = $ccEval['target_minggu'];
            $missingStaffAlpha = Policy::get('payroll_auto_alpha_staff', true)
                ? StaffAlphaResolver::missingWorkdays($karyawanList->filter->isStaffReguler(), $start, $end)
                : [];

            foreach ($karyawanList as $kar) {
                $existingSlip = SlipGaji::where('payroll_period_id', $period->id)
                    ->where('karyawan_id', $kar->id)
                    ->first();

                if ($existingSlip && $existingSlip->status === 'final') {
                    continue;
                }

                if ($kar->isStaffReguler() && !empty($missingStaffAlpha[$kar->id])) {
                    foreach ($missingStaffAlpha[$kar->id] as $tglStr => $info) {
                        Presensi::firstOrCreate(
                            [
                                'karyawan_id' => $kar->id,
                                'tanggal' => $tglStr,
                            ],
                            [
                                'status' => 'alpha',
                                'jam_kerja_id' => $info['jam_kerja_id'],
                                'menit_telat' => 0,
                                'menit_lembur' => 0,
                                'keterangan' => 'Alpha otomatis (generate gaji)',
                            ]
                        );
                    }
                }

                $items = [];
                $isHost = $kar->isHostLive();
                $modeGaji = $isHost ? 'per_shift_host' : 'bulanan';

                $gajiPokok = 0;
                $tunjangan = 0;
                $pendapatanLain = 0;
                $potonganTotal = 0;

                if ($isHost) {
                    // Mode Host Live: akumulasi upah per sesi dari host_live_sessions
                    $sessions = HostLiveSession::where('karyawan_id', $kar->id)
                        ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                        ->get();

                    $byPlatform = $sessions->groupBy('platform');
                    foreach ($byPlatform as $platform => $rows) {
                        $sub = (int) $rows->sum('upah_terhitung');
                        $gajiPokok += $sub;
                        $items[] = [
                            'tipe' => 'pendapatan',
                            'kode' => 'HOST-' . strtoupper($platform),
                            'nama_item' => 'Upah Sesi Live ' . ucfirst($platform),
                            'qty' => $rows->count(),
                            'nominal_satuan' => $rows->count() > 0 ? (int) round($sub / $rows->count()) : 0,
                            'subtotal' => $sub,
                            'keterangan' => "{$rows->count()} sesi live",
                        ];
                    }
                } else {
                    // Mode Bulanan: Staff Kantor & Content Creator
                    $gk = $gajiMap->get($kar->id);
                    $gajiPokok = (int) ($gk?->gaji_pokok ?? 0);

                    $tunjDinamis = GajiKaryawanTunjangan::with('masterTunjangan')
                        ->where('karyawan_id', $kar->id)
                        ->whereHas('masterTunjangan', fn ($q) => $q->where('is_aktif', true))
                        ->get();

                    if ($tunjDinamis->isNotEmpty()) {
                        foreach ($tunjDinamis as $td) {
                            $nom = (int) $td->nominal;
                            if ($nom > 0) {
                                $tunjangan += $nom;
                                $items[] = [
                                    'tipe' => 'pendapatan',
                                    'kode' => $td->masterTunjangan->kode,
                                    'nama_item' => $td->masterTunjangan->nama_tunjangan,
                                    'qty' => 1,
                                    'nominal_satuan' => $nom,
                                    'subtotal' => $nom,
                                    'keterangan' => null,
                                ];
                            }
                        }
                    } else {
                        $tunjJabatan = (int) ($gk?->tunjangan_jabatan ?? 0);
                        $tunjLain = (int) ($gk?->tunjangan_lain ?? 0);
                        $tunjangan = $tunjJabatan + $tunjLain;

                        if ($tunjJabatan > 0) {
                            $items[] = [
                                'tipe' => 'pendapatan',
                                'kode' => 'TUNJ-JAB',
                                'nama_item' => 'Tunjangan Jabatan',
                                'qty' => 1,
                                'nominal_satuan' => $tunjJabatan,
                                'subtotal' => $tunjJabatan,
                                'keterangan' => null,
                            ];
                        }
                        if ($tunjLain > 0) {
                            $items[] = [
                                'tipe' => 'pendapatan',
                                'kode' => 'TUNJ-LAIN',
                                'nama_item' => 'Tunjangan Lainnya',
                                'qty' => 1,
                                'nominal_satuan' => $tunjLain,
                                'subtotal' => $tunjLain,
                                'keterangan' => null,
                            ];
                        }
                    }

                    $pembagi = $modePembagi === 'dinamis_tanpa_minggu'
                        ? $hariKerjaRiil
                        : max(1, (int) ($gk?->pembagi_harian ?? 26));

                    $bonusNonHost = (int) KontenGaRecord::where('karyawan_id', $kar->id)
                        ->where('periode_bulan', $bulan)
                        ->where('status', 'disetujui')
                        ->sum('total_nominal');
                    $qtyLiveDasar = (float) HostLiveReport::where('karyawan_id', $kar->id)
                        ->where('status', 'disetujui')
                        ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                        ->sum('qty_efektif');
                    $ratePcsDasar = $qtyLiveDasar > 0
                        ? (int) (AturanKompensasi::where('kode', 'BONUS-JUAL-HOST')->where('is_aktif', true)->value('nominal') ?? 100)
                        : 0;
                    $insentifLiveDasar = $qtyLiveDasar > 0 ? (int) round($qtyLiveDasar * $ratePcsDasar) : 0;

                    $basisDasar = match ($basisPotonganMode) {
                        'total_pendapatan' => ($gajiPokok + $tunjangan + $bonusNonHost + $insentifLiveDasar),
                        'total_penghasilan' => ($gajiPokok + $tunjangan + $bonusNonHost),
                        default => $gajiPokok,
                    };
                    $tarifHarian = (int) round($basisDasar / $pembagi);

                    // Rekap Mingguan Content Creator (kurang hari potong, lebih hari tambah fee)
                    $subCcLebih = 0;
                    $ccKurang = 0;
                    if ($kar->isContentCreator() && $tarifHarian > 0) {
                        $ccRes = $ccEval['by_karyawan'][$kar->id] ?? ['mingguan' => [], 'total_kurang' => 0, 'total_lebih' => 0];
                        $hasAnyPresensi = collect($ccRes['mingguan'])->sum('hadir') > 0;
                        if ($hasAnyPresensi) {
                            $ccKurang = (int) $ccRes['total_kurang'];
                            $ccLebih = (int) $ccRes['total_lebih'];
                            if ($ccLebih > 0) {
                                $subCcLebih = $ccLebih * $tarifHarian;
                                $pendapatanLain += $subCcLebih;
                                $items[] = [
                                    'tipe' => 'pendapatan',
                                    'kode' => 'CC-LEBIH',
                                    'nama_item' => 'Fee Kelebihan Hari CC',
                                    'qty' => $ccLebih,
                                    'nominal_satuan' => $tarifHarian,
                                    'subtotal' => $subCcLebih,
                                    'keterangan' => "Lebih dari target {$ccTargetMinggu} hr/mgg",
                                ];
                            }
                        }
                    }

                    $basisPotongNominal = $basisPotonganMode === 'total_pendapatan'
                        ? ($basisDasar + $subCcLebih)
                        : $basisDasar;
                    $tarifHarianPotong = (int) round($basisPotongNominal / $pembagi);

                    if ($ccKurang > 0 && $tarifHarianPotong > 0) {
                        $subCcKurang = $ccKurang * $tarifHarianPotong;
                        $potonganTotal += $subCcKurang;
                        $items[] = [
                            'tipe' => 'potongan',
                            'kode' => 'POT-CC',
                            'nama_item' => 'Potongan Kurang Hari CC',
                            'qty' => $ccKurang,
                            'nominal_satuan' => $tarifHarianPotong,
                            'subtotal' => $subCcKurang,
                            'keterangan' => "Kurang dari target {$ccTargetMinggu} hr/mgg",
                        ];
                    }

                    // Engine Potongan Ketidakhadiran (Alpha + Izin potong + Sakit surat dokter > batas)
                    $alphaCount = Presensi::where('karyawan_id', $kar->id)
                        ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                        ->where('status', 'alpha')
                        ->count();

                    $izinPotongHari = 0.0;
                    $sakitSuratHari = 0.0;
                    $izinPotongList = IzinPengajuan::with('masterCuti')
                        ->where('karyawan_id', $kar->id)
                        ->where('status', 'disetujui')
                        ->whereBetween('tanggal_mulai', [$start->toDateString(), $end->toDateString()])
                        ->get();

                    foreach ($izinPotongList as $iz) {
                        $durasi = ($iz->durasi_tipe === 'setengah_hari')
                            ? 0.5
                            : max(1, $iz->tanggal_mulai->diffInDays($iz->tanggal_selesai) + 1);
                        $katIzin = $iz->masterCuti?->kategori ?? (in_array($iz->jenis, ['izin', 'sakit'], true) ? $iz->jenis : null);

                        if ($katIzin === 'sakit' && $iz->ada_surat_dokter) {
                            $sakitSuratHari += $durasi;
                        } elseif (($iz->masterCuti && $iz->masterCuti->potong_gaji) || ($katIzin === 'sakit' && !$iz->ada_surat_dokter)) {
                            $izinPotongHari += $durasi;
                        }
                    }

                    if ($sakitSuratHari > $batasSakitBebas) {
                        $izinPotongHari += ($sakitSuratHari - $batasSakitBebas);
                    }

                    $totalHariPotong = $alphaCount + $izinPotongHari;
                    if ($totalHariPotong > 0 && $tarifHarianPotong > 0) {
                        $subPotongAbsen = (int) round($totalHariPotong * $tarifHarianPotong);
                        $potonganTotal += $subPotongAbsen;
                        $items[] = [
                            'tipe' => 'potongan',
                            'kode' => 'POT-ABSEN',
                            'nama_item' => 'Potongan Ketidakhadiran',
                            'qty' => $totalHariPotong,
                            'nominal_satuan' => $tarifHarianPotong,
                            'subtotal' => $subPotongAbsen,
                            'keterangan' => "Alpha: {$alphaCount} hr, Izin/Sakit potong: {$izinPotongHari} hr (÷{$pembagi} hr)",
                        ];
                    }
                }

                // Potongan Negative Points bulan ini
                $npQuery = NegativePoint::where('karyawan_id', $kar->id)
                    ->where('periode_bulan', $bulan);
                $totalPoin = (int) (clone $npQuery)->sum('poin');
                $totalRpPoin = (int) (clone $npQuery)->sum('nilai_rupiah');
                if ($totalRpPoin > 0) {
                    $potonganTotal += $totalRpPoin;
                    $items[] = [
                        'tipe' => 'potongan',
                        'kode' => 'POT-POIN',
                        'nama_item' => 'Potongan Negative Point',
                        'qty' => $totalPoin,
                        'nominal_satuan' => $totalPoin > 0 ? (int) round($totalRpPoin / $totalPoin) : 0,
                        'subtotal' => $totalRpPoin,
                        'keterangan' => "{$totalPoin} poin pelanggaran/telat",
                    ];
                }

                // Potongan Denda Kolektif Tim Warehouse bulan ini
                $whPotong = (int) WarehouseDendaItem::where('karyawan_id', $kar->id)
                    ->whereHas('warehouseDenda', fn ($q) => $q->where('periode_bulan', $bulan))
                    ->sum('nominal_potongan');
                if ($whPotong > 0) {
                    $potonganTotal += $whPotong;
                    $items[] = [
                        'tipe' => 'potongan',
                        'kode' => 'POT-WH',
                        'nama_item' => 'Denda Kolektif Tim Warehouse',
                        'qty' => 1,
                        'nominal_satuan' => $whPotong,
                        'subtotal' => $whPotong,
                        'keterangan' => "Periode {$bulan}",
                    ];
                }

                // Otomatis generate potong gaji cicilan pinjaman bulan ini ke histori pembayaran
                PinjamanController::processPotongGaji($bulan, now()->toDateString(), $kar->id);

                // Potongan Cicilan Pinjaman bulan ini (sisa belum dibayar + yang sudah digenerate via potong_gaji)
                $cicilanBelumBayar = (int) PinjamanCicilan::where('periode_bulan', $bulan)
                    ->where('status', '!=', 'lunas')
                    ->whereHas('pinjaman', fn ($q) => $q->where('karyawan_id', $kar->id)->where('status', 'aktif'))
                    ->get()
                    ->sum(fn ($c) => max(0, (int) $c->nominal - (int) ($c->nominal_terbayar ?? 0)));
                $cicilanPotongGaji = (int) \App\Models\PinjamanPembayaran::where('sumber', 'potong_gaji')
                    ->where('periode_gaji', $bulan)
                    ->whereHas('pinjaman', fn ($q) => $q->where('karyawan_id', $kar->id))
                    ->sum('nominal');
                $cicilanBulan = $cicilanBelumBayar + $cicilanPotongGaji;
                if ($cicilanBulan > 0) {
                    $potonganTotal += $cicilanBulan;
                    $items[] = [
                        'tipe' => 'potongan',
                        'kode' => 'POT-PINJ',
                        'nama_item' => 'Cicilan Pinjaman / Kasbon',
                        'qty' => 1,
                        'nominal_satuan' => $cicilanBulan,
                        'subtotal' => $cicilanBulan,
                        'keterangan' => "Cicilan {$bulan}",
                    ];
                }

                $sisaPinjaman = (int) Pinjaman::where('karyawan_id', $kar->id)
                    ->where('status', 'aktif')
                    ->sum('sisa_pinjaman');

                // Integrasi Fase 3A: Insentif Penjualan Live (Rp/pcs) + Bonus Konten/FYP/Tip GA
                $qtyLive = (float) HostLiveReport::where('karyawan_id', $kar->id)
                    ->where('status', 'disetujui')
                    ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                    ->sum('qty_efektif');
                if ($qtyLive > 0) {
                    $ratePcs = (int) (AturanKompensasi::where('kode', 'BONUS-JUAL-HOST')->where('is_aktif', true)->value('nominal') ?? 100);
                    $insentifLive = (int) round($qtyLive * $ratePcs);
                    if ($insentifLive > 0) {
                        $pendapatanLain += $insentifLive;
                        $items[] = [
                            'tipe' => 'pendapatan',
                            'kode' => 'INS-LIVE',
                            'nama_item' => 'Insentif Penjualan Live',
                            'qty' => $qtyLive,
                            'nominal_satuan' => $ratePcs,
                            'subtotal' => $insentifLive,
                            'keterangan' => "{$qtyLive} pcs efektif",
                        ];
                    }
                }

                $kontenGaRows = KontenGaRecord::where('karyawan_id', $kar->id)
                    ->where('periode_bulan', $bulan)
                    ->where('status', 'disetujui')
                    ->get()
                    ->groupBy('jenis');

                $kontenMeta = [
                    'konten' => ['kode' => 'BNS-KONTEN', 'nama' => 'Bonus Konten'],
                    'bonus_fyp' => ['kode' => 'BNS-FYP', 'nama' => 'Bonus FYP (Views)'],
                    'bonus_likes' => ['kode' => 'BNS-LIKES', 'nama' => 'Bonus Likes (CC)'],
                    'tema_konten' => ['kode' => 'BNS-TEMA', 'nama' => 'Bonus Tema Konten'],
                    'tip_ga' => ['kode' => 'TIP-GA', 'nama' => 'Tip Giveaway'],
                ];

                foreach ($kontenGaRows as $jenisKey => $rowsJenis) {
                    $subJenis = (int) $rowsJenis->sum('total_nominal');
                    if ($subJenis <= 0) {
                        continue;
                    }
                    $qtyJenis = (int) $rowsJenis->sum('jumlah');
                    $meta = $kontenMeta[$jenisKey] ?? ['kode' => 'BNS-' . strtoupper($jenisKey), 'nama' => ucfirst(str_replace('_', ' ', $jenisKey))];
                    $pendapatanLain += $subJenis;
                    $items[] = [
                        'tipe' => 'pendapatan',
                        'kode' => $meta['kode'],
                        'nama_item' => $meta['nama'],
                        'qty' => max(1, $qtyJenis),
                        'nominal_satuan' => $qtyJenis > 0 ? (int) round($subJenis / $qtyJenis) : $subJenis,
                        'subtotal' => $subJenis,
                        'keterangan' => "{$rowsJenis->count()} record ({$bulan})",
                    ];
                }

                // Integrasi Fase 3B: Tarik Nilai KPI dari kpi_penilaian jika ada
                $kpiScore = KpiPenilaian::where('karyawan_id', $kar->id)
                    ->where('periode_bulan', $bulan)
                    ->value('skor_akhir');

                $penyesuaian = (int) ($existingSlip?->penyesuaian_nominal ?? 0);
                $gajiBersih = ($gajiPokok + $tunjangan + $pendapatanLain) - $potonganTotal + $penyesuaian;

                $slip = SlipGaji::updateOrCreate(
                    ['payroll_period_id' => $period->id, 'karyawan_id' => $kar->id],
                    [
                        'mode_gaji' => $modeGaji,
                        'gaji_pokok' => $gajiPokok,
                        'tunjangan' => $tunjangan,
                        'total_pendapatan_lain' => $pendapatanLain,
                        'total_potongan' => $potonganTotal,
                        'penyesuaian_nominal' => $penyesuaian,
                        'penyesuaian_alasan' => $existingSlip?->penyesuaian_alasan,
                        'gaji_bersih' => $gajiBersih,
                        'nilai_kpi' => $kpiScore ?? $existingSlip?->nilai_kpi,
                        'sisa_pinjaman' => $sisaPinjaman,
                        'catatan_evaluasi' => $existingSlip?->catatan_evaluasi,
                        'status' => 'draft',
                    ]
                );

                $slip->items()->delete();
                foreach ($items as $it) {
                    SlipGajiItem::create(array_merge($it, ['slip_gaji_id' => $slip->id]));
                }
            }
        });

        return redirect()->route('payroll.index', ['bulan' => $bulan])->with('success', "Slip gaji periode {$bulan} berhasil di-generate.");
    }

    public function updateSlip(Request $request, SlipGaji $slip)
    {
        Money::cleanRequest($request, ['penyesuaian_nominal']);
        if ($slip->status === 'final') {
            return back()->with('error', 'Slip sudah berstatus FINAL dan tidak bisa diubah.');
        }

        $data = $request->validate([
            'penyesuaian_nominal' => ['required', 'integer'],
            'penyesuaian_alasan' => ['nullable', 'string', 'max:250'],
            'nilai_kpi' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'catatan_evaluasi' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((int) $data['penyesuaian_nominal'] !== 0 && empty(trim((string) ($data['penyesuaian_alasan'] ?? '')))) {
            return back()->with('error', 'Alasan penyesuaian wajib diisi jika nominal penyesuaian tidak nol.');
        }

        $gajiBersih = ($slip->gaji_pokok + $slip->tunjangan + $slip->total_pendapatan_lain)
            - $slip->total_potongan
            + (int) $data['penyesuaian_nominal'];

        $slip->update([
            'penyesuaian_nominal' => (int) $data['penyesuaian_nominal'],
            'penyesuaian_alasan' => $data['penyesuaian_alasan'] ?? null,
            'nilai_kpi' => $data['nilai_kpi'] ?? null,
            'catatan_evaluasi' => $data['catatan_evaluasi'] ?? null,
            'gaji_bersih' => $gajiBersih,
        ]);

        return back()->with('success', 'Evaluasi & penyesuaian slip gaji disimpan.');
    }

    public function finalize(PayrollPeriod $period)
    {
        $period->update(['status' => 'final']);
        $period->slips()->update(['status' => 'final']);

        return back()->with('success', "Periode {$period->kode_periode} berhasil difinalisasi.");
    }

    public function reopen(PayrollPeriod $period)
    {
        $period->update(['status' => 'draft']);
        $period->slips()->update(['status' => 'draft']);

        return back()->with('success', "Finalisasi periode {$period->kode_periode} dibatalkan, kembali ke status Draft.");
    }

    public function cetakPdf(SlipGaji $slip)
    {
        $slip->load(['period', 'karyawan.divisi', 'karyawan.jabatan', 'items']);
        $setting = PengaturanPerusahaan::first();

        $pdf = Pdf::loadView('payroll.pdf', compact('slip', 'setting'))
            ->setPaper('a4', 'portrait');

        $filename = 'Slip-Gaji-' . ($slip->karyawan->nik ?? $slip->karyawan_id) . '-' . $slip->period->kode_periode . '.pdf';

        return $pdf->stream($filename);
    }

    public function komponenDetail(Request $request, SlipGaji $slip)
    {
        $slip->load(['period', 'karyawan', 'items']);
        $kode = (string) $request->query('kode', '');
        $bulan = $slip->period->kode_periode;
        $start = Carbon::parse($bulan . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $karId = $slip->karyawan_id;
        $karName = $slip->karyawan->nama_lengkap ?? '-';

        $item = $slip->items->first(fn ($it) => ($it->kode ?: $it->nama_item) === $kode);
        $title = $kode === 'GAJI-POKOK' ? 'Gaji Pokok' : ($item?->nama_item ?? $kode);
        $subtitle = "{$karName} · Periode {$bulan}";
        $summary = $item ? ($item->keterangan ?: '') : '';
        $columns = ['Item', 'Keterangan', 'Nominal'];
        $rows = [];

        if ($kode === 'GAJI-POKOK') {
            $gk = GajiKaryawan::where('karyawan_id', $karId)->first();
            $columns = ['Komponen', 'Status', 'Nominal'];
            $rows[] = [
                'Gaji Pokok Bulanan',
                $gk?->berlaku_mulai ? ('Berlaku mulai ' . Carbon::parse($gk->berlaku_mulai)->format('d/m/Y')) : 'Master Gaji Aktif',
                'Rp ' . number_format((int) $slip->gaji_pokok, 0, ',', '.'),
            ];
            $summary = 'Gaji pokok dasar sebelum tunjangan & potongan.';
        } elseif ($kode === 'POT-ABSEN') {
            $columns = ['Tanggal / Periode', 'Jenis Ketidakhadiran', 'Status / Keterangan', 'Potongan'];
            $tarif = (int) ($item?->nominal_satuan ?? 0);
            $alphas = Presensi::where('karyawan_id', $karId)
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where('status', 'alpha')
                ->orderBy('tanggal')
                ->get();
            foreach ($alphas as $al) {
                $rows[] = [
                    $al->tanggal->translatedFormat('D, d M Y'),
                    'Alpha (Tanpa Keterangan)',
                    $al->keterangan ?: '-',
                    '-Rp ' . number_format($tarif, 0, ',', '.'),
                ];
            }
            $batasSakitBebas = Policy::int('izin_sakit_surat_bebas_potong', 2);
            $izins = IzinPengajuan::with('masterCuti')
                ->where('karyawan_id', $karId)
                ->where('status', 'disetujui')
                ->whereBetween('tanggal_mulai', [$start->toDateString(), $end->toDateString()])
                ->orderBy('tanggal_mulai')
                ->get();
            foreach ($izins as $iz) {
                $durasi = ($iz->durasi_tipe === 'setengah_hari') ? 0.5 : max(1, $iz->tanggal_mulai->diffInDays($iz->tanggal_selesai) + 1);
                $katIzin = $iz->masterCuti?->kategori ?? (in_array($iz->jenis, ['izin', 'sakit'], true) ? $iz->jenis : null);
                $kenaPotong = ($iz->masterCuti && $iz->masterCuti->potong_gaji) || ($katIzin === 'sakit' && !$iz->ada_surat_dokter);
                if (!$kenaPotong && !($katIzin === 'sakit' && $iz->ada_surat_dokter)) {
                    continue;
                }
                $labelTgl = $iz->tanggal_mulai->format('d/m/Y') . ($iz->tanggal_selesai->ne($iz->tanggal_mulai) ? ' - ' . $iz->tanggal_selesai->format('d/m/Y') : '');
                $ket = $iz->masterCuti?->nama ?? ucfirst($iz->jenis);
                if ($katIzin === 'sakit' && $iz->ada_surat_dokter) {
                    $ket .= " (Surat Dokter · batas bebas {$batasSakitBebas} hr)";
                }
                $rows[] = [
                    $labelTgl,
                    ucfirst($katIzin ?? $iz->jenis) . " ({$durasi} hr)",
                    $ket,
                    $kenaPotong ? ('-Rp ' . number_format((int) round($durasi * $tarif), 0, ',', '.')) : 'Cek Akumulasi Surat Dokter',
                ];
            }
            $summary = ($item?->keterangan ?? '') . ' · Tarif harian: Rp ' . number_format($tarif, 0, ',', '.');
        } elseif (in_array($kode, ['POT-CC', 'CC-LEBIH'], true)) {
            $columns = ['Minggu / Tanggal', 'Hadir', 'Target', 'Selisih', 'Tarif / Hari', 'Nominal'];
            $ccEval = CcWeeklyCalculator::evaluateMonth($start->copy()->startOfDay(), $end->copy()->endOfDay(), [$karId]);
            $mingguan = $ccEval['by_karyawan'][$karId]['mingguan'] ?? [];
            $tarif = (int) ($item?->nominal_satuan ?? 0);
            $isKurang = $kode === 'POT-CC';
            $tarifLabel = ($isKurang ? '-Rp ' : '+Rp ') . number_format($tarif, 0, ',', '.') . '/hr';

            foreach ($ccEval['weeks'] as $idx => $w) {
                $m = $mingguan[$idx] ?? null;
                if (!$m || $m['selisih'] === null) {
                    continue;
                }
                if ($isKurang && $m['selisih'] >= 0) {
                    continue;
                }
                if (!$isKurang && $m['selisih'] <= 0) {
                    continue;
                }
                $hariSelisih = abs((int) $m['selisih']);
                $nom = $hariSelisih * $tarif;
                $rows[] = [
                    $w['label'],
                    $m['hadir'] . ' hr',
                    $m['target'] . ' hr',
                    ($m['selisih'] > 0 ? '+' : '') . $m['selisih'] . ' hr',
                    $tarifLabel,
                    ($isKurang ? '-Rp ' : '+Rp ') . number_format($nom, 0, ',', '.'),
                ];

                $hadirDates = Presensi::where('karyawan_id', $karId)
                    ->whereBetween('tanggal', [$w['start']->toDateString(), $w['end']->toDateString()])
                    ->whereIn('status', ['hadir', 'setengah_hari'])
                    ->orderBy('tanggal')
                    ->get();
                foreach ($hadirDates as $hd) {
                    $rows[] = [
                        '↳ ' . $hd->tanggal->translatedFormat('D, d M Y'),
                        strtoupper((string) $hd->status),
                        '-',
                        '-',
                        ($hd->jam_masuk ? substr((string) $hd->jam_masuk, 0, 5) : '--:--') . ' - ' . ($hd->jam_pulang ? substr((string) $hd->jam_pulang, 0, 5) : '--:--'),
                        '(Hadir)',
                    ];
                }
            }
            $summary = "Target: {$ccEval['target_minggu']} hr/minggu · Tarif/hari: Rp " . number_format($tarif, 0, ',', '.') . " · Mode: {$ccEval['parsial_mode']}";
        } elseif ($kode === 'POT-POIN') {
            $columns = ['Tanggal', 'Pelanggaran / Sumber', 'Poin / Durasi', 'Potongan', 'Keterangan'];
            $nps = NegativePoint::with('masterPelanggaran')
                ->where('karyawan_id', $karId)
                ->where('periode_bulan', $bulan)
                ->orderBy('tanggal')
                ->get();
            $totalPoinSum = 0;
            $totalRpSum = 0;
            $hasTelatSummary = false;

            foreach ($nps as $np) {
                $totalPoinSum += (int) $np->poin;
                $totalRpSum += (int) $np->nilai_rupiah;
                $rows[] = [
                    $np->tanggal?->translatedFormat('D, d M Y') ?? '-',
                    $np->masterPelanggaran?->nama ?? $np->sumber ?? '-',
                    $np->poin . ' poin',
                    '-Rp ' . number_format((int) $np->nilai_rupiah, 0, ',', '.'),
                    $np->keterangan ?? '-',
                ];

                if ($np->sumber === 'otomatis_telat') {
                    $hasTelatSummary = true;
                    if ($slip->karyawan?->isHostLive()) {
                        $lateSessions = HostLiveSession::where('karyawan_id', $karId)
                            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                            ->where('menit_telat', '>', 0)
                            ->orderBy('tanggal')
                            ->get();
                        foreach ($lateSessions as $ls) {
                            $rows[] = [
                                '↳ ' . ($ls->tanggal?->translatedFormat('D, d M Y') ?? '-'),
                                'Rincian Telat Host (' . strtoupper((string) $ls->platform) . ')',
                                $ls->menit_telat . ' menit',
                                '(Akumulasi)',
                                'Check-in ' . ($ls->jam_checkin?->format('H:i') ?? '-'),
                            ];
                        }
                    } else {
                        $latePresensi = Presensi::where('karyawan_id', $karId)
                            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                            ->where('menit_telat', '>', 0)
                            ->orderBy('tanggal')
                            ->get();
                        foreach ($latePresensi as $lp) {
                            $rows[] = [
                                '↳ ' . ($lp->tanggal?->translatedFormat('D, d M Y') ?? '-'),
                                'Rincian Telat Harian',
                                $lp->menit_telat . ' menit',
                                '(Akumulasi)',
                                'Jam masuk ' . ($lp->jam_masuk ? substr((string) $lp->jam_masuk, 0, 5) : '-'),
                            ];
                        }
                    }
                }
            }
            $summary = "Total: {$totalPoinSum} poin (-Rp " . number_format($totalRpSum, 0, ',', '.') . ')'
                . ($hasTelatSummary ? ' · Termasuk rincian tanggal keterlambatan' : '');
        } elseif ($kode === 'POT-PINJ') {
            $columns = ['Sumber Potongan', 'Periode / Keterangan', 'Status', 'Nominal'];
            $cicilans = PinjamanCicilan::with('pinjaman')
                ->where('periode_bulan', $bulan)
                ->where('status', '!=', 'lunas')
                ->whereHas('pinjaman', fn ($q) => $q->where('karyawan_id', $karId)->where('status', 'aktif'))
                ->get();
            foreach ($cicilans as $c) {
                $sisa = max(0, (int) $c->nominal - (int) ($c->nominal_terbayar ?? 0));
                if ($sisa <= 0) {
                    continue;
                }
                $rows[] = [
                    'Cicilan Terjadwal Ke-' . $c->cicilan_ke,
                    $c->pinjaman->keterangan ?? 'Kasbon Karyawan',
                    strtoupper($c->status),
                    '-Rp ' . number_format($sisa, 0, ',', '.'),
                ];
            }
            $potGajis = \App\Models\PinjamanPembayaran::with('pinjaman')
                ->where('sumber', 'potong_gaji')
                ->where('periode_gaji', $bulan)
                ->whereHas('pinjaman', fn ($q) => $q->where('karyawan_id', $karId))
                ->get();
            foreach ($potGajis as $pg) {
                $rows[] = [
                    'Generate Potong Gaji (' . ($pg->tanggal_bayar?->format('d/m/Y') ?? '-') . ')',
                    $pg->keterangan ?? '-',
                    'LUNAS (Potong Gaji)',
                    '-Rp ' . number_format((int) $pg->nominal, 0, ',', '.'),
                ];
            }
        } elseif ($kode === 'POT-WH') {
            $columns = ['Periode', 'Keterangan Denda', 'Nominal'];
            $whs = WarehouseDendaItem::with('warehouseDenda')
                ->where('karyawan_id', $karId)
                ->whereHas('warehouseDenda', fn ($q) => $q->where('periode_bulan', $bulan))
                ->get();
            foreach ($whs as $wh) {
                $rows[] = [
                    $bulan,
                    $wh->warehouseDenda->keterangan ?? 'Denda Kolektif Tim Warehouse',
                    '-Rp ' . number_format((int) $wh->nominal_potongan, 0, ',', '.'),
                ];
            }
        } elseif (str_starts_with($kode, 'HOST-')) {
            $platform = strtolower(substr($kode, 5));
            $columns = ['Tanggal', 'Jam Sesi', 'Status', 'Upah Sesi'];
            $sessions = HostLiveSession::where('karyawan_id', $karId)
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->whereRaw('LOWER(platform) = ?', [$platform])
                ->orderBy('tanggal')
                ->get();
            foreach ($sessions as $ss) {
                $rows[] = [
                    $ss->tanggal?->translatedFormat('D, d M Y') ?? '-',
                    ($ss->jam_checkin?->format('H:i') ?? '--:--') . ' - ' . ($ss->jam_checkout?->format('H:i') ?? '--:--'),
                    ucfirst(str_replace('_', ' ', (string) $ss->status_selesai)),
                    'Rp ' . number_format((int) $ss->upah_terhitung, 0, ',', '.'),
                ];
            }
        } elseif ($kode === 'INS-LIVE') {
            $ratePcs = (int) ($item?->nominal_satuan ?? (AturanKompensasi::where('kode', 'BONUS-JUAL-HOST')->where('is_aktif', true)->value('nominal') ?? 100));
            $columns = ['Tanggal', 'Platform', 'Qty Efektif', 'Tap Layar', 'Nominal Insentif'];
            $reports = HostLiveReport::where('karyawan_id', $karId)
                ->where('status', 'disetujui')
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->orderBy('tanggal')
                ->get();
            foreach ($reports as $rp) {
                $qtyEf = (float) $rp->qty_efektif;
                $nom = (int) round($qtyEf * $ratePcs);
                $rows[] = [
                    $rp->tanggal?->translatedFormat('D, d M Y') ?? '-',
                    strtoupper((string) $rp->platform),
                    rtrim(rtrim(number_format($qtyEf, 2, '.', ''), '0'), '.') . ' pcs',
                    number_format((int) $rp->tap_layar, 0, ',', '.'),
                    'Rp ' . number_format($nom, 0, ',', '.'),
                ];
            }
            $summary = ($item?->keterangan ?? '') . ' × Rp ' . number_format($ratePcs, 0, ',', '.') . '/pcs = Rp ' . number_format((int) ($item?->subtotal ?? 0), 0, ',', '.');
        } elseif (in_array($kode, ['BNS-KONTEN-GA', 'BNS-KONTEN', 'BNS-FYP', 'BNS-LIKES', 'BNS-TEMA', 'TIP-GA'], true)) {
            $jenisMap = [
                'BNS-KONTEN' => 'konten',
                'BNS-FYP' => 'bonus_fyp',
                'BNS-LIKES' => 'bonus_likes',
                'BNS-TEMA' => 'tema_konten',
                'TIP-GA' => 'tip_ga',
            ];
            $columns = ['Tanggal', 'Jenis', 'Judul / Link', 'Views / Likes', 'Qty × Satuan', 'Subtotal'];
            $records = KontenGaRecord::where('karyawan_id', $karId)
                ->where('periode_bulan', $bulan)
                ->where('status', 'disetujui')
                ->when(isset($jenisMap[$kode]), fn ($q) => $q->where('jenis', $jenisMap[$kode]))
                ->orderBy('tanggal')
                ->get();
            foreach ($records as $rc) {
                $metricInfo = [];
                if ((int) $rc->views > 0) {
                    $metricInfo[] = number_format((int) $rc->views, 0, ',', '.') . ' views';
                }
                if ((int) ($rc->likes ?? 0) > 0) {
                    $metricInfo[] = number_format((int) $rc->likes, 0, ',', '.') . ' likes';
                }
                $rows[] = [
                    $rc->tanggal?->translatedFormat('D, d M Y') ?? '-',
                    strtoupper(str_replace('_', ' ', (string) $rc->jenis)),
                    $rc->judul_atau_link ?: '-',
                    $metricInfo ? implode(' · ', $metricInfo) : '-',
                    (int) $rc->jumlah . ' × Rp ' . number_format((int) $rc->nominal_satuan, 0, ',', '.'),
                    'Rp ' . number_format((int) $rc->total_nominal, 0, ',', '.'),
                ];
            }
        } else {
            $matched = $slip->items->filter(fn ($it) => ($it->kode ?: $it->nama_item) === $kode);
            $columns = ['Komponen', 'Qty × Satuan', 'Keterangan', 'Subtotal'];
            foreach ($matched as $m) {
                $rows[] = [
                    $m->nama_item,
                    rtrim(rtrim(number_format((float) $m->qty, 2, '.', ''), '0'), '.') . ' × Rp ' . number_format((int) $m->nominal_satuan, 0, ',', '.'),
                    $m->keterangan ?: '-',
                    ($m->tipe === 'potongan' ? '-Rp ' : 'Rp ') . number_format((int) $m->subtotal, 0, ',', '.'),
                ];
            }
        }

        return response()->json([
            'title' => $title,
            'subtitle' => $subtitle,
            'summary' => $summary,
            'columns' => $columns,
            'rows' => $rows,
        ]);
    }
}
