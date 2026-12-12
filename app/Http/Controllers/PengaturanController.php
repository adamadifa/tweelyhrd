<?php

namespace App\Http\Controllers;

use App\Models\PengaturanPerusahaan;
use App\Support\Money;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function index()
    {
        $setting = PengaturanPerusahaan::firstOrFail();
        return view('master.pengaturan.index', compact('setting'));
    }

    public function update(Request $request)
    {
        Money::cleanRequest($request, ['nilai_per_poin']);
        $data = $request->validate([
            'nama_aplikasi' => ['required', 'string', 'max:80'],
            'nama_perusahaan' => ['required', 'string', 'max:120'],
            'alamat' => ['nullable', 'string'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'theme_color_1' => ['required', 'string', 'max:20'],
            'theme_color_2' => ['required', 'string', 'max:20'],
            'nilai_per_poin' => ['required', 'integer', 'min:0'],
            'batas_telat_kpi_menit' => ['required', 'integer', 'min:0'],
            'nama_owner' => ['required', 'string', 'max:100'],
            'nama_ceo' => ['required', 'string', 'max:100'],
            'nama_hrd' => ['required', 'string', 'max:100'],
        ]);

        PengaturanPerusahaan::firstOrFail()->update($data);
        return back()->with('success', 'Pengaturan perusahaan berhasil disimpan.');
    }
}
