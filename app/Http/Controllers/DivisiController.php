<?php

namespace App\Http\Controllers;

use App\Models\Divisi;
use Illuminate\Http\Request;

class DivisiController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $divisi = Divisi::withCount('karyawan')
            ->when($q, fn ($qr) => $qr->where('kode_divisi', 'like', "%{$q}%")->orWhere('nama_divisi', 'like', "%{$q}%"))
            ->orderBy('kode_divisi')
            ->get();

        return view('master.divisi.index', compact('divisi', 'q'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_divisi' => ['required', 'string', 'max:10', 'unique:divisi,kode_divisi'],
            'nama_divisi' => ['required', 'string', 'max:80'],
        ]);
        $data['kode_divisi'] = strtoupper($data['kode_divisi']);
        $data['is_warehouse'] = $request->boolean('is_warehouse');
        Divisi::create($data);

        return back()->with('success', 'Divisi berhasil ditambahkan.');
    }

    public function update(Request $request, Divisi $divisi)
    {
        $data = $request->validate([
            'kode_divisi' => ['required', 'string', 'max:10', 'unique:divisi,kode_divisi,' . $divisi->id],
            'nama_divisi' => ['required', 'string', 'max:80'],
        ]);
        $data['kode_divisi'] = strtoupper($data['kode_divisi']);
        $data['is_warehouse'] = $request->boolean('is_warehouse');
        $divisi->update($data);

        return back()->with('success', 'Divisi berhasil diperbarui.');
    }

    public function destroy(Divisi $divisi)
    {
        $divisi->delete();
        return back()->with('success', 'Divisi berhasil dihapus.');
    }
}
