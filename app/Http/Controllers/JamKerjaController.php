<?php

namespace App\Http\Controllers;

use App\Models\AturanKebijakan;
use App\Models\JadwalKerjaMingguan;
use App\Models\JadwalKerjaTanggal;
use App\Models\JamKerja;
use App\Models\Presensi;
use Illuminate\Http\Request;

class JamKerjaController extends Controller
{
    public function index()
    {
        $jamKerjaList = JamKerja::withCount('presensi')->orderBy('jam_masuk')->get();
        return view('master.jam_kerja.index', compact('jamKerjaList'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        JamKerja::create($data + ['is_aktif' => true]);

        return back()->with('success', 'Master jam kerja berhasil ditambahkan.');
    }

    public function update(Request $request, JamKerja $jamKerja)
    {
        if (Presensi::where('jam_kerja_id', $jamKerja->id)->exists()) {
            return back()->with('error', 'Jam kerja ini sudah digunakan pada data presensi sehingga tidak dapat diubah. Silakan nonaktifkan dan buat shift baru.');
        }

        $data = $this->validatePayload($request, $jamKerja->id);
        $jamKerja->update($data);

        return back()->with('success', 'Master jam kerja berhasil diperbarui.');
    }

    public function toggle(JamKerja $jamKerja)
    {
        $jamKerja->update(['is_aktif' => !$jamKerja->is_aktif]);
        return back()->with('success', 'Status jam kerja diperbarui.');
    }

    public function destroy(JamKerja $jamKerja)
    {
        if (Presensi::where('jam_kerja_id', $jamKerja->id)->exists()) {
            return back()->with('error', 'Jam kerja sudah digunakan pada data presensi sehingga tidak dapat dihapus.');
        }

        if (
            JadwalKerjaMingguan::where('jam_kerja_id', $jamKerja->id)->exists()
            || JadwalKerjaTanggal::where('jam_kerja_id', $jamKerja->id)->exists()
            || AturanKebijakan::whereIn('key', ['staff_default_jam_kerja_id', 'cc_default_jam_kerja_id'])->where('nilai', (string) $jamKerja->id)->exists()
        ) {
            return back()->with('error', 'Jam kerja sedang dipakai pada jadwal karyawan atau pengaturan default sehingga tidak dapat dihapus.');
        }

        $jamKerja->delete();
        return back()->with('success', 'Master jam kerja berhasil dihapus.');
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:jam_kerja,kode,' . ($ignoreId ?? 'NULL')],
            'nama' => ['required', 'string', 'max:100'],
            'jam_masuk' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'jam_istirahat_keluar' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'jam_istirahat_masuk' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'jam_pulang' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
        ]);

        $data['lintas_hari'] = $request->boolean('lintas_hari');
        return $data;
    }
}
