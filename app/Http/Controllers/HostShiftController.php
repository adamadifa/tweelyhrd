<?php

namespace App\Http\Controllers;

use App\Models\HostLiveSession;
use App\Models\HostSchedule;
use App\Models\HostShift;
use App\Models\HostShiftRate;
use App\Models\Karyawan;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HostShiftController extends Controller
{
    public function index()
    {
        $shifts = HostShift::orderBy('shift_ke')->get();
        $specialRates = HostShiftRate::with(['karyawan', 'shift'])->orderBy('karyawan_id')->get();
        $hosts = Karyawan::whereIn('kategori_kerja', Karyawan::hostLiveCodes())->where('is_aktif', true)->orderBy('nama_lengkap')->get();

        return view('master.host-shifts.index', compact('shifts', 'specialRates', 'hosts'));
    }

    public function storeShift(Request $request)
    {
        $data = $this->validateShiftPayload($request);
        $data['is_aktif'] = true;

        HostShift::create($data);

        return back()->with('success', "Shift {$data['shift_ke']} ({$data['nama_shift']}) berhasil ditambahkan.");
    }

    public function updateShift(Request $request, HostShift $hostShift)
    {
        $data = $this->validateShiftPayload($request, $hostShift->id);
        $hostShift->update($data);

        return back()->with('success', 'Tarif & jam shift berhasil diperbarui.');
    }

    public function destroyShift(HostShift $hostShift)
    {
        if (
            HostLiveSession::where('host_shift_id', $hostShift->id)->exists()
            || HostSchedule::where('host_shift_id', $hostShift->id)->exists()
        ) {
            return back()->with('error', "Shift {$hostShift->shift_ke} tidak dapat dihapus karena sudah dipakai pada jadwal/sesi live.");
        }

        $shiftKe = $hostShift->shift_ke;
        $hostShift->delete();

        return back()->with('success', "Shift {$shiftKe} berhasil dihapus.");
    }

    private function validateShiftPayload(Request $request, ?int $ignoreId = null): array
    {
        Money::cleanRequest($request, ['upah_default']);

        $data = $request->validate([
            'shift_ke' => ['required', 'integer', 'min:1', 'max:50', Rule::unique('host_shifts', 'shift_ke')->ignore($ignoreId)],
            'nama_shift' => ['required', 'string', 'max:50'],
            'jam_mulai' => ['required'],
            'jam_selesai' => ['required'],
            'durasi_jam' => ['required', 'integer', 'min:1', 'max:12'],
            'upah_default' => ['required', 'integer', 'min:0'],
            'kode_petugas_default' => ['nullable', 'string', 'max:10'],
        ]);

        $data['lintas_hari'] = $request->boolean('lintas_hari');

        return $data;
    }

    public function storeRate(Request $request)
    {
        Money::cleanRequest($request, ['upah_khusus']);
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'host_shift_id' => ['required', 'exists:host_shifts,id'],
            'upah_khusus' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        HostShiftRate::updateOrCreate(
            ['karyawan_id' => $data['karyawan_id'], 'host_shift_id' => $data['host_shift_id']],
            ['upah_khusus' => $data['upah_khusus'], 'keterangan' => $data['keterangan'] ?? null]
        );

        return back()->with('success', 'Tarif khusus host live berhasil disimpan.');
    }

    public function destroyRate(HostShiftRate $rate)
    {
        $rate->delete();
        return back()->with('success', 'Tarif khusus berhasil dihapus.');
    }
}
