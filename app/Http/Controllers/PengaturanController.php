<?php

namespace App\Http\Controllers;

use App\Models\PengaturanPerusahaan;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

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
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ]);

        $setting = PengaturanPerusahaan::firstOrFail();

        if ($request->boolean('remove_logo')) {
            if ($setting->logo && Storage::disk('public')->exists($setting->logo)) {
                Storage::disk('public')->delete($setting->logo);
            }
            $data['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            if ($setting->logo && Storage::disk('public')->exists($setting->logo)) {
                Storage::disk('public')->delete($setting->logo);
            }
            $data['logo'] = $request->file('logo')->store('logo', 'public');
        } else {
            unset($data['logo']);
        }

        $setting->update($data);
        return back()->with('success', 'Pengaturan perusahaan berhasil disimpan.');
    }

    public function resetData(Request $request)
    {
        $confirm = strtoupper(trim((string) $request->input('confirm_text', '')));
        if ($confirm !== 'RESET DATA') {
            return back()->with('error', 'Konfirmasi gagal. Ketik tepat "RESET DATA" untuk menjalankan reset.');
        }

        $keepUserIds = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['HRD', 'Owner', 'Super Admin']))
            ->pluck('id')
            ->push(Auth::id())
            ->filter()
            ->unique()
            ->values()
            ->all();

        $tablesToClear = [
            'slip_gaji_items',
            'slip_gaji',
            'payroll_periods',
            'pinjaman_pembayaran',
            'pinjaman_cicilan',
            'pinjaman',
            'warehouse_denda_items',
            'warehouse_denda',
            'negative_points',
            'kpi_penilaian_items',
            'kpi_penilaian',
            'kpi_omset_perusahaan',
            'konten_ga_records',
            'host_live_reports',
            'host_live_sessions',
            'host_schedules',
            'host_shift_rates',
            'izin_pengajuan',
            'jadwal_kerja_tanggal',
            'jadwal_kerja_mingguan',
            'presensi',
            'hari_libur',
            'hari_larangan_izin',
            'gaji_karyawan_tunjangan',
            'gaji_karyawan',
            'karyawan',
        ];

        $deletedUsers = 0;

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($tablesToClear, $keepUserIds, &$deletedUsers) {
                foreach ($tablesToClear as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }

                if (!empty($keepUserIds)) {
                    DB::table('model_has_roles')
                        ->where('model_type', User::class)
                        ->whereNotIn('model_id', $keepUserIds)
                        ->delete();
                    DB::table('model_has_permissions')
                        ->where('model_type', User::class)
                        ->whereNotIn('model_id', $keepUserIds)
                        ->delete();
                    $deletedUsers = User::whereNotIn('id', $keepUserIds)->delete();
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $keptCount = count($keepUserIds);
        return back()->with(
            'success',
            "Reset data selesai! Seluruh data dummy/transaksi & karyawan berhasil dihapus ({$deletedUsers} akun non-HRD/Owner dihapus; {$keptCount} akun HRD/Owner & seluruh master/aturan default dipertahankan)."
        );
    }
}
