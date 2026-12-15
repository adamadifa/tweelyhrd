<?php

namespace App\Http\Controllers;

use App\Models\AturanKebijakan;
use App\Models\AturanKeterlambatan;
use App\Models\AturanKompensasi;
use App\Models\Cabang;
use App\Models\HariLaranganIzin;
use App\Models\HariLibur;
use App\Models\HostShift;
use App\Models\HostShiftRate;
use App\Models\JamKerja;
use App\Models\KategoriPelanggaran;
use App\Models\MasterCuti;
use App\Models\MasterPelanggaran;
use App\Models\MasterTunjangan;
use App\Support\Money;
use App\Support\Policy;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AturanDinamisController extends Controller
{
    private const HIDDEN_LEGACY_KEYS = [
        'staff_jam_masuk',
        'staff_jam_istirahat_keluar',
        'staff_jam_istirahat_masuk',
        'staff_jam_pulang',
        'cc_jam_masuk',
        'cc_jam_pulang',
    ];

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'kebijakan');
        $kebijakan = AturanKebijakan::whereNotIn('key', self::HIDDEN_LEGACY_KEYS)
            ->orderBy('grup')
            ->orderBy('id')
            ->get();
        $jamKerjaOpsi = ['' => '-- Gunakan Jam Manual (Fallback) --']
            + JamKerja::where('is_aktif', true)
                ->orderBy('jam_masuk')
                ->get()
                ->mapWithKeys(fn ($jk) => [(string) $jk->id => "{$jk->nama} (" . substr($jk->jam_masuk, 0, 5) . '–' . substr($jk->jam_pulang, 0, 5) . ($jk->lintas_hari ? ' +1' : '') . ')'])
                ->all();
        foreach ($kebijakan as $kb) {
            if (in_array($kb->key, ['staff_default_jam_kerja_id', 'cc_default_jam_kerja_id'], true)) {
                $kb->opsi = $jamKerjaOpsi;
            }
        }
        $telat = AturanKeterlambatan::orderBy('menit_min')->get();
        $pelanggaran = MasterPelanggaran::orderBy('kategori_pelanggaran')->orderBy('kode')->get();
        $kategoriPelanggaran = KategoriPelanggaran::orderBy('id')->get();
        $kategoriPelanggaranMap = $kategoriPelanggaran->keyBy('kode');
        $cuti = MasterCuti::orderBy('kode_cuti')->get();
        $kompensasi = AturanKompensasi::orderBy('jenis')->orderBy('kode')->get();

        $stats = [
            'kebijakan_aktif' => $kebijakan->where('is_aktif', true)->count(),
            'telat_aktif' => $telat->where('is_aktif', true)->count(),
            'pelanggaran_aktif' => $pelanggaran->where('is_aktif', true)->count(),
            'cuti_aktif' => $cuti->where('is_aktif', true)->count(),
            'kompensasi_aktif' => $kompensasi->where('is_aktif', true)->count(),
        ];

        return view('master.aturan.index', compact(
            'tab', 'kebijakan', 'telat', 'pelanggaran', 'kategoriPelanggaran', 'kategoriPelanggaranMap', 'cuti', 'kompensasi', 'stats'
        ));
    }

    public function updateKebijakan(Request $request)
    {
        $nilaiMap = $request->input('nilai', []);
        $aktifIds = array_map('intval', (array) $request->input('aktif_ids', []));

        foreach (AturanKebijakan::whereNotIn('key', self::HIDDEN_LEGACY_KEYS)->get() as $item) {
            if ($item->tipe === 'boolean') {
                $item->update([
                    'nilai' => isset($nilaiMap[$item->id]) ? '1' : '0',
                    'is_aktif' => true,
                ]);
                continue;
            }

            $item->update([
                'nilai' => (string) ($nilaiMap[$item->id] ?? $item->nilai),
                'is_aktif' => in_array($item->id, $aktifIds, true),
            ]);
        }

        Policy::flush();

        return redirect()->route('aturan.index', ['tab' => 'kebijakan'])->with('success', 'Kebijakan sistem SOP berhasil diperbarui.');
    }

    // --- ATURAN KETERLAMBATAN ---
    public function storeTelat(Request $request)
    {
        $data = $request->validate([
            'nama_aturan' => ['required', 'string', 'max:100'],
            'menit_min' => ['required', 'integer', 'min:0'],
            'menit_max' => ['nullable', 'integer', 'min:0'],
            'poin' => ['required', 'integer', 'min:0'],
            'kelipatan_menit' => ['nullable', 'integer', 'min:1'],
            'poin_per_kelipatan' => ['nullable', 'integer', 'min:0'],
            'berlaku_untuk' => ['required', 'in:semua,staff_kantor,content_creator,host_live'],
        ]);
        $data['is_aktif'] = $request->boolean('is_aktif', true);
        AturanKeterlambatan::create($data);

        return redirect()->route('aturan.index', ['tab' => 'telat'])->with('success', 'Aturan keterlambatan berhasil ditambahkan.');
    }

    public function updateTelat(Request $request, AturanKeterlambatan $aturan)
    {
        $data = $request->validate([
            'nama_aturan' => ['required', 'string', 'max:100'],
            'menit_min' => ['required', 'integer', 'min:0'],
            'menit_max' => ['nullable', 'integer', 'min:0'],
            'poin' => ['required', 'integer', 'min:0'],
            'kelipatan_menit' => ['nullable', 'integer', 'min:1'],
            'poin_per_kelipatan' => ['nullable', 'integer', 'min:0'],
            'berlaku_untuk' => ['required', 'in:semua,staff_kantor,content_creator,host_live'],
        ]);
        $aturan->update($data);

        return redirect()->route('aturan.index', ['tab' => 'telat'])->with('success', 'Aturan keterlambatan berhasil diperbarui.');
    }

    public function destroyTelat(AturanKeterlambatan $aturan)
    {
        $aturan->delete();
        return redirect()->route('aturan.index', ['tab' => 'telat'])->with('success', 'Aturan keterlambatan dihapus.');
    }

    // --- MASTER PELANGGARAN ---
    public function storePelanggaran(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:master_pelanggaran,kode'],
            'kategori_pelanggaran' => ['required', 'exists:kategori_pelanggaran,kode'],
            'nama_pelanggaran' => ['required', 'string', 'max:120'],
            'poin_default' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);
        $data['kode'] = strtoupper($data['kode']);
        $data['is_otomatis'] = $request->boolean('is_otomatis');
        $data['is_aktif'] = true;
        MasterPelanggaran::create($data);

        return redirect()->route('aturan.index', ['tab' => 'pelanggaran'])->with('success', 'Master pelanggaran ditambahkan.');
    }

    public function updatePelanggaran(Request $request, MasterPelanggaran $pelanggaran)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:master_pelanggaran,kode,' . $pelanggaran->id],
            'kategori_pelanggaran' => ['required', 'exists:kategori_pelanggaran,kode'],
            'nama_pelanggaran' => ['required', 'string', 'max:120'],
            'poin_default' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ]);
        $data['kode'] = strtoupper($data['kode']);
        $data['is_otomatis'] = $request->boolean('is_otomatis');
        $pelanggaran->update($data);

        return redirect()->route('aturan.index', ['tab' => 'pelanggaran'])->with('success', 'Master pelanggaran diperbarui.');
    }

    public function destroyPelanggaran(MasterPelanggaran $pelanggaran)
    {
        $pelanggaran->delete();
        return redirect()->route('aturan.index', ['tab' => 'pelanggaran'])->with('success', 'Master pelanggaran dihapus.');
    }

    public function storeKategoriPelanggaran(Request $request)
    {
        $kode = Str::slug((string) $request->input('kode'), '_');
        $request->merge(['kode' => $kode]);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:40', 'unique:kategori_pelanggaran,kode'],
            'nama_kategori' => ['required', 'string', 'max:100'],
            'warna_badge' => ['required', 'in:rose,amber,emerald,sky,violet,slate'],
        ]);
        $data['is_aktif'] = true;

        KategoriPelanggaran::create($data);
        return redirect()->route('aturan.index', ['tab' => 'pelanggaran'])->with('success', 'Kategori pelanggaran berhasil ditambahkan.');
    }

    public function updateKategoriPelanggaran(Request $request, KategoriPelanggaran $kategori)
    {
        $oldKode = $kategori->kode;
        $kode = Str::slug((string) $request->input('kode'), '_');
        $request->merge(['kode' => $kode]);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:40', 'unique:kategori_pelanggaran,kode,' . $kategori->id],
            'nama_kategori' => ['required', 'string', 'max:100'],
            'warna_badge' => ['required', 'in:rose,amber,emerald,sky,violet,slate'],
        ]);

        $kategori->update($data);

        if ($oldKode !== $data['kode']) {
            MasterPelanggaran::where('kategori_pelanggaran', $oldKode)->update(['kategori_pelanggaran' => $data['kode']]);
        }

        return redirect()->route('aturan.index', ['tab' => 'pelanggaran'])->with('success', 'Kategori pelanggaran berhasil diperbarui.');
    }

    public function destroyKategoriPelanggaran(KategoriPelanggaran $kategori)
    {
        if ($kategori->pelanggaran()->exists()) {
            return redirect()->route('aturan.index', ['tab' => 'pelanggaran'])->with('error', 'Kategori masih dipakai oleh data pelanggaran.');
        }

        $kategori->delete();
        return redirect()->route('aturan.index', ['tab' => 'pelanggaran'])->with('success', 'Kategori pelanggaran dihapus.');
    }

    // --- MASTER CUTI ---
    public function storeCuti(Request $request)
    {
        $data = $request->validate([
            'kode_cuti' => ['required', 'string', 'max:20', 'unique:master_cuti,kode_cuti'],
            'nama_cuti' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'in:izin,sakit,cuti'],
            'kuota_hari' => ['required', 'integer', 'min:0'],
        ]);
        $data['kode_cuti'] = strtoupper($data['kode_cuti']);
        $data['potong_gaji'] = $request->boolean('potong_gaji');
        $data['cek_bentrok_sedivisi'] = $request->boolean('cek_bentrok_sedivisi');
        $data['wajib_surat_dokter'] = $request->boolean('wajib_surat_dokter');
        $data['is_aktif'] = true;
        MasterCuti::create($data);

        return redirect()->route('aturan.index', ['tab' => 'cuti'])->with('success', 'Kategori cuti ditambahkan.');
    }

    public function updateCuti(Request $request, MasterCuti $cuti)
    {
        $data = $request->validate([
            'kode_cuti' => ['required', 'string', 'max:20', 'unique:master_cuti,kode_cuti,' . $cuti->id],
            'nama_cuti' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'in:izin,sakit,cuti'],
            'kuota_hari' => ['required', 'integer', 'min:0'],
        ]);
        $data['kode_cuti'] = strtoupper($data['kode_cuti']);
        $data['potong_gaji'] = $request->boolean('potong_gaji');
        $data['cek_bentrok_sedivisi'] = $request->boolean('cek_bentrok_sedivisi');
        $data['wajib_surat_dokter'] = $request->boolean('wajib_surat_dokter');
        $cuti->update($data);

        return redirect()->route('aturan.index', ['tab' => 'cuti'])->with('success', 'Kategori cuti diperbarui.');
    }

    public function destroyCuti(MasterCuti $cuti)
    {
        $cuti->delete();
        return redirect()->route('aturan.index', ['tab' => 'cuti'])->with('success', 'Kategori cuti dihapus.');
    }

    // --- ATURAN KOMPENSASI (BONUS / POTONGAN) ---
    public function storeKompensasi(Request $request)
    {
        Money::cleanRequest($request, ['nominal']);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:40', 'unique:aturan_kompensasi,kode'],
            'nama_aturan' => ['required', 'string', 'max:120'],
            'jenis' => ['required', 'in:bonus,potongan,tunjangan,lainnya'],
            'nominal' => ['required', 'integer', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:40'],
            'toleransi' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:250'],
        ]);
        $data['kode'] = strtoupper($data['kode']);
        $data['toleransi'] = $data['toleransi'] ?? 0;
        $data['is_aktif'] = true;
        AturanKompensasi::create($data);

        return redirect()->route('aturan.index', ['tab' => 'kompensasi'])->with('success', 'Aturan kompensasi ditambahkan.');
    }

    public function updateKompensasi(Request $request, AturanKompensasi $kompensasi)
    {
        Money::cleanRequest($request, ['nominal']);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:40', 'unique:aturan_kompensasi,kode,' . $kompensasi->id],
            'nama_aturan' => ['required', 'string', 'max:120'],
            'jenis' => ['required', 'in:bonus,potongan,tunjangan,lainnya'],
            'nominal' => ['required', 'integer', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:40'],
            'toleransi' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:250'],
        ]);
        $data['kode'] = strtoupper($data['kode']);
        $data['toleransi'] = $data['toleransi'] ?? 0;
        $kompensasi->update($data);

        return redirect()->route('aturan.index', ['tab' => 'kompensasi'])->with('success', 'Aturan kompensasi diperbarui.');
    }

    public function destroyKompensasi(AturanKompensasi $kompensasi)
    {
        $kompensasi->delete();
        return redirect()->route('aturan.index', ['tab' => 'kompensasi'])->with('success', 'Aturan kompensasi dihapus.');
    }

    // --- UNIVERSAL TOGGLE AKTIF / NONAKTIF UNTUK SEMUA ATURAN ---
    public function toggleStatus(string $type, int $id)
    {
        $map = [
            'kebijakan' => AturanKebijakan::class,
            'telat' => AturanKeterlambatan::class,
            'pelanggaran' => MasterPelanggaran::class,
            'kategori_pelanggaran' => KategoriPelanggaran::class,
            'cuti' => MasterCuti::class,
            'kompensasi' => AturanKompensasi::class,
            'tunjangan' => MasterTunjangan::class,
            'larangan' => HariLaranganIzin::class,
            'libur' => HariLibur::class,
            'shift' => HostShift::class,
            'shift_rate' => HostShiftRate::class,
            'cabang' => Cabang::class,
        ];

        abort_unless(isset($map[$type]), 404);
        $model = $map[$type]::findOrFail($id);
        $model->update(['is_aktif' => !$model->is_aktif]);
        if ($type === 'kebijakan') {
            Policy::flush();
        }
        $statusText = $model->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Aturan berhasil {$statusText}.");
    }
}
