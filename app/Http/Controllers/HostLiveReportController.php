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
        $views = (int) ($data['views'] ?? 0);

        // Hitung bonus tier FYP otomatis dari AturanKompensasi (FYP-1JT, FYP-100K, FYP-50K)
        $fypBonus = 0;
        $fypLabel = null;
        if ($data['jenis'] === 'konten' && $views >= 50000) {
            if ($views >= 1000000 && ($tier = $kompMap->get('FYP-1JT'))) {
                $fypBonus = (int) $tier->nominal;
                $fypLabel = $tier->nama;
            } elseif ($views >= 100000 && ($tier = $kompMap->get('FYP-100K'))) {
                $fypBonus = (int) $tier->nominal;
                $fypLabel = $tier->nama;
            } elseif ($tier = $kompMap->get('FYP-50K')) {
                $fypBonus = (int) $tier->nominal;
                $fypLabel = $tier->nama;
            }
        }

        foreach ($targetIds as $karId) {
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
                'link_konten' => $data['link_konten'] ?? null,
                'platform' => $data['platform'] ?? null,
                'status' => 'disetujui',
                'created_by' => Auth::id(),
            ]);

            if ($fypBonus > 0) {
                KontenGaRecord::create([
                    'karyawan_id' => $karId,
                    'tanggal' => $tgl->toDateString(),
                    'periode_bulan' => $tgl->format('Y-m'),
                    'jenis' => 'bonus_fyp',
                    'jumlah' => $data['jumlah'],
                    'views' => $views,
                    'nominal_satuan' => $fypBonus,
                    'total_nominal' => $fypBonus * (int) $data['jumlah'],
                    'judul_atau_link' => ($fypLabel ? "[{$fypLabel}] " : '[Bonus FYP] ') . ($judul ?: '-'),
                    'link_konten' => $data['link_konten'] ?? null,
                    'platform' => $data['platform'] ?? null,
                    'status' => 'disetujui',
                    'created_by' => Auth::id(),
                ]);
            }
        }

        $teamCount = $targetIds->count();
        $fypMsg = $fypBonus > 0 ? ' + Bonus FYP otomatis (Rp ' . number_format($fypBonus, 0, ',', '.') . '/org)' : '';
        return redirect()->route('host-live.laporan.index', ['tab' => 'konten'])
            ->with('success', "Rekap {$data['jenis']} berhasil dicatat untuk {$teamCount} anggota tim{$fypMsg}.");
    }

    public function destroyKontenGa(KontenGaRecord $record)
    {
        $record->delete();
        return back()->with('success', 'Data konten/GA dihapus.');
    }
}
