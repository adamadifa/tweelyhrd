<?php

namespace App\Http\Controllers;

use App\Models\HariLaranganIzin;
use App\Models\HariLibur;
use Illuminate\Http\Request;

class KalenderController extends Controller
{
    public function index()
    {
        $libur = HariLibur::orderByDesc('tanggal')->get();
        $larangan = HariLaranganIzin::orderBy('id')->get();

        return view('master.kalender.index', compact('libur', 'larangan'));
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
        $data = $request->validate([
            'nama_aturan' => ['required', 'string', 'max:120'],
            'tipe_aturan' => ['required', 'in:hari_mingguan,tanggal_kembar,tanggal_khusus'],
            'hari_ke' => ['nullable', 'integer', 'between:1,7'],
            'tanggal_khusus' => ['nullable', 'date'],
            'berlaku_untuk' => ['required', 'string', 'max:150'],
            'dikecualikan' => ['nullable', 'string', 'max:200'],
        ]);
        HariLaranganIzin::create($data);

        return back()->with('success', 'Aturan hari larangan izin berhasil ditambahkan.');
    }

    public function destroyLarangan(HariLaranganIzin $larangan)
    {
        $larangan->delete();
        return back()->with('success', 'Aturan larangan izin berhasil dihapus.');
    }
}
