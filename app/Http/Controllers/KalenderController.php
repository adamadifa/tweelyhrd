<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\HariLaranganIzin;
use App\Models\HariLibur;
use App\Models\Jabatan;
use App\Models\KategoriSop;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KalenderController extends Controller
{
    public function index()
    {
        $libur = HariLibur::orderByDesc('tanggal')->get();
        $larangan = HariLaranganIzin::orderBy('id')->get();
        $kategoriList = KategoriSop::where('is_aktif', true)->orderBy('id')->get();
        $divisiList = Divisi::orderBy('nama_divisi')->get();
        $jabatanList = Jabatan::orderBy('nama_jabatan')->get();

        return view('master.kalender.index', compact('libur', 'larangan', 'kategoriList', 'divisiList', 'jabatanList'));
    }

    public function storeLibur(Request $request)
    {
        $payload = $this->validateLiburPayload($request);
        $batchCode = 'LBR-' . strtoupper(Str::random(8));
        $count = $this->saveLiburBatch($payload, $batchCode);

        $msg = $count > 1
            ? "Hari libur berhasil ditambahkan ({$count} hari · Batch {$batchCode})."
            : 'Hari libur berhasil ditambahkan.';

        return back()->with('success', $msg);
    }

    public function updateLibur(Request $request, HariLibur $hariLibur)
    {
        $payload = $this->validateLiburPayload($request);
        $batchCode = $hariLibur->batch_code ?: ('LBR-' . strtoupper(Str::random(8)));

        if ($hariLibur->batch_code) {
            HariLibur::where('batch_code', $hariLibur->batch_code)->delete();
        } else {
            $hariLibur->delete();
        }

        $count = $this->saveLiburBatch($payload, $batchCode);

        return back()->with('success', "Hari libur berhasil diperbarui ({$count} hari).");
    }

    public function toggleLiburBatch(string $batchCode)
    {
        $rows = HariLibur::where('batch_code', $batchCode)->get();
        if ($rows->isEmpty()) {
            return back()->with('error', 'Batch hari libur tidak ditemukan.');
        }

        $newState = !$rows->first()->is_aktif;
        HariLibur::where('batch_code', $batchCode)->update(['is_aktif' => $newState]);

        return back()->with('success', 'Status batch hari libur diubah menjadi ' . ($newState ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function destroyLiburBatch(string $batchCode)
    {
        $deleted = HariLibur::where('batch_code', $batchCode)->delete();
        return back()->with('success', "Batch hari libur berhasil dihapus ({$deleted} hari).");
    }

    public function bulkDestroyLibur(Request $request)
    {
        $data = $request->validate([
            'keys' => ['required', 'array', 'min:1'],
            'keys.*' => ['string', 'max:60'],
        ]);

        $batchCodes = [];
        $ids = [];
        foreach ($data['keys'] as $key) {
            if (str_starts_with($key, 'batch:')) {
                $batchCodes[] = substr($key, 6);
            } elseif (str_starts_with($key, 'id:')) {
                $ids[] = (int) substr($key, 3);
            }
        }

        $deleted = 0;
        if (!empty($batchCodes)) {
            $deleted += HariLibur::whereIn('batch_code', $batchCodes)->delete();
        }
        if (!empty($ids)) {
            $deleted += HariLibur::whereIn('id', $ids)->delete();
        }

        return back()->with('success', "{$deleted} data hari libur berhasil dihapus.");
    }

    public function bulkDestroyLarangan(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:hari_larangan_izin,id'],
        ]);

        $deleted = HariLaranganIzin::whereIn('id', $data['ids'])->delete();
        return back()->with('success', "{$deleted} aturan larangan izin berhasil dihapus.");
    }

    private function validateLiburPayload(Request $request): array
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal'],
            'nama_libur' => ['required', 'string', 'max:120'],
            'cakupan_karyawan' => ['required', 'in:semua,kecuali_host,staff_kantor_saja,kustom'],
            'target_khusus' => ['required_if:cakupan_karyawan,kustom', 'nullable'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);

        $targetKhusus = null;
        if ($data['cakupan_karyawan'] === 'kustom' && !empty($data['target_khusus'])) {
            $targetKhusus = is_array($data['target_khusus'])
                ? implode(', ', array_filter(array_map('trim', $data['target_khusus'])))
                : trim((string) $data['target_khusus']);
        }

        return [
            'tanggal' => $data['tanggal'],
            'tanggal_selesai' => $data['tanggal_selesai'] ?: $data['tanggal'],
            'nama_libur' => $data['nama_libur'],
            'cakupan_karyawan' => $data['cakupan_karyawan'],
            'target_khusus' => $targetKhusus !== '' ? $targetKhusus : null,
            'keterangan' => $data['keterangan'] ?? null,
        ];
    }

    private function saveLiburBatch(array $payload, string $batchCode): int
    {
        $count = 0;
        foreach (CarbonPeriod::create($payload['tanggal'], $payload['tanggal_selesai']) as $tgl) {
            HariLibur::updateOrCreate(
                [
                    'tanggal' => $tgl->toDateString(),
                    'nama_libur' => $payload['nama_libur'],
                ],
                [
                    'batch_code' => $batchCode,
                    'cakupan_karyawan' => $payload['cakupan_karyawan'],
                    'target_khusus' => $payload['target_khusus'],
                    'keterangan' => $payload['keterangan'],
                    'is_aktif' => true,
                ]
            );
            $count++;
        }

        return $count;
    }

    public function destroyLibur(HariLibur $hariLibur)
    {
        $hariLibur->delete();
        return back()->with('success', 'Hari libur berhasil dihapus.');
    }

    public function storeLarangan(Request $request)
    {
        HariLaranganIzin::create($this->validateLaranganPayload($request));

        return back()->with('success', 'Aturan hari larangan izin berhasil ditambahkan.');
    }

    public function updateLarangan(Request $request, HariLaranganIzin $larangan)
    {
        $larangan->update($this->validateLaranganPayload($request));

        return back()->with('success', 'Aturan hari larangan izin berhasil diperbarui.');
    }

    private function validateLaranganPayload(Request $request): array
    {
        $data = $request->validate([
            'nama_aturan' => ['required', 'string', 'max:120'],
            'tipe_aturan' => ['required', 'in:hari_mingguan,tanggal_kembar,tanggal_khusus'],
            'hari_ke' => ['required_if:tipe_aturan,hari_mingguan', 'nullable', 'integer', 'between:1,7'],
            'tanggal_khusus' => ['required_if:tipe_aturan,tanggal_khusus', 'nullable', 'date'],
            'berlaku_untuk' => ['required'],
            'dikecualikan' => ['nullable'],
        ]);

        $berlaku = is_array($data['berlaku_untuk'])
            ? implode(', ', array_filter(array_map('trim', $data['berlaku_untuk'])))
            : trim((string) $data['berlaku_untuk']);

        $dikecualikan = null;
        if (!empty($data['dikecualikan'])) {
            $dikecualikan = is_array($data['dikecualikan'])
                ? implode(', ', array_filter(array_map('trim', $data['dikecualikan'])))
                : trim((string) $data['dikecualikan']);
        }

        return [
            'nama_aturan' => $data['nama_aturan'],
            'tipe_aturan' => $data['tipe_aturan'],
            'hari_ke' => $data['tipe_aturan'] === 'hari_mingguan' ? (int) $data['hari_ke'] : null,
            'tanggal_khusus' => $data['tipe_aturan'] === 'tanggal_khusus' ? $data['tanggal_khusus'] : null,
            'berlaku_untuk' => mb_substr($berlaku, 0, 150),
            'dikecualikan' => $dikecualikan !== '' && $dikecualikan !== null ? mb_substr($dikecualikan, 0, 200) : null,
        ];
    }

    public function destroyLarangan(HariLaranganIzin $larangan)
    {
        $larangan->delete();
        return back()->with('success', 'Aturan larangan izin berhasil dihapus.');
    }
}
