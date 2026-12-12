<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\KategoriSop;
use Illuminate\Http\Request;

class JabatanController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $jabatan = Jabatan::withCount('karyawan')
            ->when($q, fn ($qr) => $qr->where('kode_jabatan', 'like', "%{$q}%")->orWhere('nama_jabatan', 'like', "%{$q}%"))
            ->when($kategori, fn ($qr) => $qr->where('kategori_default', $kategori))
            ->orderBy('kode_jabatan')
            ->get();

        $kategoriList = KategoriSop::where('is_aktif', true)->orderBy('id')->get();
        $kategoriMap = KategoriSop::all()->keyBy('kode');

        return view('master.jabatan.index', compact('jabatan', 'kategoriList', 'kategoriMap', 'q', 'kategori'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_jabatan' => ['required', 'string', 'max:15', 'unique:jabatan,kode_jabatan'],
            'nama_jabatan' => ['required', 'string', 'max:100'],
            'kategori_default' => ['required', 'exists:kategori_sop,kode'],
        ]);
        $data['kode_jabatan'] = strtoupper($data['kode_jabatan']);
        Jabatan::create($data);

        return back()->with('success', 'Jabatan berhasil ditambahkan.');
    }

    public function update(Request $request, Jabatan $jabatan)
    {
        $data = $request->validate([
            'kode_jabatan' => ['required', 'string', 'max:15', 'unique:jabatan,kode_jabatan,' . $jabatan->id],
            'nama_jabatan' => ['required', 'string', 'max:100'],
            'kategori_default' => ['required', 'exists:kategori_sop,kode'],
        ]);
        $data['kode_jabatan'] = strtoupper($data['kode_jabatan']);
        $jabatan->update($data);

        return back()->with('success', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(Jabatan $jabatan)
    {
        $jabatan->delete();
        return back()->with('success', 'Jabatan berhasil dihapus.');
    }
}
