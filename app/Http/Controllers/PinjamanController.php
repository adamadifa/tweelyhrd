<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Pinjaman;
use App\Models\PinjamanCicilan;
use App\Support\Money;
use Illuminate\Http\Request;

class PinjamanController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', '');
        $pinjaman = Pinjaman::with(['karyawan.divisi', 'cicilan'])
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->orderByDesc('tanggal_pinjam')
            ->paginate(15)
            ->withQueryString();

        $karyawanList = Karyawan::where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $stats = [
            'aktif' => Pinjaman::where('status', 'aktif')->count(),
            'total_pinjaman' => Pinjaman::sum('jumlah_pinjaman'),
            'total_sisa' => Pinjaman::where('status', 'aktif')->sum('sisa_pinjaman'),
            'lunas' => Pinjaman::where('status', 'lunas')->count(),
        ];

        return view('operasional.pinjaman.index', compact('pinjaman', 'karyawanList', 'stats', 'status'));
    }

    public function store(Request $request)
    {
        Money::cleanRequest($request, ['jumlah_pinjaman', 'cicilan_per_bulan']);
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'tanggal_pinjam' => ['required', 'date'],
            'jumlah_pinjaman' => ['required', 'integer', 'min:1000'],
            'cicilan_per_bulan' => ['required', 'integer', 'min:1000'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);
        $data['sisa_pinjaman'] = $data['jumlah_pinjaman'];
        $data['status'] = 'aktif';

        Pinjaman::create($data);
        return back()->with('success', 'Pinjaman / kasbon karyawan berhasil dicatat.');
    }

    public function bayarCicilan(Request $request, Pinjaman $pinjaman)
    {
        Money::cleanRequest($request, ['nominal']);
        $data = $request->validate([
            'tanggal_bayar' => ['required', 'date'],
            'nominal' => ['required', 'integer', 'min:1000'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        $nominal = min((int) $data['nominal'], (int) $pinjaman->sisa_pinjaman);
        PinjamanCicilan::create([
            'pinjaman_id' => $pinjaman->id,
            'tanggal_bayar' => $data['tanggal_bayar'],
            'nominal' => $nominal,
            'periode_bulan' => substr($data['tanggal_bayar'], 0, 7),
            'keterangan' => $data['keterangan'] ?? 'Pembayaran cicilan',
        ]);

        $sisaBaru = max(0, $pinjaman->sisa_pinjaman - $nominal);
        $pinjaman->update([
            'sisa_pinjaman' => $sisaBaru,
            'status' => $sisaBaru === 0 ? 'lunas' : 'aktif',
        ]);

        return back()->with('success', 'Cicilan berhasil dicatat. Sisa pinjaman: Rp ' . number_format($sisaBaru, 0, ',', '.'));
    }

    public function destroy(Pinjaman $pinjaman)
    {
        $pinjaman->delete();
        return back()->with('success', 'Data pinjaman berhasil dihapus.');
    }
}
