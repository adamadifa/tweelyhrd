<?php

namespace App\Http\Controllers;

use App\Models\AturanKompensasi;
use App\Models\HostLiveReport;
use App\Models\HostLiveSession;
use App\Models\Karyawan;
use App\Models\KontenGaRecord;
use App\Models\MasterPlatform;
use App\Support\Money;
use App\Support\Policy;
use App\Support\VideoMetadataFetcher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class HostLiveReportController extends Controller
{
    public function kontenIndex(Request $request)
    {
        return view('operasional.konten.index', $this->buildKontenData($request));
    }

    public function cetakKonten(Request $request)
    {
        return view('operasional.konten.cetak', $this->buildKontenData($request));
    }

    public function exportKontenExcel(Request $request)
    {
        $data = $this->buildKontenData($request);
        $spreadsheet = new Spreadsheet();

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C2185B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $subHeaderStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $groupStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '880E4F'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FCE7F3']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $cellBorder = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ];

        // SHEET 1: LAPORAN KONTEN (GROUPED BY KATEGORI)
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('Laporan Konten');
        $s1->setCellValue('A1', 'LAPORAN PRODUKSI KONTEN (' . $data['periodeLabel'] . ')');
        $s1->mergeCells('A1:G1');
        $s1->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $row = 3;
        $s1Headers = ['No', 'Tanggal', 'Judul Konten', 'Tas / Varian', 'Views', 'Likes', 'Talent'];
        foreach ($s1Headers as $ci => $h) {
            $s1->setCellValue(Coordinate::stringFromColumnIndex($ci + 1) . $row, $h);
        }
        $s1->getStyle("A{$row}:G{$row}")->applyFromArray($headerStyle);
        $row++;

        $videoByKat = $data['videoReports']->groupBy(fn ($v) => strtoupper($v['kategori'] ?: 'UMUM'));
        foreach ($videoByKat as $katName => $katItems) {
            $s1->setCellValue("A{$row}", $katName . ' (' . $katItems->count() . ' video)');
            $s1->mergeCells("A{$row}:G{$row}");
            $s1->getStyle("A{$row}:G{$row}")->applyFromArray($groupStyle);
            $row++;

            foreach ($katItems as $idx => $vr) {
                $s1->setCellValue("A{$row}", $idx + 1);
                $s1->setCellValue("B{$row}", $vr['tanggal']?->format('d/m/Y') ?? '-');
                $s1->setCellValue("C{$row}", $vr['judul']);
                $s1->setCellValue("D{$row}", ($vr['nama_tas'] ?? '') !== '' ? $vr['nama_tas'] : '-');
                $s1->setCellValue("E{$row}", (int) $vr['views']);
                $s1->setCellValue("F{$row}", (int) $vr['likes']);
                $s1->setCellValue("G{$row}", $vr['talents']->pluck('nama')->implode(', ') ?: '-');
                $s1->getStyle("A{$row}:G{$row}")->applyFromArray($cellBorder);
                $s1->getStyle("E{$row}:F{$row}")->getNumberFormat()->setFormatCode('#,##0');
                $row++;
            }
        }
        foreach (range('A', 'G') as $col) {
            $s1->getColumnDimension($col)->setAutoSize(true);
        }

        // SHEET 2: REKAP TALENT
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('Rekap Talent');
        $katCols = $data['rekapKategoriCols'];
        $fypCols = $data['rekapFypCols'];
        $totalCols2 = 4 + $katCols->count() + ($fypCols->count() * 2) + 1;
        $lastCol2 = Coordinate::stringFromColumnIndex($totalCols2);

        $s2->setCellValue('A1', 'REKAP TALENT KONTEN (' . $data['periodeLabel'] . ')');
        $s2->mergeCells("A1:{$lastCol2}1");
        $s2->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $row = 3;
        $colIdx = 1;
        foreach (['No', 'Nama'] as $h) {
            $s2->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $row, $h);
        }
        foreach ($katCols as $kCol) {
            $s2->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $row, $kCol);
        }
        foreach (['Jumlah', 'Rank'] as $h) {
            $s2->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $row, $h);
        }
        foreach ($fypCols as $fc) {
            $s2->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $row, 'FYP ' . $fc['label']);
            $s2->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $row, 'TOT ' . $fc['label']);
        }
        $s2->setCellValue(Coordinate::stringFromColumnIndex($colIdx) . $row, 'GR TOTAL');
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
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, $rt['jumlah'] > 0 ? (int) $rt['jumlah'] : null);
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, $rt['rank']);
            foreach ($fypCols as $fc) {
                $fs = $rt['fyp_stats'][$fc['id']] ?? ['count' => 0, 'tot' => 0];
                $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, $fs['count'] > 0 ? (int) $fs['count'] : null);
                $totCol = Coordinate::stringFromColumnIndex($c++);
                $s2->setCellValue($totCol . $row, $fs['tot'] > 0 ? (int) $fs['tot'] : null);
                $s2->getStyle($totCol . $row)->getNumberFormat()->setFormatCode('#,##0');
            }
            $s2->setCellValue($lastCol2 . $row, $rt['gr_total'] > 0 ? (int) $rt['gr_total'] : null);
            $s2->getStyle($lastCol2 . $row)->getNumberFormat()->setFormatCode('#,##0');
            $s2->getStyle("A{$row}:{$lastCol2}{$row}")->applyFromArray($cellBorder);
            $row++;
        }

        if ($data['rekapTalent']->isNotEmpty()) {
            $c = 1;
            $s2->setCellValue("A{$row}", 'TOTAL');
            $s2->mergeCells("A{$row}:B{$row}");
            $c = 3;
            foreach ($katCols as $kCol) {
                $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, (int) $data['rekapTalent']->sum(fn ($r) => $r['kat_counts'][$kCol] ?? 0));
            }
            $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, (int) $data['rekapTalent']->sum('jumlah'));
            $c++;
            foreach ($fypCols as $fc) {
                $s2->setCellValue(Coordinate::stringFromColumnIndex($c++) . $row, (int) $data['rekapTalent']->sum(fn ($r) => $r['fyp_stats'][$fc['id']]['count'] ?? 0));
                $totCol = Coordinate::stringFromColumnIndex($c++);
                $s2->setCellValue($totCol . $row, (int) $data['rekapTalent']->sum(fn ($r) => $r['fyp_stats'][$fc['id']]['tot'] ?? 0));
                $s2->getStyle($totCol . $row)->getNumberFormat()->setFormatCode('#,##0');
            }
            $s2->setCellValue($lastCol2 . $row, (int) $data['rekapTalent']->sum('gr_total'));
            $s2->getStyle($lastCol2 . $row)->getNumberFormat()->setFormatCode('#,##0');
            $s2->getStyle("A{$row}:{$lastCol2}{$row}")->applyFromArray($subHeaderStyle);
        }
        for ($ci = 1; $ci <= $totalCols2; $ci++) {
            $s2->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        // SHEET 3: RINCIAN BONUS (GROUPED BY KARYAWAN)
        $s3 = $spreadsheet->createSheet();
        $s3->setTitle('Rincian Bonus');
        $s3->setCellValue('A1', 'RINCIAN BONUS KONTEN, FYP, LIKES & TIP GA (' . $data['periodeLabel'] . ')');
        $s3->mergeCells('A1:G1');
        $s3->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $row = 3;
        foreach (['Tanggal', 'Karyawan', 'Konten / Keterangan', 'Jenis Bonus', 'Qty', 'Views / Likes', 'Nominal (Rp)'] as $ci => $h) {
            $s3->setCellValue(Coordinate::stringFromColumnIndex($ci + 1) . $row, $h);
        }
        $s3->getStyle("A{$row}:G{$row}")->applyFromArray($headerStyle);
        $row++;

        $groupedBonus = $data['kontenRecords']
            ->groupBy('karyawan_id')
            ->sortBy(fn ($g) => strtolower($g->first()?->karyawan?->nama_lengkap ?? ''));
        foreach ($groupedBonus as $grp) {
            $kar = $grp->first()?->karyawan;
            $subTotal = (int) $grp->where('status', 'disetujui')->sum('total_nominal');
            $s3->setCellValue("A{$row}", ($kar->nama_lengkap ?? '-') . ' (' . $grp->count() . ' item)');
            $s3->mergeCells("A{$row}:F{$row}");
            $s3->setCellValue("G{$row}", $subTotal);
            $s3->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $s3->getStyle("A{$row}:G{$row}")->applyFromArray($groupStyle);
            $row++;

            foreach ($grp as $kr) {
                $perf = trim(($kr->views > 0 ? number_format($kr->views) . ' views' : '') . (($kr->likes ?? 0) > 0 ? ' · ' . number_format($kr->likes) . ' likes' : ''), ' ·');
                $s3->setCellValue("A{$row}", $kr->tanggal?->format('d/m/Y') ?? '-');
                $s3->setCellValue("B{$row}", $kar->nama_lengkap ?? '-');
                $s3->setCellValue("C{$row}", $kr->judul_atau_link ?: '-');
                $s3->setCellValue("D{$row}", strtoupper(str_replace('_', ' ', $kr->jenis)));
                $s3->setCellValue("E{$row}", (int) $kr->jumlah);
                $s3->setCellValue("F{$row}", $perf !== '' ? $perf : '-');
                $s3->setCellValue("G{$row}", (int) $kr->total_nominal);
                $s3->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0');
                $s3->getStyle("A{$row}:G{$row}")->applyFromArray($cellBorder);
                $row++;
            }
        }
        $s3->setCellValue("A{$row}", 'GRAND TOTAL BONUS DISETUJUI');
        $s3->mergeCells("A{$row}:F{$row}");
        $s3->setCellValue("G{$row}", (int) $data['stats']['total_konten_bonus']);
        $s3->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $s3->getStyle("A{$row}:G{$row}")->applyFromArray($subHeaderStyle);
        foreach (range('A', 'G') as $col) {
            $s3->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'Laporan_Konten_' . $data['tanggalDari'] . '_sd_' . $data['tanggalSampai'] . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildKontenData(Request $request): array
    {
        $tanggalDari = $request->query('tanggal_dari', now()->startOfMonth()->toDateString());
        $tanggalSampai = $request->query('tanggal_sampai', now()->endOfMonth()->toDateString());
        if ($tanggalDari > $tanggalSampai) {
            [$tanggalDari, $tanggalSampai] = [$tanggalSampai, $tanggalDari];
        }
        $karyawanId = trim((string) $request->query('karyawan_id', ''));
        $periodeLabel = Carbon::parse($tanggalDari)->format('d/m/Y') . ' – ' . Carbon::parse($tanggalSampai)->format('d/m/Y');

        $kontenRecords = KontenGaRecord::with('karyawan.jabatan')
            ->whereBetween('tanggal', [$tanggalDari, $tanggalSampai])
            ->when($karyawanId !== '', fn ($q) => $q->where('karyawan_id', $karyawanId))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $karyawanList = Karyawan::with('jabatan')->where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $kompMap = AturanKompensasi::where('is_aktif', true)->get()->keyBy('kode');
        $rateKonten = (int) ($kompMap->get('BONUS-KONTEN-HOST')?->nominal ?? 5000);
        $rateGa = (int) ($kompMap->get('TIP-GA')?->nominal ?? 25000);
        $fypTiers = AturanKompensasi::where('kode', 'like', 'FYP-%')->orderBy('min_views')->get();
        $ccFypTiers = AturanKompensasi::where('kode', 'like', 'CC-FYP-%')->orderBy('min_views')->get();
        $likeTiers = AturanKompensasi::where('kode', 'like', 'LIKE-%')->orderBy('min_views')->get();
        $kontenKategoriRates = self::ensureDefaultKontenCategories();

        $approved = $kontenRecords->where('status', 'disetujui');
        $stats = [
            'total_konten_bonus' => (int) $approved->sum('total_nominal'),
            'total_fyp' => (int) $approved->where('jenis', 'bonus_fyp')->sum('total_nominal'),
            'total_likes' => (int) $approved->where('jenis', 'bonus_likes')->sum('total_nominal'),
            'total_ga' => (int) $approved->where('jenis', 'tip_ga')->sum('total_nominal'),
            'total_records' => $kontenRecords->count(),
        ];

        $videoReports = $kontenRecords
            ->whereIn('jenis', ['konten', 'bonus_fyp', 'bonus_likes'])
            ->groupBy(function ($r) {
                $raw = trim((string) ($r->judul_atau_link ?? ''));
                $normalized = trim((string) preg_replace('/^\[Bonus[^\]]*\]\s*/i', '', $raw));
                return ($r->tanggal?->format('Y-m-d') ?? '') . '|' . strtolower($normalized) . '|' . strtolower((string) ($r->platform ?? ''));
            })
            ->map(function ($rows) {
                $first = $rows->first();
                $raw = trim((string) ($first->judul_atau_link ?? ''));
                $normalized = trim((string) preg_replace('/^\[Bonus[^\]]*\]\s*/i', '', $raw));
                $kategori = 'Umum';
                $judulClean = $normalized !== '' ? $normalized : 'Konten Video';
                if (preg_match('/^\[([^\]]+)\]\s*(.*)$/s', $normalized, $m)) {
                    $kategori = trim($m[1]);
                    $judulClean = trim($m[2]);
                }
                $namaTas = '';
                $judulOnly = $judulClean;
                if (str_contains($judulClean, ' · Tas: ')) {
                    [$judulOnly, $namaTas] = array_pad(explode(' · Tas: ', $judulClean, 2), 2, '');
                }

                $talents = $rows->map(fn ($r) => $r->karyawan)
                    ->filter()
                    ->unique('id')
                    ->map(fn ($k) => [
                        'id' => $k->id,
                        'nama' => $k->nama_lengkap,
                        'is_cc' => $k->isContentCreator(),
                        'jabatan' => $k->jabatan?->nama_jabatan ?? ($k->isContentCreator() ? 'Content Creator' : 'Host Live'),
                    ])
                    ->values();

                return [
                    'id' => $first->id,
                    'tanggal' => $first->tanggal,
                    'tanggal_iso' => $first->tanggal?->format('Y-m-d'),
                    'kategori' => $kategori,
                    'judul' => trim($judulOnly) !== '' ? trim($judulOnly) : $kategori,
                    'nama_tas' => trim($namaTas),
                    'platform' => $first->platform ?: null,
                    'link' => $rows->pluck('link_konten')->filter()->first(),
                    'views' => (int) $rows->max('views'),
                    'likes' => (int) $rows->max('likes'),
                    'jumlah' => (int) $rows->max('jumlah'),
                    'status' => $first->status,
                    'talent_ids' => $talents->pluck('id')->values(),
                    'talents' => $talents,
                ];
            })
            ->values();

        // Data Tab Rekap Talent Konten (per talent: count per kategori, total, dense rank, FYP per tier, grand total)
        $rekapKategoriCols = $kontenKategoriRates
            ->where('is_aktif', true)
            ->pluck('nama_aturan')
            ->merge($videoReports->pluck('kategori')->filter())
            ->unique(fn ($n) => strtolower(trim((string) $n)))
            ->values();

        $rekapFypCols = $fypTiers
            ->where('is_aktif', true)
            ->sortBy('min_views')
            ->values()
            ->map(function ($t) {
                $mv = (int) $t->min_views;
                $short = $mv >= 1000000
                    ? rtrim(rtrim(number_format($mv / 1000000, 1, '.', ''), '0'), '.') . 'JT'
                    : number_format($mv / 1000, 0, ',', '') . 'K';
                return [
                    'id' => $t->id,
                    'min_views' => $mv,
                    'label' => $short,
                ];
            });

        $talentPool = collect();
        foreach ($videoReports as $vr) {
            foreach ($vr['talents'] as $tl) {
                if (!$talentPool->has($tl['id'])) {
                    $talentPool->put($tl['id'], $tl);
                }
            }
        }
        foreach ($kontenRecords as $kr) {
            if ($kr->karyawan && !$talentPool->has($kr->karyawan_id)) {
                $talentPool->put($kr->karyawan_id, [
                    'id' => $kr->karyawan_id,
                    'nama' => $kr->karyawan->nama_lengkap,
                    'is_cc' => $kr->karyawan->isContentCreator(),
                    'jabatan' => $kr->karyawan->jabatan?->nama_jabatan ?? ($kr->karyawan->isContentCreator() ? 'Content Creator' : 'Host Live'),
                ]);
            }
        }

        $rekapFypColsDesc = $rekapFypCols->sortByDesc('min_views')->values();
        $rekapTalentRaw = $talentPool->map(function ($tl) use ($videoReports, $kontenRecords, $rekapKategoriCols, $rekapFypCols, $rekapFypColsDesc) {
            $karId = (int) $tl['id'];
            $karVideos = $videoReports->filter(fn ($v) => $v['talent_ids']->contains($karId));

            $katCounts = [];
            foreach ($rekapKategoriCols as $kCol) {
                $katCounts[$kCol] = $karVideos->filter(fn ($v) => strcasecmp((string) $v['kategori'], (string) $kCol) === 0)->count();
            }
            $jumlah = $karVideos->count();

            $fypStats = [];
            foreach ($rekapFypCols as $fCol) {
                $fypStats[$fCol['id']] = ['count' => 0, 'tot' => 0];
            }
            $karApproved = $kontenRecords->where('karyawan_id', $karId)->where('status', 'disetujui');
            foreach ($karApproved->where('jenis', 'bonus_fyp') as $fr) {
                $matchedTier = $rekapFypColsDesc->first(fn ($fc) => (int) $fr->views >= (int) $fc['min_views']) ?? $rekapFypCols->first();
                if ($matchedTier) {
                    $fypStats[$matchedTier['id']]['count'] += (int) $fr->jumlah;
                    $fypStats[$matchedTier['id']]['tot'] += (int) $fr->total_nominal;
                }
            }

            $grTotal = (int) $karApproved->sum('total_nominal');

            return [
                'id' => $karId,
                'nama' => $tl['nama'],
                'is_cc' => $tl['is_cc'],
                'jabatan' => $tl['jabatan'],
                'kat_counts' => $katCounts,
                'jumlah' => $jumlah,
                'fyp_stats' => $fypStats,
                'gr_total' => $grTotal,
            ];
        })->sort(function ($a, $b) {
            if ($a['jumlah'] !== $b['jumlah']) {
                return $b['jumlah'] <=> $a['jumlah'];
            }
            if ($a['gr_total'] !== $b['gr_total']) {
                return $b['gr_total'] <=> $a['gr_total'];
            }
            return strcmp(strtolower($a['nama']), strtolower($b['nama']));
        })->values();

        $denseRank = 0;
        $prevJumlah = null;
        $rekapTalent = $rekapTalentRaw->map(function ($row) use (&$denseRank, &$prevJumlah) {
            if ($row['jumlah'] > 0) {
                if ($prevJumlah === null || $row['jumlah'] < $prevJumlah) {
                    $denseRank++;
                    $prevJumlah = $row['jumlah'];
                }
                $row['rank'] = $denseRank;
            } else {
                $row['rank'] = null;
            }
            return $row;
        });

        return compact(
            'tanggalDari',
            'tanggalSampai',
            'karyawanId',
            'periodeLabel',
            'kontenRecords',
            'karyawanList',
            'rateKonten',
            'rateGa',
            'fypTiers',
            'ccFypTiers',
            'likeTiers',
            'kontenKategoriRates',
            'stats',
            'videoReports',
            'rekapTalent',
            'rekapKategoriCols',
            'rekapFypCols'
        );
    }

    public function index(Request $request)
    {
        $tanggalDari = $request->query('tanggal_dari', now()->startOfMonth()->toDateString());
        $tanggalSampai = $request->query('tanggal_sampai', now()->endOfMonth()->toDateString());
        if ($tanggalDari > $tanggalSampai) {
            [$tanggalDari, $tanggalSampai] = [$tanggalSampai, $tanggalDari];
        }
        $karyawanId = trim((string) $request->query('karyawan_id', ''));
        $tab = $request->query('tab', 'laporan');

        $periodeLabel = Carbon::parse($tanggalDari)->format('d/m/Y') . ' – ' . Carbon::parse($tanggalSampai)->format('d/m/Y');

        $reports = HostLiveReport::with(['karyawan', 'session.shift', 'approver'])
            ->whereBetween('tanggal', [$tanggalDari, $tanggalSampai])
            ->when($karyawanId !== '', fn ($q) => $q->where('karyawan_id', $karyawanId))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $kontenRecords = KontenGaRecord::with('karyawan.jabatan')
            ->whereBetween('tanggal', [$tanggalDari, $tanggalSampai])
            ->when($karyawanId !== '', fn ($q) => $q->where('karyawan_id', $karyawanId))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $hostList = Karyawan::with('jabatan')->where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $hostFilterList = Karyawan::whereIn('kategori_kerja', Karyawan::hostLiveCodes())
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();
        $sessions = HostLiveSession::with(['karyawan', 'shift'])
            ->whereBetween('tanggal', [$tanggalDari, $tanggalSampai])
            ->when($karyawanId !== '', fn ($q) => $q->where('karyawan_id', $karyawanId))
            ->orderByDesc('tanggal')
            ->limit(50)
            ->get();

        $kompMap = AturanKompensasi::where('is_aktif', true)->get()->keyBy('kode');
        $ratePcs = (int) ($kompMap->get('BONUS-JUAL-HOST')?->nominal ?? 100);
        $rateKonten = (int) ($kompMap->get('BONUS-KONTEN-HOST')?->nominal ?? 5000);
        $rateGa = (int) ($kompMap->get('TIP-GA')?->nominal ?? 25000);
        $fypTiers = AturanKompensasi::where('kode', 'like', 'FYP-%')->orderBy('min_views')->get();
        $ccFypTiers = AturanKompensasi::where('kode', 'like', 'CC-FYP-%')->orderBy('min_views')->get();
        $likeTiers = AturanKompensasi::where('kode', 'like', 'LIKE-%')->orderBy('min_views')->get();
        $kontenKategoriRates = self::ensureDefaultKontenCategories();

        $approvedReports = HostLiveReport::whereBetween('tanggal', [$tanggalDari, $tanggalSampai])
            ->when($karyawanId !== '', fn ($q) => $q->where('karyawan_id', $karyawanId))
            ->where('status', 'disetujui');

        $stats = [
            'total_qty' => (float) (clone $approvedReports)->sum('qty_efektif'),
            'total_tap' => (int) (clone $approvedReports)->sum('tap_layar'),
            'pending_count' => HostLiveReport::whereBetween('tanggal', [$tanggalDari, $tanggalSampai])
                ->when($karyawanId !== '', fn ($q) => $q->where('karyawan_id', $karyawanId))
                ->where('status', 'pending')
                ->count(),
            'total_bonus_konten_ga' => (int) $kontenRecords->where('status', 'disetujui')->sum('total_nominal'),
        ];

        return view('operasional.host-live.laporan', compact(
            'tanggalDari',
            'tanggalSampai',
            'karyawanId',
            'periodeLabel',
            'tab',
            'reports',
            'kontenRecords',
            'hostList',
            'hostFilterList',
            'sessions',
            'ratePcs',
            'rateKonten',
            'rateGa',
            'fypTiers',
            'ccFypTiers',
            'likeTiers',
            'kontenKategoriRates',
            'stats',
            'videoReports',
            'rekapTalent',
            'rekapKategoriCols',
            'rekapFypCols'
        ));
    }

    public function storeReport(Request $request)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'host_live_session_id' => ['nullable', 'exists:host_live_sessions,id'],
            'tanggal' => ['required', 'date'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
            'qty_terjual' => ['required', 'integer', 'min:0'],
            'tap_layar' => ['nullable', 'integer', 'min:0'],
            'screenshot' => ['nullable', 'image', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        $isCohost = $request->boolean('is_cohost');
        $bagiDua = Policy::enabled('host_cohost_bagi_dua', false);
        $qtyEfektif = ($isCohost && $bagiDua) ? round($data['qty_terjual'] / 2, 2) : (float) $data['qty_terjual'];

        $path = null;
        if ($request->hasFile('screenshot')) {
            $path = $request->file('screenshot')->store('host_reports', 'public');
        }

        HostLiveReport::create([
            'karyawan_id' => $data['karyawan_id'],
            'host_live_session_id' => $data['host_live_session_id'] ?? null,
            'tanggal' => $data['tanggal'],
            'platform' => $data['platform'],
            'qty_terjual' => $data['qty_terjual'],
            'is_cohost' => $isCohost,
            'qty_efektif' => $qtyEfektif,
            'tap_layar' => $data['tap_layar'] ?? 0,
            'screenshot' => $path,
            'status' => 'pending',
            'catatan' => $data['catatan'] ?? null,
        ]);

        return back()->with('success', 'Laporan sesi live berhasil dikirim (menunggu approval Leader/HRD).');
    }

    public function approveReport(HostLiveReport $report)
    {
        $report->update(['status' => 'disetujui', 'approved_by' => Auth::id()]);
        return back()->with('success', 'Laporan sesi live disetujui.');
    }

    public function updateReport(Request $request, HostLiveReport $report)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'tanggal' => ['required', 'date'],
            'platform' => ['required', 'string', 'exists:master_platforms,kode'],
            'qty_terjual' => ['required', 'integer', 'min:0'],
            'tap_layar' => ['nullable', 'integer', 'min:0'],
            'screenshot' => ['nullable', 'image', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ]);

        $isCohost = $request->boolean('is_cohost');
        $bagiDua = Policy::enabled('host_cohost_bagi_dua', false);
        $qtyEfektif = ($isCohost && $bagiDua) ? round($data['qty_terjual'] / 2, 2) : (float) $data['qty_terjual'];

        $payload = [
            'karyawan_id' => $data['karyawan_id'],
            'tanggal' => $data['tanggal'],
            'platform' => $data['platform'],
            'qty_terjual' => $data['qty_terjual'],
            'is_cohost' => $isCohost,
            'qty_efektif' => $qtyEfektif,
            'tap_layar' => $data['tap_layar'] ?? 0,
            'catatan' => $data['catatan'] ?? null,
        ];

        if ($request->hasFile('screenshot')) {
            if ($report->screenshot) {
                Storage::disk('public')->delete($report->screenshot);
            }
            $payload['screenshot'] = $request->file('screenshot')->store('host_reports', 'public');
        }

        $report->update($payload);

        return back()->with('success', 'Hasil laporan sesi live berhasil diperbarui.');
    }

    public function rejectReport(HostLiveReport $report)
    {
        $report->update(['status' => 'ditolak', 'approved_by' => Auth::id()]);
        return back()->with('success', 'Laporan sesi live ditolak.');
    }

    public function cancelReport(HostLiveReport $report)
    {
        $report->update(['status' => 'pending', 'approved_by' => null]);
        return back()->with('success', 'Persetujuan laporan dibatalkan, status dikembalikan ke Pending.');
    }

    public function destroyReport(HostLiveReport $report)
    {
        $report->delete();
        return back()->with('success', 'Laporan sesi live dihapus.');
    }

    public function fetchKontenMeta(Request $request)
    {
        $data = $request->validate([
            'url' => ['required', 'url', 'max:500'],
        ]);

        return response()->json(VideoMetadataFetcher::fetch($data['url']));
    }

    public function storeKontenGa(Request $request)
    {
        Money::cleanRequest($request, ['nominal_satuan']);
        $data = $request->validate([
            'karyawan_id' => ['nullable', 'exists:karyawan,id'],
            'karyawan_ids' => ['nullable', 'array', 'min:1'],
            'karyawan_ids.*' => ['integer', 'exists:karyawan,id'],
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:konten,bonus_fyp,bonus_likes,tema_konten,tip_ga'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'views' => ['nullable', 'integer', 'min:0'],
            'likes' => ['nullable', 'integer', 'min:0'],
            'nominal_satuan' => ['nullable', 'integer', 'min:0'],
            'judul' => ['nullable', 'string', 'max:250'],
            'judul_atau_link' => ['nullable', 'string', 'max:250'],
            'link_konten' => ['nullable', 'url', 'max:500'],
            'platform' => ['nullable', 'string', 'max:30'],
        ]);

        $targetIds = collect($data['karyawan_ids'] ?? [])
            ->when(!empty($data['karyawan_id']), fn ($c) => $c->push($data['karyawan_id']))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($targetIds->isEmpty()) {
            return back()->withErrors(['karyawan_ids' => 'Pilih minimal 1 karyawan / tim yang terlibat.'])->withInput();
        }

        $kompMap = AturanKompensasi::where('is_aktif', true)->get()->keyBy('kode');
        $judul = $data['judul'] ?? $data['judul_atau_link'] ?? null;
        $kategoriPlan = trim((string) $request->input('kategori_plan', ''));
        if ($kategoriPlan === '' && $judul && preg_match('/^\[([^\]]+)\]/', $judul, $mKat)) {
            $kategoriPlan = trim($mKat[1]);
        }
        $katKode = $kategoriPlan !== ''
            ? 'KONTEN-KAT-' . strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '-', $kategoriPlan))
            : null;
        $katNominal = ($katKode && $kompMap->has($katKode))
            ? (int) $kompMap->get($katKode)->nominal
            : null;

        $defaultNominal = match ($data['jenis']) {
            'konten' => $katNominal ?? (int) ($kompMap->get('BONUS-KONTEN-HOST')?->nominal ?? 5000),
            'tip_ga' => (int) ($kompMap->get('TIP-GA')?->nominal ?? 25000),
            'bonus_fyp', 'bonus_likes' => 50000,
            default => 0,
        };

        $hasManualNominal = isset($data['nominal_satuan']) && $data['nominal_satuan'] !== '';
        $nominalSatuan = $hasManualNominal
            ? (int) $data['nominal_satuan']
            : $defaultNominal;

        $tgl = Carbon::parse($data['tanggal']);
        if ($kategoriPlan !== '' && $judul && !str_starts_with($judul, '[')) {
            $judul = "[{$kategoriPlan}] {$judul}";
        }
        $link = isset($data['link_konten']) ? rtrim(trim((string) $data['link_konten']), '/') : null;
        $link = $link !== '' ? $link : null;
        $views = (int) ($data['views'] ?? 0);
        $likes = (int) ($data['likes'] ?? 0);

        [$fypBonus, $fypLabel] = $data['jenis'] === 'konten'
            ? $this->resolveTierByPrefix($views, $kompMap, 'FYP-')
            : [0, null];
        $hasCcFypTiers = $kompMap->contains(fn ($k) => str_starts_with((string) $k->kode, 'CC-FYP-') && (int) $k->min_views > 0);
        [$ccFypBonus, $ccFypLabel] = $data['jenis'] === 'konten' && $hasCcFypTiers
            ? $this->resolveTierByPrefix($views, $kompMap, 'CC-FYP-')
            : [$fypBonus, $fypLabel];
        [$likeBonus, $likeLabel] = $data['jenis'] === 'konten'
            ? $this->resolveTierByPrefix($likes, $kompMap, 'LIKE-')
            : [0, null];

        $karMap = Karyawan::whereIn('id', $targetIds)->get()->keyBy('id');
        if ($data['jenis'] === 'bonus_likes' && !$karMap->contains(fn ($k) => $k->isContentCreator())) {
            return back()->withErrors(['karyawan_ids' => 'Bonus Likes hanya berlaku untuk karyawan Content Creator (Host Live tidak mendapat bonus likes).'])->withInput();
        }

        $totalFypNew = 0;
        $totalLikesNew = 0;
        foreach ($targetIds as $karId) {
            $kar = $karMap->get($karId);
            $isCc = $kar && $kar->isContentCreator();
            if ($data['jenis'] === 'bonus_likes' && !$isCc) {
                continue;
            }

            $existingKonten = ($data['jenis'] === 'konten' && $link)
                ? KontenGaRecord::where('karyawan_id', $karId)
                    ->where('link_konten', $link)
                    ->where('jenis', 'konten')
                    ->first()
                : null;

            if ($existingKonten) {
                $updates = [];
                if ($views > (int) $existingKonten->views) {
                    $updates['views'] = $views;
                }
                if ($likes > (int) $existingKonten->likes) {
                    $updates['likes'] = $likes;
                }
                if (!empty($updates)) {
                    $existingKonten->update($updates);
                }
            } else {
                $effectiveNominal = ($data['jenis'] === 'konten' && $isCc && !$hasManualNominal)
                    ? 0
                    : $nominalSatuan;
                $totalNominalRow = $effectiveNominal * (int) $data['jumlah'];
                if ($totalNominalRow > 0) {
                    KontenGaRecord::create([
                        'karyawan_id' => $karId,
                        'tanggal' => $tgl->toDateString(),
                        'periode_bulan' => $tgl->format('Y-m'),
                        'jenis' => $data['jenis'],
                        'jumlah' => $data['jumlah'],
                        'views' => $views,
                        'likes' => $likes,
                        'nominal_satuan' => $effectiveNominal,
                        'total_nominal' => $totalNominalRow,
                        'judul_atau_link' => $judul,
                        'link_konten' => $link,
                        'platform' => $data['platform'] ?? null,
                        'status' => 'disetujui',
                        'created_by' => Auth::id(),
                    ]);
                }
            }

            $effectiveFypBonus = $isCc ? $ccFypBonus : $fypBonus;
            $effectiveFypLabel = $isCc ? $ccFypLabel : $fypLabel;
            if ($effectiveFypBonus > 0) {
                $totalFypNew += $this->createBonusDiffIfEligible(
                    $karId,
                    $tgl,
                    $views,
                    $likes,
                    $effectiveFypBonus * (int) $data['jumlah'],
                    'bonus_fyp',
                    $effectiveFypLabel,
                    $isCc ? 'Bonus FYP CC' : 'Bonus FYP',
                    $judul,
                    $link,
                    $data['platform'] ?? null
                );
            }

            if ($isCc && $likeBonus > 0) {
                $totalLikesNew += $this->createBonusDiffIfEligible(
                    $karId,
                    $tgl,
                    $views,
                    $likes,
                    $likeBonus * (int) $data['jumlah'],
                    'bonus_likes',
                    $likeLabel,
                    'Bonus Likes CC',
                    $judul,
                    $link,
                    $data['platform'] ?? null
                );
            }
        }

        $teamCount = $targetIds->count();
        $fypMsg = $totalFypNew > 0 ? ' + Bonus FYP (Rp ' . number_format($totalFypNew, 0, ',', '.') . ')' : '';
        $likesMsg = $totalLikesNew > 0 ? ' + Bonus Likes CC (Rp ' . number_format($totalLikesNew, 0, ',', '.') . ')' : '';
        return $this->redirectToKontenTab("Rekap {$data['jenis']} berhasil diproses untuk {$teamCount} anggota tim{$fypMsg}{$likesMsg}.");
    }

    public function syncFypByLinks(Request $request)
    {
        $data = $request->validate([
            'tanggal_dari' => ['required', 'date'],
            'tanggal_sampai' => ['required', 'date', 'after_or_equal:tanggal_dari'],
            'tanggal_bonus' => ['nullable', 'date'],
        ]);

        $bonusDate = Carbon::parse($data['tanggal_bonus'] ?: $data['tanggal_sampai']);
        $kompMap = AturanKompensasi::where('is_aktif', true)->get()->keyBy('kode');

        $records = KontenGaRecord::where('jenis', 'konten')
            ->where('status', '!=', 'ditolak')
            ->whereNotNull('link_konten')
            ->where('link_konten', '!=', '')
            ->whereBetween('tanggal', [$data['tanggal_dari'], $data['tanggal_sampai']])
            ->get();

        if ($records->isEmpty()) {
            return redirect()->route('host-live.laporan.index', [
                'tab' => 'konten',
                'tanggal_dari' => $data['tanggal_dari'],
                'tanggal_sampai' => $data['tanggal_sampai'],
            ])->with('error', 'Tidak ada link konten tersimpan pada periode tersebut.');
        }

        $linksChecked = 0;
        $updatedViews = 0;
        $fypCreatedCount = 0;
        $fypCreatedNominal = 0;
        $likesCreatedCount = 0;
        $likesCreatedNominal = 0;

        $karIds = $records->pluck('karyawan_id')->unique()->values();
        $karMap = Karyawan::whereIn('id', $karIds)->get()->keyBy('id');

        foreach ($records->groupBy('link_konten') as $link => $group) {
            $linksChecked++;
            $meta = VideoMetadataFetcher::fetch($link, true);
            $latestViews = (!empty($meta['ok']) && isset($meta['views'])) ? (int) $meta['views'] : 0;
            $latestLikes = (!empty($meta['ok']) && isset($meta['likes'])) ? (int) $meta['likes'] : 0;

            foreach ($group as $rec) {
                $effectiveViews = max((int) $rec->views, $latestViews);
                $effectiveLikes = max((int) $rec->likes, $latestLikes);
                $updates = [];
                if ($effectiveViews > (int) $rec->views) {
                    $updates['views'] = $effectiveViews;
                    $updatedViews++;
                }
                if ($effectiveLikes > (int) $rec->likes) {
                    $updates['likes'] = $effectiveLikes;
                }
                if (!empty($updates)) {
                    $updates['platform'] = $rec->platform ?: ($meta['platform'] ?? null);
                    $rec->update($updates);
                }
            }

            $maxViews = max($latestViews, (int) $group->max('views'));
            $maxLikes = max($latestLikes, (int) $group->max('likes'));
            [$fypBonus, $fypLabel] = $this->resolveTierByPrefix($maxViews, $kompMap, 'FYP-');
            $hasCcFypTiers = $kompMap->contains(fn ($k) => str_starts_with((string) $k->kode, 'CC-FYP-') && (int) $k->min_views > 0);
            [$ccFypBonus, $ccFypLabel] = $hasCcFypTiers
                ? $this->resolveTierByPrefix($maxViews, $kompMap, 'CC-FYP-')
                : [$fypBonus, $fypLabel];
            [$likeBonus, $likeLabel] = $this->resolveTierByPrefix($maxLikes, $kompMap, 'LIKE-');

            if ($fypBonus <= 0 && $ccFypBonus <= 0 && $likeBonus <= 0) {
                continue;
            }

            $sample = $group->first();
            $judul = $sample->judul_atau_link ?: ($meta['title'] ?? null);
            $platform = $sample->platform ?: ($meta['platform'] ?? null);

            foreach ($group->pluck('karyawan_id')->unique() as $karId) {
                $karIdInt = (int) $karId;
                $kar = $karMap->get($karIdInt);
                $isCc = $kar && $kar->isContentCreator();
                $effectiveFypBonus = $isCc ? $ccFypBonus : $fypBonus;
                $effectiveFypLabel = $isCc ? $ccFypLabel : $fypLabel;
                if ($effectiveFypBonus > 0) {
                    $addedFyp = $this->createBonusDiffIfEligible(
                        $karIdInt,
                        $bonusDate,
                        $maxViews,
                        $maxLikes,
                        $effectiveFypBonus,
                        'bonus_fyp',
                        $effectiveFypLabel,
                        $isCc ? 'Bonus FYP CC' : 'Bonus FYP',
                        $judul,
                        $link,
                        $platform
                    );
                    if ($addedFyp > 0) {
                        $fypCreatedCount++;
                        $fypCreatedNominal += $addedFyp;
                    }
                }

                if ($isCc && $likeBonus > 0) {
                    $addedLikes = $this->createBonusDiffIfEligible(
                        $karIdInt,
                        $bonusDate,
                        $maxViews,
                        $maxLikes,
                        $likeBonus,
                        'bonus_likes',
                        $likeLabel,
                        'Bonus Likes CC',
                        $judul,
                        $link,
                        $platform
                    );
                    if ($addedLikes > 0) {
                        $likesCreatedCount++;
                        $likesCreatedNominal += $addedLikes;
                    }
                }
            }
        }

        $likesSummary = $likesCreatedNominal > 0
            ? ", {$likesCreatedCount} bonus Likes CC (Total Rp " . number_format($likesCreatedNominal, 0, ',', '.') . ')'
            : '';

        return $this->redirectToKontenTab(
            "Dicek {$linksChecked} link: {$updatedViews} record diperbarui, {$fypCreatedCount} bonus FYP (Rp " . number_format($fypCreatedNominal, 0, ',', '.') . "){$likesSummary}.",
            ['tanggal_dari' => $data['tanggal_dari'], 'tanggal_sampai' => $data['tanggal_sampai']]
        );
    }

    public function saveFypTiers(Request $request)
    {
        $this->saveTiersByPrefix($request, 'FYP-', 'views', 'per konten');

        return $this->redirectToKontenTab('Pengaturan tier minimal views & bonus FYP berhasil disimpan.');
    }

    public function saveCcFypTiers(Request $request)
    {
        $this->saveTiersByPrefix($request, 'CC-FYP-', 'views', 'per konten (CC)');

        return $this->redirectToKontenTab('Pengaturan tier minimal views & bonus FYP khusus Content Creator berhasil disimpan.');
    }

    public function saveLikeTiers(Request $request)
    {
        $this->saveTiersByPrefix($request, 'LIKE-', 'likes', 'per konten (CC)');

        return $this->redirectToKontenTab('Pengaturan tier minimal likes & bonus Content Creator berhasil disimpan.');
    }

    public function saveKontenKategoriRates(Request $request)
    {
        $ratesInput = (array) $request->input('rates', []);
        foreach ($ratesInput as $id => $row) {
            $rule = AturanKompensasi::where('kode', 'like', 'KONTEN-KAT-%')->find($id);
            if (!$rule) {
                continue;
            }
            $nominalClean = (int) preg_replace('/[^0-9]/', '', (string) ($row['nominal'] ?? 0));
            $nama = trim((string) ($row['nama_aturan'] ?? $rule->nama_aturan));
            $rule->update([
                'nama_aturan' => $nama !== '' ? $nama : $rule->nama_aturan,
                'nominal' => max(0, $nominalClean),
                'is_aktif' => !empty($row['is_aktif']),
            ]);
        }

        $newNama = trim((string) $request->input('new_nama_aturan', ''));
        $newNominal = (int) preg_replace('/[^0-9]/', '', (string) $request->input('new_nominal', ''));
        if ($newNama !== '') {
            $kode = 'KONTEN-KAT-' . strtoupper(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $newNama), '-'));
            AturanKompensasi::updateOrCreate(
                ['kode' => $kode],
                [
                    'nama_aturan' => $newNama,
                    'nominal' => max(0, $newNominal),
                    'min_views' => 0,
                    'satuan' => 'per konten (talent)',
                    'is_aktif' => true,
                    'keterangan' => 'Tarif bonus talent per video untuk kategori ' . $newNama,
                ]
            );
        }

        return $this->redirectToKontenTab('Pengaturan tarif bonus per jenis konten berhasil disimpan.');
    }

    public static function ensureDefaultKontenCategories()
    {
        $defaults = [
            'KONTEN-KAT-LAUNCHING' => 'Launching',
            'KONTEN-KAT-HARDSELLING' => 'Hardselling',
            'KONTEN-KAT-SOFTSELLING' => 'Softselling',
            'KONTEN-KAT-TWEELYNODONG' => 'Tweelynodong',
            'KONTEN-KAT-BAZAR' => 'Bazar',
        ];
        $baseRate = (int) (AturanKompensasi::where('kode', 'BONUS-KONTEN-HOST')->value('nominal') ?? 5000);
        foreach ($defaults as $kode => $nama) {
            AturanKompensasi::firstOrCreate(
                ['kode' => $kode],
                [
                    'nama_aturan' => $nama,
                    'nominal' => $baseRate,
                    'min_views' => 0,
                    'satuan' => 'per konten (talent)',
                    'is_aktif' => true,
                    'keterangan' => 'Tarif bonus talent per video untuk kategori ' . $nama,
                ]
            );
        }

        return AturanKompensasi::where('kode', 'like', 'KONTEN-KAT-%')->orderBy('id')->get();
    }

    private function saveTiersByPrefix(Request $request, string $prefix, string $metricLabel, string $satuan): void
    {
        $tiersInput = (array) $request->input('tiers', []);
        foreach ($tiersInput as $id => $row) {
            $tier = AturanKompensasi::where('kode', 'like', $prefix . '%')->find($id);
            if (!$tier) {
                continue;
            }
            $nominalClean = (int) preg_replace('/[^0-9]/', '', (string) ($row['nominal'] ?? 0));
            $minClean = (int) preg_replace('/[^0-9]/', '', (string) ($row['min_views'] ?? 0));
            $tier->update([
                'nama_aturan' => trim((string) ($row['nama_aturan'] ?? $tier->nama_aturan)),
                'min_views' => max(1, $minClean),
                'nominal' => max(0, $nominalClean),
                'is_aktif' => !empty($row['is_aktif']),
                'keterangan' => "Tier {$metricLabel} ≥ " . number_format(max(1, $minClean), 0, ',', '.'),
            ]);
        }

        $newNama = trim((string) $request->input('new_nama_aturan', ''));
        $newMin = (int) preg_replace('/[^0-9]/', '', (string) $request->input('new_min_views', ''));
        $newNominal = (int) preg_replace('/[^0-9]/', '', (string) $request->input('new_nominal', ''));
        if ($newNama !== '' && $newMin > 0) {
            $kode = $prefix . $newMin;
            if (AturanKompensasi::where('kode', $kode)->exists()) {
                $kode .= '-' . time();
            }
            AturanKompensasi::create([
                'kode' => $kode,
                'nama_aturan' => $newNama,
                'jenis' => 'bonus',
                'nominal' => max(0, $newNominal),
                'satuan' => $satuan,
                'toleransi' => 0,
                'min_views' => $newMin,
                'keterangan' => "Tier {$metricLabel} ≥ " . number_format($newMin, 0, ',', '.'),
                'is_aktif' => true,
            ]);
        }
    }

    private function resolveTierByPrefix(int $metricValue, $kompMap, string $prefix): array
    {
        $tiers = $kompMap->filter(fn ($k) => str_starts_with((string) $k->kode, $prefix) && (int) $k->min_views > 0)
            ->sortByDesc('min_views');

        foreach ($tiers as $tier) {
            if ($metricValue >= (int) $tier->min_views) {
                return [(int) $tier->nominal, $tier->nama_aturan ?? $tier->kode];
            }
        }

        return [0, null];
    }

    private function createBonusDiffIfEligible(
        int $karyawanId,
        Carbon $tanggal,
        int $views,
        int $likes,
        int $targetBonus,
        string $jenis,
        ?string $label,
        string $fallbackTag,
        ?string $judul,
        ?string $link,
        ?string $platform
    ): int {
        $alreadyPaid = $link
            ? (int) KontenGaRecord::where('karyawan_id', $karyawanId)
                ->where('link_konten', $link)
                ->where('jenis', $jenis)
                ->where('status', '!=', 'ditolak')
                ->sum('total_nominal')
            : 0;

        $diff = max(0, $targetBonus - $alreadyPaid);
        if ($diff <= 0) {
            return 0;
        }

        $prefix = $alreadyPaid > 0 ? '[Upgrade ' . ($label ?: $fallbackTag) . '] ' : '[' . ($label ?: $fallbackTag) . '] ';
        KontenGaRecord::create([
            'karyawan_id' => $karyawanId,
            'tanggal' => $tanggal->toDateString(),
            'periode_bulan' => $tanggal->format('Y-m'),
            'jenis' => $jenis,
            'jumlah' => 1,
            'views' => $views,
            'likes' => $likes,
            'nominal_satuan' => $diff,
            'total_nominal' => $diff,
            'judul_atau_link' => $prefix . ($judul ?: '-'),
            'link_konten' => $link,
            'platform' => $platform,
            'status' => 'disetujui',
            'created_by' => Auth::id(),
        ]);

        return $diff;
    }

    public function updateVideoReport(Request $request, KontenGaRecord $record)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'kategori_plan' => ['nullable', 'string', 'max:50'],
            'judul' => ['required', 'string', 'max:180'],
            'nama_tas' => ['nullable', 'string', 'max:80'],
            'platform' => ['nullable', 'string', 'max:30'],
            'link_konten' => ['nullable', 'url', 'max:500'],
            'views' => ['nullable', 'integer', 'min:0'],
            'likes' => ['nullable', 'integer', 'min:0'],
            'karyawan_ids' => ['required', 'array', 'min:1'],
            'karyawan_ids.*' => ['integer', 'exists:karyawan,id'],
        ]);

        $this->deleteVideoGroupAdmin($record);

        $judulFormatted = trim($data['judul']);
        if (!empty(trim((string) ($data['nama_tas'] ?? '')))) {
            $judulFormatted .= ' · Tas: ' . trim($data['nama_tas']);
        }

        $request->merge([
            'jenis' => 'konten',
            'jumlah' => 1,
            'judul' => $judulFormatted,
            'kategori_plan' => $data['kategori_plan'] ?? '',
            'views' => (int) ($data['views'] ?? 0),
            'likes' => (int) ($data['likes'] ?? 0),
        ]);

        $this->storeKontenGa($request);

        return $this->redirectToKontenTab('Laporan video & rincian bonus terkait berhasil diperbarui.', ['tab' => 'laporan']);
    }

    public function destroyVideoReport(KontenGaRecord $record)
    {
        $deleted = $this->deleteVideoGroupAdmin($record);

        return $this->redirectToKontenTab("Laporan video berhasil dihapus ({$deleted} catatan terkait ikut dibersihkan).", ['tab' => 'laporan']);
    }

    private function deleteVideoGroupAdmin(KontenGaRecord $record): int
    {
        $raw = trim((string) ($record->judul_atau_link ?? ''));
        $normalized = strtolower(trim((string) preg_replace('/^\[Bonus[^\]]*\]\s*/i', '', $raw)));
        $tgl = $record->tanggal?->format('Y-m-d');
        $plat = strtolower((string) ($record->platform ?? ''));

        $candidates = KontenGaRecord::whereIn('jenis', ['konten', 'bonus_fyp', 'bonus_likes'])
            ->when($tgl, fn ($q) => $q->whereDate('tanggal', $tgl))
            ->get();

        $idsToDelete = $candidates->filter(function ($r) use ($normalized, $plat) {
            $rNorm = strtolower(trim((string) preg_replace('/^\[Bonus[^\]]*\]\s*/i', '', trim((string) ($r->judul_atau_link ?? '')))));
            $rPlat = strtolower((string) ($r->platform ?? ''));
            return $rNorm === $normalized && $rPlat === $plat;
        })->pluck('id')->all();

        if (!empty($idsToDelete)) {
            return KontenGaRecord::whereIn('id', $idsToDelete)->delete();
        }

        $record->delete();
        return 1;
    }

    public function updateKontenGa(Request $request, KontenGaRecord $record)
    {
        Money::cleanRequest($request, ['nominal_satuan']);
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:konten,bonus_fyp,bonus_likes,tema_konten,tip_ga'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'views' => ['nullable', 'integer', 'min:0'],
            'likes' => ['nullable', 'integer', 'min:0'],
            'nominal_satuan' => ['required', 'integer', 'min:0'],
            'judul' => ['nullable', 'string', 'max:250'],
            'link_konten' => ['nullable', 'url', 'max:500'],
            'platform' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:pending,disetujui,ditolak'],
        ]);

        if ($data['jenis'] === 'bonus_likes') {
            $kar = Karyawan::find($data['karyawan_id']);
            if (!$kar || !$kar->isContentCreator()) {
                return back()->withErrors(['karyawan_id' => 'Bonus Likes hanya berlaku untuk karyawan Content Creator.'])->withInput();
            }
        }

        $tgl = Carbon::parse($data['tanggal']);
        $link = isset($data['link_konten']) ? rtrim(trim((string) $data['link_konten']), '/') : null;
        $link = $link !== '' ? $link : null;

        $record->update([
            'karyawan_id' => $data['karyawan_id'],
            'tanggal' => $tgl->toDateString(),
            'periode_bulan' => $tgl->format('Y-m'),
            'jenis' => $data['jenis'],
            'jumlah' => (int) $data['jumlah'],
            'views' => (int) ($data['views'] ?? 0),
            'likes' => (int) ($data['likes'] ?? 0),
            'nominal_satuan' => (int) $data['nominal_satuan'],
            'total_nominal' => (int) $data['nominal_satuan'] * (int) $data['jumlah'],
            'judul_atau_link' => $data['judul'] ?? null,
            'link_konten' => $link,
            'platform' => $data['platform'] ?? null,
            'status' => $data['status'],
        ]);

        return $this->redirectToKontenTab('Data konten/FYP/GA berhasil diperbarui.', ['tab' => 'bonus']);
    }

    public function destroyKontenGa(KontenGaRecord $record)
    {
        $record->delete();
        return $this->redirectToKontenTab('Data konten/GA dihapus.', ['tab' => 'bonus']);
    }

    public function bulkDestroyKontenGa(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:konten_ga_records,id'],
        ]);

        $deleted = KontenGaRecord::whereIn('id', $data['ids'])->delete();

        return $this->redirectToKontenTab("{$deleted} data konten/bonus berhasil dihapus.", ['tab' => 'bonus']);
    }

    public function resetKontenGa(Request $request)
    {
        $data = $request->validate([
            'tanggal_dari' => ['required', 'date'],
            'tanggal_sampai' => ['required', 'date', 'after_or_equal:tanggal_dari'],
            'karyawan_id' => ['nullable', 'integer', 'exists:karyawan,id'],
            'jenis' => ['nullable', 'in:konten,bonus_fyp,bonus_likes,tema_konten,tip_ga'],
        ]);

        $deleted = KontenGaRecord::whereBetween('tanggal', [$data['tanggal_dari'], $data['tanggal_sampai']])
            ->when(!empty($data['karyawan_id']), fn ($q) => $q->where('karyawan_id', (int) $data['karyawan_id']))
            ->when(!empty($data['jenis']), fn ($q) => $q->where('jenis', $data['jenis']))
            ->delete();

        return $this->redirectToKontenTab("Reset selesai: {$deleted} data konten/bonus dihapus.", ['tab' => 'bonus']);
    }

    private function redirectToKontenTab(string $message, array $extraQuery = [])
    {
        $query = [];
        $prev = url()->previous();
        if ($prev && ($qs = parse_url($prev, PHP_URL_QUERY))) {
            parse_str($qs, $query);
        }
        $query = array_merge($query, $extraQuery);

        if (request()->routeIs('mobile.*') || ($prev && str_contains($prev, '/m/konten'))) {
            return redirect()->route('mobile.konten', $query)->with('success', $message);
        }

        if ($prev && str_contains($prev, '/operasional/host-live/laporan')) {
            $query['tab'] = 'konten';
            return redirect()->route('host-live.laporan.index', $query)->with('success', $message);
        }

        return redirect()->route('konten.index', $query)->with('success', $message);
    }
}
