<?php

namespace App\Http\Controllers;

use App\Models\HostLiveReport;
use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\Karyawan;
use App\Models\KontenGaRecord;
use App\Models\KpiOmsetPerusahaan;
use App\Models\KpiPenilaian;
use App\Models\KpiPenilaianItem;
use App\Models\KpiTemplate;
use App\Models\KpiTemplateItem;
use App\Models\PayrollPeriod;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Support\Policy;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KpiController extends Controller
{
    public function templates()
    {
        $templates = KpiTemplate::with(['jabatan', 'items' => fn ($q) => $q->orderBy('id')])
            ->orderBy('jabatan_id')
            ->get();

        return view('kpi.templates', compact('templates'));
    }

    public function showTemplate(KpiTemplate $template)
    {
        $template->load(['jabatan', 'items' => fn ($q) => $q->orderBy('id')]);

        return view('kpi.template-detail', compact('template'));
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'kpi_template_id' => ['required', 'exists:kpi_templates,id'],
            'nama_indikator' => ['required', 'string', 'max:150'],
            'bobot' => ['required', 'numeric', 'min:0', 'max:100'],
            'target' => ['required', 'numeric', 'min:0'],
            'satuan' => ['required', 'string', 'max:30'],
            'jenis_target' => ['required', 'in:minimal,maksimal'],
            'batas_skor' => ['required', 'in:cap_100,unlimited'],
            'sumber_data' => ['required', 'in:manual,absensi_telat,absensi_hadir,host_live_qty,host_live_konten,host_live_tap,host_live_ga,host_kosong,host_hadir,penjualan_perusahaan'],
        ]);

        if ($msg = $this->validateMaxBobot((int) $data['kpi_template_id'], (float) $data['bobot'])) {
            return back()->withInput()->with('error', $msg);
        }

        $data['is_aktif'] = true;
        KpiTemplateItem::create($data);

        return back()->with('success', 'Indikator KPI berhasil ditambahkan.');
    }

    public function updateItem(Request $request, KpiTemplateItem $item)
    {
        $data = $request->validate([
            'nama_indikator' => ['required', 'string', 'max:150'],
            'bobot' => ['required', 'numeric', 'min:0', 'max:100'],
            'target' => ['required', 'numeric', 'min:0'],
            'satuan' => ['required', 'string', 'max:30'],
            'jenis_target' => ['required', 'in:minimal,maksimal'],
            'batas_skor' => ['required', 'in:cap_100,unlimited'],
            'sumber_data' => ['required', 'in:manual,absensi_telat,absensi_hadir,host_live_qty,host_live_konten,host_live_tap,host_live_ga,host_kosong,host_hadir,penjualan_perusahaan'],
        ]);

        if ($item->is_aktif && ($msg = $this->validateMaxBobot((int) $item->kpi_template_id, (float) $data['bobot'], (int) $item->id))) {
            return back()->withInput()->with('error', $msg);
        }

        $item->update($data);

        return back()->with('success', 'Indikator KPI diperbarui.');
    }

    public function toggleItem(KpiTemplateItem $item)
    {
        if (!$item->is_aktif && ($msg = $this->validateMaxBobot((int) $item->kpi_template_id, (float) $item->bobot, (int) $item->id))) {
            return back()->with('error', $msg);
        }

        $item->update(['is_aktif' => !$item->is_aktif]);
        return back()->with('success', 'Status indikator KPI diperbarui.');
    }

    private function validateMaxBobot(int $templateId, float $newBobot, ?int $excludeItemId = null): ?string
    {
        $existingBobot = (float) KpiTemplateItem::where('kpi_template_id', $templateId)
            ->where('is_aktif', true)
            ->when($excludeItemId, fn ($q) => $q->where('id', '!=', $excludeItemId))
            ->sum('bobot');

        if ($existingBobot + $newBobot > 100.001) {
            $sisa = max(0, round(100 - $existingBobot, 1));
            $sisaLabel = rtrim(rtrim(number_format($sisa, 1, '.', ''), '0'), '.');
            return "Total bobot aktif tidak boleh melebihi 100%. Sisa bobot tersedia: {$sisaLabel}%.";
        }

        return null;
    }

    public function destroyItem(KpiTemplateItem $item)
    {
        $item->delete();
        return back()->with('success', 'Indikator KPI dihapus.');
    }

    public function penilaian(Request $request)
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));

        $penilaianList = KpiPenilaian::with(['karyawan.jabatan', 'karyawan.divisi', 'items'])
            ->where('periode_bulan', $bulan)
            ->orderByDesc('skor_akhir')
            ->get();

        $stats = [
            'total_dinilai' => $penilaianList->count(),
            'rata_rata' => $penilaianList->count() > 0 ? round($penilaianList->avg('skor_akhir'), 2) : 0,
            'grade_a' => $penilaianList->where('grade', 'A')->count(),
            'tertinggi' => $penilaianList->max('skor_akhir') ?? 0,
        ];

        $omset = KpiOmsetPerusahaan::where('periode_bulan', $bulan)->first();

        return view('kpi.penilaian', compact('bulan', 'penilaianList', 'stats', 'omset'));
    }

    public function storeOmsetPerusahaan(Request $request)
    {
        $data = $request->validate([
            'periode_bulan' => ['required', 'date_format:Y-m'],
            'total_penjualan_pcs' => ['required', 'integer', 'min:0'],
            'target_penjualan_pcs' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);

        KpiOmsetPerusahaan::updateOrCreate(
            ['periode_bulan' => $data['periode_bulan']],
            $data
        );

        return redirect()->route('kpi.penilaian.index', ['bulan' => $data['periode_bulan']])
            ->with('success', 'Penjualan perusahaan bulanan disimpan. Klik Generate Penilaian untuk sinkron ke KPI staff.');
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
        ]);
        $bulan = $data['bulan'];
        $start = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $templates = KpiTemplate::with(['items' => fn ($q) => $q->where('is_aktif', true)])
            ->where('is_aktif', true)
            ->get()
            ->keyBy('jabatan_id');

        $karyawanList = Karyawan::where('is_aktif', true)->whereNotNull('jabatan_id')->get();
        $period = PayrollPeriod::where('kode_periode', $bulan)->first();

        $hariLiburMingguan = Policy::int('hari_libur_mingguan', 7);
        $hariKerjaBulan = 0;
        foreach (CarbonPeriod::create($start, $end) as $dt) {
            if ((int) $dt->dayOfWeekIso !== $hariLiburMingguan) {
                $hariKerjaBulan++;
            }
        }
        $hariKerjaBulan = max(1, $hariKerjaBulan);
        $omsetBulan = KpiOmsetPerusahaan::where('periode_bulan', $bulan)->first();

        DB::transaction(function () use ($bulan, $start, $end, $templates, $karyawanList, $period, $hariKerjaBulan, $omsetBulan) {
            foreach ($karyawanList as $kar) {
                $tpl = $templates->get($kar->jabatan_id);
                if (!$tpl || $tpl->items->isEmpty()) {
                    continue;
                }

                $penilaian = KpiPenilaian::firstOrCreate(
                    ['karyawan_id' => $kar->id, 'periode_bulan' => $bulan],
                    ['kpi_template_id' => $tpl->id, 'dinilai_oleh' => Auth::id()]
                );

                $existingManual = $penilaian->items->keyBy('kpi_template_item_id');
                $penilaian->items()->delete();

                $skorAkhir = 0;
                foreach ($tpl->items as $item) {
                    $target = (float) $item->target;
                    if ($item->sumber_data === 'absensi_hadir' && !$kar->isContentCreator()) {
                        $target = (float) $hariKerjaBulan;
                    } elseif ($item->sumber_data === 'penjualan_perusahaan' && $omsetBulan) {
                        $target = (float) $omsetBulan->target_penjualan_pcs;
                    }

                    $bobot = (float) ($existingManual->get($item->id)?->bobot ?? $item->bobot);
                    $realisasi = $this->ambilRealisasiOtomatis($kar->id, $item->sumber_data, $bulan, $start, $end, $existingManual->get($item->id)?->realisasi ?? 0, $omsetBulan);
                    $skor = $this->hitungSkor((float) $realisasi, $target, $item->jenis_target, $item->batas_skor);
                    $terbobot = round(($skor * $bobot) / 100, 2);
                    $skorAkhir += $terbobot;

                    KpiPenilaianItem::create([
                        'kpi_penilaian_id' => $penilaian->id,
                        'kpi_template_item_id' => $item->id,
                        'nama_indikator' => $item->nama_indikator,
                        'bobot' => $bobot,
                        'target' => $target,
                        'realisasi' => $realisasi,
                        'skor' => $skor,
                        'skor_terbobot' => $terbobot,
                    ]);
                }

                $grade = $this->tentukanGrade($skorAkhir);
                $penilaian->update([
                    'kpi_template_id' => $tpl->id,
                    'skor_akhir' => round($skorAkhir, 2),
                    'grade' => $grade,
                    'dinilai_oleh' => Auth::id(),
                ]);

                if ($period) {
                    SlipGaji::where('payroll_period_id', $period->id)
                        ->where('karyawan_id', $kar->id)
                        ->where('status', 'draft')
                        ->update(['nilai_kpi' => round($skorAkhir, 2)]);
                }
            }
        });

        return redirect()->route('kpi.penilaian.index', ['bulan' => $bulan])
            ->with('success', "Penilaian KPI periode {$bulan} berhasil di-generate & disinkronkan ke Payroll.");
    }

    public function updatePenilaian(Request $request, KpiPenilaian $penilaian)
    {
        $realisasiInput = $request->input('realisasi', []);
        $bobotInput = $request->input('bobot', []);
        $penilaian->load(['items', 'template.items']);
        $tplItems = $penilaian->template?->items->keyBy('id') ?? collect();

        $skorAkhir = 0;
        foreach ($penilaian->items as $it) {
            $val = isset($realisasiInput[$it->id]) ? (float) $realisasiInput[$it->id] : (float) $it->realisasi;
            $bobot = isset($bobotInput[$it->id]) ? (float) $bobotInput[$it->id] : (float) $it->bobot;
            $tplIt = $tplItems->get($it->kpi_template_item_id);
            $jenis = $tplIt?->jenis_target ?? 'minimal';
            $batas = $tplIt?->batas_skor ?? 'cap_100';

            $skor = $this->hitungSkor($val, (float) $it->target, $jenis, $batas);
            $terbobot = round(($skor * $bobot) / 100, 2);
            $skorAkhir += $terbobot;

            $it->update([
                'bobot' => $bobot,
                'realisasi' => $val,
                'skor' => $skor,
                'skor_terbobot' => $terbobot,
            ]);
        }

        $penilaian->update([
            'skor_akhir' => round($skorAkhir, 2),
            'grade' => $this->tentukanGrade($skorAkhir),
            'catatan' => $request->input('catatan'),
        ]);

        $period = PayrollPeriod::where('kode_periode', $penilaian->periode_bulan)->first();
        if ($period) {
            SlipGaji::where('payroll_period_id', $period->id)
                ->where('karyawan_id', $penilaian->karyawan_id)
                ->where('status', 'draft')
                ->update(['nilai_kpi' => round($skorAkhir, 2)]);
        }

        return back()->with('success', 'Realisasi KPI diperbarui & tersinkron ke slip gaji.');
    }

    private function ambilRealisasiOtomatis(int $karyawanId, string $sumber, string $bulan, Carbon $start, Carbon $end, float $fallback, ?KpiOmsetPerusahaan $omset = null): float
    {
        return match ($sumber) {
            'absensi_hadir' => (float) (
                Presensi::where('karyawan_id', $karyawanId)->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])->where('status', 'hadir')->count()
                + 0.5 * Presensi::where('karyawan_id', $karyawanId)->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])->where('status', 'setengah_hari')->count()
            ),
            'absensi_telat' => (float) Presensi::where('karyawan_id', $karyawanId)
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->sum('menit_telat'),
            'host_live_qty' => (float) HostLiveReport::where('karyawan_id', $karyawanId)
                ->where('status', 'disetujui')
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->sum('qty_efektif'),
            'host_live_tap' => (float) HostLiveReport::where('karyawan_id', $karyawanId)
                ->where('status', 'disetujui')
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->sum('tap_layar'),
            'host_live_konten' => (float) KontenGaRecord::where('karyawan_id', $karyawanId)
                ->where('periode_bulan', $bulan)
                ->where('jenis', 'konten')
                ->sum('jumlah'),
            'host_live_ga' => (float) KontenGaRecord::where('karyawan_id', $karyawanId)
                ->where('periode_bulan', $bulan)
                ->where('jenis', 'tip_ga')
                ->sum('jumlah'),
            'host_kosong' => (float) HostSchedule::where('karyawan_id', $karyawanId)
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->where('status', 'kosong')
                ->count(),
            'host_hadir' => (function () use ($karyawanId, $start, $end) {
                $masuk = HostLiveSession::where('karyawan_id', $karyawanId)
                    ->whereDate('tanggal', '>=', $start->toDateString())
                    ->whereDate('tanggal', '<=', $end->toDateString())
                    ->count();
                $kosong = HostSchedule::where('karyawan_id', $karyawanId)
                    ->whereDate('tanggal', '>=', $start->toDateString())
                    ->whereDate('tanggal', '<=', $end->toDateString())
                    ->where('status', 'kosong')
                    ->count();
                $total = $masuk + $kosong;
                return $total > 0 ? round(($masuk / $total) * 100, 2) : 100.0;
            })(),
            'penjualan_perusahaan' => (float) ($omset?->total_penjualan_pcs ?? $fallback),
            default => $fallback,
        };
    }

    private function hitungSkor(float $realisasi, float $target, string $jenis, string $batas): float
    {
        if ($jenis === 'maksimal') {
            $mode = Policy::get('kpi_mode_target_maksimal', 'proporsional_selisih');
            if ($mode === 'biner_100_0') {
                return $realisasi <= $target ? 100.0 : 0.0;
            }
            if ($target <= 0) {
                return $realisasi <= 0 ? 100.0 : 0.0;
            }
            // Rumus SOP F3: max(0, ((target - realisasi) / target) * 100)
            return max(0.0, round((($target - $realisasi) / $target) * 100.0, 2));
        }

        if ($target <= 0) {
            return 100.0;
        }
        $raw = ($realisasi / $target) * 100.0;
        return $batas === 'cap_100' ? min(100.0, round($raw, 2)) : round($raw, 2);
    }

    private function tentukanGrade(float $skor): string
    {
        return match (true) {
            $skor >= 90 => 'A',
            $skor >= 80 => 'B',
            $skor >= 70 => 'C',
            default => 'D',
        };
    }
}
