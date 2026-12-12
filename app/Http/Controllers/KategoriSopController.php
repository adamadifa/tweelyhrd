<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\KategoriSop;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KategoriSopController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = KategoriSop::withCount(['karyawan', 'jabatan'])
            ->when($q, fn ($qr) => $qr->where('kode', 'like', "%{$q}%")->orWhere('nama_kategori', 'like', "%{$q}%"))
            ->orderBy('id')
            ->get();

        return view('master.kategori_sop.index', compact('kategori', 'q'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['kode'] = Str::slug($data['kode'], '_');
        $data['is_aktif'] = $request->boolean('is_aktif', true);

        KategoriSop::create($data);
        return back()->with('success', 'Kategori kerja berhasil ditambahkan.');
    }

    public function update(Request $request, KategoriSop $kategoriSop)
    {
        $oldKode = $kategoriSop->kode;
        $data = $this->validateData($request, $kategoriSop->id);
        $data['kode'] = Str::slug($data['kode'], '_');
        $data['is_aktif'] = $request->boolean('is_aktif');

        $kategoriSop->update($data);

        // Sinkronkan referensi kode jika kode diubah
        if ($oldKode !== $data['kode']) {
            Karyawan::where('kategori_kerja', $oldKode)->update(['kategori_kerja' => $data['kode']]);
            Jabatan::where('kategori_default', $oldKode)->update(['kategori_default' => $data['kode']]);
        }

        return back()->with('success', 'Kategori kerja berhasil diperbarui.');
    }

    public function destroy(KategoriSop $kategoriSop)
    {
        if ($kategoriSop->karyawan()->exists() || $kategoriSop->jabatan()->exists()) {
            return back()->with('error', 'Kategori kerja masih dipakai oleh data karyawan atau jabatan.');
        }

        $kategoriSop->delete();
        return back()->with('success', 'Kategori kerja berhasil dihapus.');
    }

    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        $kodeNormalized = Str::slug((string) $request->input('kode'), '_');
        $request->merge(['kode' => $kodeNormalized]);

        return $request->validate([
            'kode' => ['required', 'string', 'max:40', 'unique:kategori_sop,kode' . ($ignoreId ? ',' . $ignoreId : '')],
            'nama_kategori' => ['required', 'string', 'max:100'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_pulang' => ['nullable', 'date_format:H:i'],
            'ringkasan_aturan' => ['nullable', 'string', 'max:160'],
            'warna_badge' => ['required', 'in:rose,violet,sky,emerald,amber,slate'],
            'ikon' => ['required', 'string', 'max:40'],
            'keterangan' => ['nullable', 'string'],
        ]);
    }
}
