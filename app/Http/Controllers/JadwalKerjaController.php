<?php

namespace App\Http\Controllers;

use App\Models\JadwalKerjaMingguan;
use App\Models\JadwalKerjaTanggal;
use App\Models\JamKerja;
use App\Models\Karyawan;
use App\Support\WorkScheduleResolver;
use Carbon\Carbon;
use Illuminate\Http\Request;

class JadwalKerjaController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'mingguan');
        if (!in_array($tab, ['mingguan', 'tanggal'], true)) {
            $tab = 'mingguan';
        }
        $bulan = $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }
        $karyawanId = $request->query('karyawan_id', '');

        $karyawanList = Karyawan::with(['divisi', 'jabatan'])
            ->whereNotIn('kategori_kerja', array_merge(Karyawan::hostLiveCodes(), Karyawan::contentCreatorCodes()))
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        $jamKerjaList = JamKerja::where('is_aktif', true)->orderBy('jam_masuk')->get();

        $weeklyMap = JadwalKerjaMingguan::with('jamKerja')
            ->get()
            ->groupBy('karyawan_id')
            ->map(fn ($rows) => $rows->keyBy('hari_ke'));

        $start = Carbon::parse($bulan . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $tanggalOverrides = JadwalKerjaTanggal::with(['karyawan.jabatan', 'jamKerja'])
            ->whereDate('tanggal', '>=', $start->toDateString())
            ->whereDate('tanggal', '<=', $end->toDateString())
            ->when($karyawanId, fn ($qr) => $qr->where('karyawan_id', $karyawanId))
            ->orderBy('tanggal')
            ->orderBy('karyawan_id')
            ->get();

        $overridesByDate = $tanggalOverrides->groupBy(fn ($ov) => $ov->tanggal->format('Y-m-d'));
        $selectedKaryawan = $karyawanId ? $karyawanList->firstWhere('id', (int) $karyawanId) : null;
        $selectedScheduleMap = $selectedKaryawan
            ? (WorkScheduleResolver::resolveRangeForEmployees([$selectedKaryawan], $start, $end)[$selectedKaryawan->id] ?? [])
            : [];

        $hariLabels = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        return view('operasional.jadwal_kerja.index', compact(
            'tab',
            'bulan',
            'karyawanId',
            'start',
            'end',
            'karyawanList',
            'jamKerjaList',
            'weeklyMap',
            'tanggalOverrides',
            'overridesByDate',
            'selectedKaryawan',
            'selectedScheduleMap',
            'hariLabels'
        ));
    }

    public function saveMingguan(Request $request)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'hari_ke' => ['required', 'integer', 'min:1', 'max:7'],
            'mode' => ['required', 'in:default,shift,libur'],
            'jam_kerja_id' => ['required_if:mode,shift', 'nullable', 'exists:jam_kerja,id'],
        ]);

        if ($data['mode'] === 'default') {
            JadwalKerjaMingguan::where('karyawan_id', $data['karyawan_id'])
                ->where('hari_ke', $data['hari_ke'])
                ->delete();

            return response()->json(['ok' => true, 'mode' => 'default']);
        }

        $row = JadwalKerjaMingguan::updateOrCreate(
            ['karyawan_id' => $data['karyawan_id'], 'hari_ke' => $data['hari_ke']],
            [
                'jam_kerja_id' => $data['mode'] === 'shift' ? $data['jam_kerja_id'] : null,
                'is_libur' => $data['mode'] === 'libur',
            ]
        );
        $row->load('jamKerja');

        return response()->json([
            'ok' => true,
            'mode' => $data['mode'],
            'label' => $row->is_libur ? 'Libur' : ($row->jamKerja?->nama ?? '-'),
            'jam' => $row->is_libur || !$row->jamKerja ? '' : (substr($row->jamKerja->jam_masuk, 0, 5) . '–' . substr($row->jamKerja->jam_pulang, 0, 5)),
            'jam_kerja_id' => $row->jam_kerja_id,
        ]);
    }

    public function storeTanggal(Request $request)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'mode' => ['required', 'in:shift,libur'],
            'jam_kerja_id' => ['required_if:mode,shift', 'nullable', 'exists:jam_kerja,id'],
            'catatan' => ['nullable', 'string', 'max:150'],
        ]);

        $start = Carbon::parse($data['tanggal_mulai']);
        $end = Carbon::parse($data['tanggal_selesai'] ?: $data['tanggal_mulai']);
        if ($start->diffInDays($end) > 62) {
            return back()->with('error', 'Maksimal rentang override tanggal adalah 62 hari.');
        }

        $count = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            JadwalKerjaTanggal::updateOrCreate(
                ['karyawan_id' => $data['karyawan_id'], 'tanggal' => $d->toDateString()],
                [
                    'jam_kerja_id' => $data['mode'] === 'shift' ? $data['jam_kerja_id'] : null,
                    'is_libur' => $data['mode'] === 'libur',
                    'catatan' => $data['catatan'] ?? null,
                ]
            );
            $count++;
        }

        return redirect()
            ->route('jadwal-kerja.index', [
                'tab' => 'tanggal',
                'bulan' => $start->format('Y-m'),
            ])
            ->with('success', "Berhasil menyimpan jadwal per tanggal untuk {$count} hari.");
    }

    public function destroyTanggal(JadwalKerjaTanggal $jadwal)
    {
        $bulan = $jadwal->tanggal?->format('Y-m') ?? now()->format('Y-m');
        $jadwal->delete();
        return redirect()
            ->route('jadwal-kerja.index', [
                'tab' => 'tanggal',
                'bulan' => $bulan,
            ])
            ->with('success', 'Override jadwal per tanggal dihapus (kembali ke jadwal mingguan/default).');
    }

    public function bulkDestroyTanggal(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:jadwal_kerja_tanggal,id'],
            'bulan' => ['nullable', 'string'],
            'karyawan_id' => ['nullable', 'string'],
        ]);

        $deleted = JadwalKerjaTanggal::whereIn('id', $data['ids'])->delete();

        return redirect()
            ->route('jadwal-kerja.index', array_filter([
                'tab' => 'tanggal',
                'bulan' => $data['bulan'] ?? now()->format('Y-m'),
                'karyawan_id' => $data['karyawan_id'] ?? null,
            ]))
            ->with('success', "Berhasil menghapus {$deleted} override jadwal per tanggal.");
    }
}
