<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use Illuminate\Http\Request;

class CabangController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $cabang = Cabang::withCount('karyawan')
            ->when($q, fn ($qr) => $qr->where('kode_cabang', 'like', "%{$q}%")->orWhere('nama_cabang', 'like', "%{$q}%")->orWhere('alamat_cabang', 'like', "%{$q}%"))
            ->orderBy('kode_cabang')
            ->get();

        return view('master.cabang.index', compact('cabang', 'q'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_cabang' => ['required', 'string', 'max:15', 'unique:cabang,kode_cabang'],
            'nama_cabang' => ['required', 'string', 'max:100'],
            'alamat_cabang' => ['nullable', 'string', 'max:250'],
            'telepon_cabang' => ['nullable', 'string', 'max:30'],
            'lokasi_cabang' => ['required', 'string', 'max:100'],
            'radius_cabang' => ['required', 'integer', 'min:10', 'max:5000'],
        ]);
        $data['kode_cabang'] = strtoupper($data['kode_cabang']);
        $data['is_aktif'] = true;

        Cabang::create($data);
        return back()->with('success', 'Cabang baru berhasil ditambahkan.');
    }

    public function update(Request $request, Cabang $cabang)
    {
        $data = $request->validate([
            'kode_cabang' => ['required', 'string', 'max:15', 'unique:cabang,kode_cabang,' . $cabang->id],
            'nama_cabang' => ['required', 'string', 'max:100'],
            'alamat_cabang' => ['nullable', 'string', 'max:250'],
            'telepon_cabang' => ['nullable', 'string', 'max:30'],
            'lokasi_cabang' => ['required', 'string', 'max:100'],
            'radius_cabang' => ['required', 'integer', 'min:10', 'max:5000'],
        ]);
        $data['kode_cabang'] = strtoupper($data['kode_cabang']);

        $cabang->update($data);
        return back()->with('success', 'Data cabang diperbarui.');
    }

    public function destroy(Cabang $cabang)
    {
        $cabang->delete();
        return back()->with('success', 'Cabang dihapus.');
    }
}
