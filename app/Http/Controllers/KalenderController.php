<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use App\Models\HariLaranganIzin;
use App\Models\HariLibur;
use App\Models\Jabatan;
use App\Models\KategoriSop;
use Illuminate\Http\Request;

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
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'nama_libur' => ['required', 'string', 'max:120'],
            'cakupan_karyawan' => ['required', 'in:semua,kecuali_host,staff_kantor_saja'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);
        HariLibur::create($data);

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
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
