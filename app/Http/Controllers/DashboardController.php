<?php

namespace App\Http\Controllers;

use App\Models\HostShift;
use App\Models\Jabatan;
use App\Models\Karyawan;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index()
    {
        $totalKaryawan = Karyawan::where('is_aktif', true)->count();
        $totalHostLive = Karyawan::where('is_aktif', true)->whereIn('kategori_kerja', Karyawan::hostLiveCodes())->count();
        $totalJabatan = Jabatan::count();
        $totalShifts = HostShift::where('is_aktif', true)->count();
        $totalRoles = Role::count();

        return view('dashboard.index', compact(
            'totalKaryawan',
            'totalHostLive',
            'totalJabatan',
            'totalShifts',
            'totalRoles'
        ));
    }
}
