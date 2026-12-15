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

        $kontenRecords = KontenGaRecord::with('karyawan')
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
            'jenis' => ['required', 'in:konten,bonus_fyp,tema_konten,tip_ga'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'views' => ['nullable', 'integer', 'min:0'],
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
            'bonus_fyp' => 50000,
            default => 0,
        };

        $nominalSatuan = isset($data['nominal_satuan']) && $data['nominal_satuan'] !== ''
            ? (int) $data['nominal_satuan']
            : $defaultNominal;

        $tgl = Carbon::parse($data['tanggal']);
        $judul = $data['judul'] ?? $data['judul_atau_link'] ?? null;
        $link = isset($data['link_konten']) ? rtrim(trim((string) $data['link_konten']), '/') : null;
        $link = $link !== '' ? $link : null;
        $views = (int) ($data['views'] ?? 0);

        [$fypBonus, $fypLabel] = $data['jenis'] === 'konten'
            ? $this->resolveFypTier($views, $kompMap)
            : [0, null];

        $totalFypNew = 0;
        foreach ($targetIds as $karId) {
            $existingKonten = ($data['jenis'] === 'konten' && $link)
                ? KontenGaRecord::where('karyawan_id', $karId)
                    ->where('link_konten', $link)
                    ->where('jenis', 'konten')
                    ->first()
                : null;

            if ($existingKonten) {
                if ($views > (int) $existingKonten->views) {
                    $existingKonten->update(['views' => $views]);
                }
            } else {
                KontenGaRecord::create([
                    'karyawan_id' => $karId,
                    'tanggal' => $tgl->toDateString(),
                    'periode_bulan' => $tgl->format('Y-m'),
                    'jenis' => $data['jenis'],
                    'jumlah' => $data['jumlah'],
                    'views' => $views,
                    'nominal_satuan' => $nominalSatuan,
                    'total_nominal' => $nominalSatuan * (int) $data['jumlah'],
                    'judul_atau_link' => $judul,
                    'link_konten' => $link,
                    'platform' => $data['platform'] ?? null,
                    'status' => 'disetujui',
                    'created_by' => Auth::id(),
                ]);
            }

            if ($fypBonus > 0) {
                $totalFypNew += $this->createFypDiffIfEligible(
                    $karId,
                    $tgl,
                    $views,
                    $fypBonus * (int) $data['jumlah'],
                    $fypLabel,
                    $judul,
                    $link,
                    $data['platform'] ?? null
                );
            }
        }

        $teamCount = $targetIds->count();
        $fypMsg = $totalFypNew > 0 ? ' + Bonus/selisih FYP otomatis (Total Rp ' . number_format($totalFypNew, 0, ',', '.') . ')' : '';
        return redirect()->route('host-live.laporan.index', ['tab' => 'konten'])
            ->with('success', "Rekap {$data['jenis']} berhasil diproses untuk {$teamCount} anggota tim{$fypMsg}.");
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

        foreach ($records->groupBy('link_konten') as $link => $group) {
            $linksChecked++;
            $meta = VideoMetadataFetcher::fetch($link, true);
            $latestViews = (!empty($meta['ok']) && isset($meta['views'])) ? (int) $meta['views'] : 0;

            foreach ($group as $rec) {
                $effectiveViews = max((int) $rec->views, $latestViews);
                if ($effectiveViews > (int) $rec->views) {
                    $rec->update([
                        'views' => $effectiveViews,
                        'platform' => $rec->platform ?: ($meta['platform'] ?? null),
                    ]);
                    $updatedViews++;
                }
            }

            $maxViews = max($latestViews, (int) $group->max('views'));
            [$fypBonus, $fypLabel] = $this->resolveFypTier($maxViews, $kompMap);
            if ($fypBonus <= 0) {
                continue;
            }

            $sample = $group->first();
            foreach ($group->pluck('karyawan_id')->unique() as $karId) {
                $added = $this->createFypDiffIfEligible(
                    (int) $karId,
                    $bonusDate,
                    $maxViews,
                    $fypBonus,
                    $fypLabel,
                    $sample->judul_atau_link ?: ($meta['title'] ?? null),
                    $link,
                    $sample->platform ?: ($meta['platform'] ?? null)
                );
                if ($added > 0) {
                    $fypCreatedCount++;
                    $fypCreatedNominal += $added;
                }
            }
        }

        return redirect()->route('host-live.laporan.index', [
            'tab' => 'konten',
            'tanggal_dari' => $data['tanggal_dari'],
            'tanggal_sampai' => $data['tanggal_sampai'],
        ])->with('success', "Dicek {$linksChecked} link: {$updatedViews} record views diperbarui, {$fypCreatedCount} bonus FYP baru/selisih dibuat (Total Rp " . number_format($fypCreatedNominal, 0, ',', '.') . ').');
    }

    public function saveFypTiers(Request $request)
    {
        $tiersInput = (array) $request->input('tiers', []);
        foreach ($tiersInput as $id => $row) {
            $tier = AturanKompensasi::where('kode', 'like', 'FYP-%')->find($id);
            if (!$tier) {
                continue;
            }
            $nominalClean = (int) preg_replace('/[^0-9]/', '', (string) ($row['nominal'] ?? 0));
            $minViewsClean = (int) preg_replace('/[^0-9]/', '', (string) ($row['min_views'] ?? 0));
            $tier->update([
                'nama_aturan' => trim((string) ($row['nama_aturan'] ?? $tier->nama_aturan)),
                'min_views' => max(1, $minViewsClean),
                'nominal' => max(0, $nominalClean),
                'is_aktif' => !empty($row['is_aktif']),
                'keterangan' => 'Tier views ≥ ' . number_format(max(1, $minViewsClean), 0, ',', '.'),
            ]);
        }

        $newNama = trim((string) $request->input('new_nama_aturan', ''));
        $newMinViews = (int) preg_replace('/[^0-9]/', '', (string) $request->input('new_min_views', ''));
        $newNominal = (int) preg_replace('/[^0-9]/', '', (string) $request->input('new_nominal', ''));
        if ($newNama !== '' && $newMinViews > 0) {
            $kode = 'FYP-' . $newMinViews;
            if (AturanKompensasi::where('kode', $kode)->exists()) {
                $kode .= '-' . time();
            }
            AturanKompensasi::create([
                'kode' => $kode,
                'nama_aturan' => $newNama,
                'jenis' => 'bonus',
                'nominal' => max(0, $newNominal),
                'satuan' => 'per konten',
                'toleransi' => 0,
                'min_views' => $newMinViews,
                'keterangan' => 'Tier views ≥ ' . number_format($newMinViews, 0, ',', '.'),
                'is_aktif' => true,
            ]);
        }

        return redirect()->route('host-live.laporan.index', ['tab' => 'konten'])
            ->with('success', 'Pengaturan tier minimal views & bonus FYP berhasil disimpan.');
    }

    private function resolveFypTier(int $views, $kompMap): array
    {
        $tiers = $kompMap->filter(fn ($k) => str_starts_with((string) $k->kode, 'FYP-') && (int) $k->min_views > 0)
            ->sortByDesc('min_views');

        foreach ($tiers as $tier) {
            if ($views >= (int) $tier->min_views) {
                return [(int) $tier->nominal, $tier->nama_aturan ?? $tier->kode];
            }
        }

        return [0, null];
    }

    private function createFypDiffIfEligible(
        int $karyawanId,
        Carbon $tanggal,
        int $views,
        int $targetBonus,
        ?string $fypLabel,
        ?string $judul,
        ?string $link,
        ?string $platform
    ): int {
        $alreadyPaid = $link
            ? (int) KontenGaRecord::where('karyawan_id', $karyawanId)
                ->where('link_konten', $link)
                ->where('jenis', 'bonus_fyp')
                ->where('status', '!=', 'ditolak')
                ->sum('total_nominal')
            : 0;

        $diff = max(0, $targetBonus - $alreadyPaid);
        if ($diff <= 0) {
            return 0;
        }

        $prefix = $alreadyPaid > 0 ? '[Upgrade ' . ($fypLabel ?: 'FYP') . '] ' : '[' . ($fypLabel ?: 'Bonus FYP') . '] ';
        KontenGaRecord::create([
            'karyawan_id' => $karyawanId,
            'tanggal' => $tanggal->toDateString(),
            'periode_bulan' => $tanggal->format('Y-m'),
            'jenis' => 'bonus_fyp',
            'jumlah' => 1,
            'views' => $views,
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
            'jenis' => ['required', 'in:konten,bonus_fyp,tema_konten,tip_ga'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'views' => ['nullable', 'integer', 'min:0'],
            'nominal_satuan' => ['required', 'integer', 'min:0'],
            'judul' => ['nullable', 'string', 'max:250'],
            'link_konten' => ['nullable', 'url', 'max:500'],
            'platform' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:pending,disetujui,ditolak'],
        ]);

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
            'nominal_satuan' => (int) $data['nominal_satuan'],
            'total_nominal' => (int) $data['nominal_satuan'] * (int) $data['jumlah'],
            'judul_atau_link' => $data['judul'] ?? null,
            'link_konten' => $link,
            'platform' => $data['platform'] ?? null,
            'status' => $data['status'],
        ]);

        return back()->with('success', 'Data konten/FYP/GA berhasil diperbarui.');
    }

    public function destroyKontenGa(KontenGaRecord $record)
    {
        $record->delete();
        return back()->with('success', 'Data konten/GA dihapus.');
    }
}
