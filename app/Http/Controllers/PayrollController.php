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
use App\Support\Money;
use App\Support\Policy;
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

        return view('payroll.index', compact(
            'bulan',
            'tab',
            'mode',
            'period',
            'slips',
            'gajiMaster',
            'karyawanList',
            'stats',
            'kategoriMap',
            'modePembagi',
            'masterTunjangan',
            'gajiTunjanganMap'
        ));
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
            $ccTargetMinggu = Policy::int('cc_target_hari_minggu', 4);

            // Minggu Senin-Minggu dalam bulan untuk rekap CC
            $ccWeeks = [];
            $wCursor = $start->copy()->startOfWeek(Carbon::MONDAY);
            while ($wCursor->lte($end)) {
                $ccWeeks[] = ['start' => $wCursor->copy(), 'end' => $wCursor->copy()->endOfWeek(Carbon::SUNDAY)];
                $wCursor->addWeek();
            }

            foreach ($karyawanList as $kar) {
                $existingSlip = SlipGaji::where('payroll_period_id', $period->id)
                    ->where('karyawan_id', $kar->id)
                    ->first();

                if ($existingSlip && $existingSlip->status === 'final') {
                    continue;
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
                    $basisNominal = $basisPotonganMode === 'total_penghasilan'
                        ? ($gajiPokok + $tunjangan + $bonusNonHost)
                        : $gajiPokok;
                    $tarifHarian = (int) round($basisNominal / $pembagi);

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
                    if ($totalHariPotong > 0 && $tarifHarian > 0) {
                        $subPotongAbsen = (int) round($totalHariPotong * $tarifHarian);
                        $potonganTotal += $subPotongAbsen;
                        $items[] = [
                            'tipe' => 'potongan',
                            'kode' => 'POT-ABSEN',
                            'nama_item' => 'Potongan Ketidakhadiran',
                            'qty' => $totalHariPotong,
                            'nominal_satuan' => $tarifHarian,
                            'subtotal' => $subPotongAbsen,
                            'keterangan' => "Alpha: {$alphaCount} hr, Izin/Sakit potong: {$izinPotongHari} hr (÷{$pembagi} hr)",
                        ];
                    }

                    // Rekap Mingguan Content Creator (kurang hari potong, lebih hari tambah fee)
                    if ($kar->isContentCreator() && $tarifHarian > 0) {
                        $ccPresensi = Presensi::where('karyawan_id', $kar->id)
                            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                            ->whereIn('status', ['hadir', 'setengah_hari'])
                            ->get();

                        if ($ccPresensi->isNotEmpty()) {
                            $ccKurang = 0;
                            $ccLebih = 0;
                            foreach ($ccWeeks as $wk) {
                                $hadirWk = $ccPresensi->filter(fn ($p) => $p->tanggal->between($wk['start'], $wk['end']))->count();
                                if ($hadirWk < $ccTargetMinggu) {
                                    $ccKurang += ($ccTargetMinggu - $hadirWk);
                                } elseif ($hadirWk > $ccTargetMinggu) {
                                    $ccLebih += ($hadirWk - $ccTargetMinggu);
                                }
                            }
                            if ($ccKurang > 0) {
                                $subCcKurang = $ccKurang * $tarifHarian;
                                $potonganTotal += $subCcKurang;
                                $items[] = [
                                    'tipe' => 'potongan',
                                    'kode' => 'POT-CC',
                                    'nama_item' => 'Potongan Kurang Hari CC',
                                    'qty' => $ccKurang,
                                    'nominal_satuan' => $tarifHarian,
                                    'subtotal' => $subCcKurang,
                                    'keterangan' => "Kurang dari target {$ccTargetMinggu} hr/mgg",
                                ];
                            }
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

                // Potongan Cicilan Pinjaman bulan ini & Sisa Pinjaman aktif
                $cicilanBulan = (int) PinjamanCicilan::where('periode_bulan', $bulan)
                    ->whereHas('pinjaman', fn ($q) => $q->where('karyawan_id', $kar->id))
                    ->sum('nominal_cicilan');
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

                $bonusKontenGa = (int) KontenGaRecord::where('karyawan_id', $kar->id)
                    ->where('periode_bulan', $bulan)
                    ->where('status', 'disetujui')
                    ->sum('total_nominal');
                if ($bonusKontenGa > 0) {
                    $pendapatanLain += $bonusKontenGa;
                    $items[] = [
                        'tipe' => 'pendapatan',
                        'kode' => 'BNS-KONTEN-GA',
                        'nama_item' => 'Bonus Konten, FYP & Tip GA',
                        'qty' => 1,
                        'nominal_satuan' => $bonusKontenGa,
                        'subtotal' => $bonusKontenGa,
                        'keterangan' => "Periode {$bulan}",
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
}
