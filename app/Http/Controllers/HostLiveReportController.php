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

class HostLiveReportController extends Controller
{
    public function kontenIndex(Request $request)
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
        $likeTiers = AturanKompensasi::where('kode', 'like', 'LIKE-%')->orderBy('min_views')->get();

        $approved = $kontenRecords->where('status', 'disetujui');
        $stats = [
            'total_konten_bonus' => (int) $approved->sum('total_nominal'),
            'total_fyp' => (int) $approved->where('jenis', 'bonus_fyp')->sum('total_nominal'),
            'total_likes' => (int) $approved->where('jenis', 'bonus_likes')->sum('total_nominal'),
            'total_ga' => (int) $approved->where('jenis', 'tip_ga')->sum('total_nominal'),
            'total_records' => $kontenRecords->count(),
        ];

        return view('operasional.konten.index', compact(
            'tanggalDari',
            'tanggalSampai',
            'karyawanId',
            'periodeLabel',
            'kontenRecords',
            'karyawanList',
            'rateKonten',
            'rateGa',
            'fypTiers',
            'likeTiers',
            'stats'
        ));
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
        $likeTiers = AturanKompensasi::where('kode', 'like', 'LIKE-%')->orderBy('min_views')->get();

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
            'likeTiers',
            'stats'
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
        $defaultNominal = match ($data['jenis']) {
            'konten' => (int) ($kompMap->get('BONUS-KONTEN-HOST')?->nominal ?? 5000),
            'tip_ga' => (int) ($kompMap->get('TIP-GA')?->nominal ?? 25000),
            'bonus_fyp', 'bonus_likes' => 50000,
            default => 0,
        };

        $hasManualNominal = isset($data['nominal_satuan']) && $data['nominal_satuan'] !== '';
        $nominalSatuan = $hasManualNominal
            ? (int) $data['nominal_satuan']
            : $defaultNominal;

        $tgl = Carbon::parse($data['tanggal']);
        $judul = $data['judul'] ?? $data['judul_atau_link'] ?? null;
        $link = isset($data['link_konten']) ? rtrim(trim((string) $data['link_konten']), '/') : null;
        $link = $link !== '' ? $link : null;
        $views = (int) ($data['views'] ?? 0);
        $likes = (int) ($data['likes'] ?? 0);

        [$fypBonus, $fypLabel] = $data['jenis'] === 'konten'
            ? $this->resolveTierByPrefix($views, $kompMap, 'FYP-')
            : [0, null];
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

            if ($fypBonus > 0) {
                $totalFypNew += $this->createBonusDiffIfEligible(
                    $karId,
                    $tgl,
                    $views,
                    $likes,
                    $fypBonus * (int) $data['jumlah'],
                    'bonus_fyp',
                    $fypLabel,
                    'Bonus FYP',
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
            [$likeBonus, $likeLabel] = $this->resolveTierByPrefix($maxLikes, $kompMap, 'LIKE-');

            if ($fypBonus <= 0 && $likeBonus <= 0) {
                continue;
            }

            $sample = $group->first();
            $judul = $sample->judul_atau_link ?: ($meta['title'] ?? null);
            $platform = $sample->platform ?: ($meta['platform'] ?? null);

            foreach ($group->pluck('karyawan_id')->unique() as $karId) {
                $karIdInt = (int) $karId;
                if ($fypBonus > 0) {
                    $addedFyp = $this->createBonusDiffIfEligible(
                        $karIdInt,
                        $bonusDate,
                        $maxViews,
                        $maxLikes,
                        $fypBonus,
                        'bonus_fyp',
                        $fypLabel,
                        'Bonus FYP',
                        $judul,
                        $link,
                        $platform
                    );
                    if ($addedFyp > 0) {
                        $fypCreatedCount++;
                        $fypCreatedNominal += $addedFyp;
                    }
                }

                $kar = $karMap->get($karIdInt);
                if ($kar && $kar->isContentCreator() && $likeBonus > 0) {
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

    public function saveLikeTiers(Request $request)
    {
        $this->saveTiersByPrefix($request, 'LIKE-', 'likes', 'per konten (CC)');

        return $this->redirectToKontenTab('Pengaturan tier minimal likes & bonus Content Creator berhasil disimpan.');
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

        return $this->redirectToKontenTab('Data konten/FYP/GA berhasil diperbarui.');
    }

    public function destroyKontenGa(KontenGaRecord $record)
    {
        $record->delete();
        return $this->redirectToKontenTab('Data konten/GA dihapus.');
    }

    public function bulkDestroyKontenGa(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:konten_ga_records,id'],
        ]);

        $deleted = KontenGaRecord::whereIn('id', $data['ids'])->delete();

        return $this->redirectToKontenTab("{$deleted} data konten/bonus berhasil dihapus.");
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

        return $this->redirectToKontenTab("Reset selesai: {$deleted} data konten/bonus dihapus.");
    }

    private function redirectToKontenTab(string $message, array $extraQuery = [])
    {
        $query = [];
        $prev = url()->previous();
        if ($prev && ($qs = parse_url($prev, PHP_URL_QUERY))) {
            parse_str($qs, $query);
        }
        $query = array_merge($query, $extraQuery);

        if ($prev && str_contains($prev, '/operasional/host-live/laporan')) {
            $query['tab'] = 'konten';
            return redirect()->route('host-live.laporan.index', $query)->with('success', $message);
        }

        unset($query['tab']);
        return redirect()->route('konten.index', $query)->with('success', $message);
    }
}
