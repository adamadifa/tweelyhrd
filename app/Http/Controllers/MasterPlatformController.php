<?php

namespace App\Http\Controllers;

use App\Models\MasterPlatform;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterPlatformController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $platforms = MasterPlatform::when($q !== '', function ($query) use ($q) {
            $query->where('kode', 'like', "%{$q}%")
                ->orWhere('nama', 'like', "%{$q}%");
        })
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return view('master.platforms.index', compact('platforms', 'q'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:master_platforms,kode'],
            'nama' => ['required', 'string', 'max:80'],
            'warna' => ['nullable', 'string', 'max:20'],
            'ikon' => ['nullable', 'string', 'max:40'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        MasterPlatform::create([
            'kode' => strtolower(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'warna' => $validated['warna'] ?? 'rose',
            'ikon' => $validated['ikon'] ?? 'tv',
            'urutan' => (int) ($validated['urutan'] ?? (MasterPlatform::max('urutan') + 1)),
            'is_aktif' => $request->boolean('is_aktif', true),
        ]);

        return redirect()->route('platforms.index')->with('success', "Platform {$validated['nama']} berhasil ditambahkan.");
    }

    public function update(Request $request, MasterPlatform $platform)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('master_platforms', 'kode')->ignore($platform->id)],
            'nama' => ['required', 'string', 'max:80'],
            'warna' => ['nullable', 'string', 'max:20'],
            'ikon' => ['nullable', 'string', 'max:40'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $platform->update([
            'kode' => strtolower(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'warna' => $validated['warna'] ?? 'rose',
            'ikon' => $validated['ikon'] ?? 'tv',
            'urutan' => (int) ($validated['urutan'] ?? $platform->urutan),
            'is_aktif' => $request->boolean('is_aktif', true),
        ]);

        return redirect()->route('platforms.index')->with('success', "Platform {$platform->nama} berhasil diperbarui.");
    }

    public function destroy(MasterPlatform $platform)
    {
        $nama = $platform->nama;
        $platform->delete();

        return redirect()->route('platforms.index')->with('success', "Platform {$nama} berhasil dihapus.");
    }
}
