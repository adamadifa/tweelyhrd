<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\KategoriSop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class KaryawanController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = $request->query('kategori', '');
        $divisiId = $request->query('divisi_id', '');
        $jabatanId = $request->query('jabatan_id', '');

        $karyawan = Karyawan::with(['divisi', 'jabatan', 'cabang', 'user'])
            ->when($q, fn ($qr) => $qr->where('nik', 'like', "%{$q}%")->orWhere('nama_lengkap', 'like', "%{$q}%"))
            ->when($kategori, fn ($qr) => $qr->where('kategori_kerja', $kategori))
            ->when($divisiId, fn ($qr) => $qr->where('divisi_id', $divisiId))
            ->when($jabatanId, fn ($qr) => $qr->where('jabatan_id', $jabatanId))
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Karyawan::count(),
            'aktif' => Karyawan::where('is_aktif', true)->count(),
            'tanpa_akun' => Karyawan::whereNull('user_id')->where('is_aktif', true)->count(),
            'staff_kantor' => Karyawan::whereIn('kategori_kerja', Karyawan::staffRegulerCodes())->count(),
            'content_creator' => Karyawan::whereIn('kategori_kerja', Karyawan::contentCreatorCodes())->count(),
            'host_live' => Karyawan::whereIn('kategori_kerja', Karyawan::hostLiveCodes())->count(),
        ];

        $divisiList = Divisi::orderBy('nama_divisi')->get();
        $jabatanList = Jabatan::orderBy('nama_jabatan')->get();
        $kategoriList = KategoriSop::where('is_aktif', true)->orderBy('id')->get();
        $kategoriMap = KategoriSop::all()->keyBy('kode');

        return view('master.karyawan.index', compact(
            'karyawan', 'stats', 'divisiList', 'jabatanList', 'kategoriList', 'kategoriMap', 'q', 'kategori', 'divisiId', 'jabatanId'
        ));
    }

    public function create()
    {
        $divisiList = Divisi::orderBy('nama_divisi')->get();
        $jabatanList = Jabatan::orderBy('nama_jabatan')->get();
        $cabangList = Cabang::where('is_aktif', true)->orderBy('nama_cabang')->get();
        $kategoriList = KategoriSop::where('is_aktif', true)->orderBy('id')->get();
        return view('master.karyawan.modal_form', ['item' => null, 'divisiList' => $divisiList, 'jabatanList' => $jabatanList, 'cabangList' => $cabangList, 'kategoriList' => $kategoriList]);
    }

    public function store(Request $request)
    {
        $data = $this->validateKaryawan($request);
        $data['nik'] = strtoupper($data['nik']);
        $data['is_aktif'] = $request->boolean('is_aktif', true);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('karyawan', 'public');
        }

        Karyawan::create($data);
        return redirect()->route('karyawan.index')->with('success', 'Data karyawan berhasil ditambahkan.');
    }

    public function edit(Karyawan $karyawan)
    {
        $divisiList = Divisi::orderBy('nama_divisi')->get();
        $jabatanList = Jabatan::orderBy('nama_jabatan')->get();
        $cabangList = Cabang::where('is_aktif', true)->orderBy('nama_cabang')->get();
        $kategoriList = KategoriSop::where('is_aktif', true)->orderBy('id')->get();
        return view('master.karyawan.modal_form', ['item' => $karyawan, 'divisiList' => $divisiList, 'jabatanList' => $jabatanList, 'cabangList' => $cabangList, 'kategoriList' => $kategoriList]);
    }

    public function update(Request $request, Karyawan $karyawan)
    {
        $data = $this->validateKaryawan($request, $karyawan->id);
        $data['nik'] = strtoupper($data['nik']);
        $data['is_aktif'] = $request->boolean('is_aktif');

        if ($request->hasFile('foto')) {
            if ($karyawan->foto && Storage::disk('public')->exists($karyawan->foto)) {
                Storage::disk('public')->delete($karyawan->foto);
            }
            $data['foto'] = $request->file('foto')->store('karyawan', 'public');
        }

        $karyawan->update($data);
        return redirect()->route('karyawan.index')->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Karyawan $karyawan)
    {
        if ($karyawan->foto && Storage::disk('public')->exists($karyawan->foto)) {
            Storage::disk('public')->delete($karyawan->foto);
        }
        $karyawan->delete();
        return redirect()->route('karyawan.index')->with('success', 'Data karyawan berhasil dihapus.');
    }

    private function validateKaryawan(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nik' => ['required', 'string', 'max:30', 'unique:karyawan,nik' . ($ignoreId ? ',' . $ignoreId : '')],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'no_ktp' => ['nullable', 'string', 'max:20'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'tempat_lahir' => ['nullable', 'string', 'max:80'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'status_kawin' => ['nullable', 'string', 'max:10'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:10'],
            'jurusan' => ['nullable', 'string', 'max:80'],
            'alamat' => ['nullable', 'string'],
            'alamat_ktp' => ['nullable', 'string'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:120'],
            'kontak_darurat' => ['nullable', 'string', 'max:30'],
            'hubungan_kontak_darurat' => ['nullable', 'string', 'max:50'],
            'nama_bank' => ['nullable', 'string', 'max:50'],
            'no_rekening' => ['nullable', 'string', 'max:40'],
            'nama_rekening' => ['nullable', 'string', 'max:100'],
            'divisi_id' => ['nullable', 'exists:divisi,id'],
            'jabatan_id' => ['nullable', 'exists:jabatan,id'],
            'cabang_id' => ['nullable', 'exists:cabang,id'],
            'kategori_kerja' => ['required', 'exists:kategori_sop,kode'],
            'warna_badge' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status_karyawan' => ['required', 'in:Tetap,Kontrak,Probation,Freelance'],
            'tanggal_masuk' => ['nullable', 'date'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    public function generateUser(Request $request, Karyawan $karyawan)
    {
        if ($karyawan->user_id && $karyawan->user) {
            return back()->with('error', "Karyawan {$karyawan->nama_lengkap} sudah memiliki akun ({$karyawan->user->email}).");
        }

        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $result = $this->createUserForKaryawan($karyawan, $validated['password'] ?? null);

        return back()->with(
            'success',
            "Akun login untuk {$karyawan->nama_lengkap} berhasil dibuat. Email: {$result['email']} | Role: {$result['role']} | Password: {$result['password']}"
        );
    }

    public function generateUsersBulk()
    {
        $targets = Karyawan::whereNull('user_id')->where('is_aktif', true)->get();

        if ($targets->isEmpty()) {
            return back()->with('error', 'Semua karyawan aktif sudah memiliki akun user.');
        }

        $count = 0;
        foreach ($targets as $karyawan) {
            $this->createUserForKaryawan($karyawan);
            $count++;
        }

        return back()->with('success', "{$count} akun user karyawan berhasil digenerate (password default: password123).");
    }

    private function createUserForKaryawan(Karyawan $karyawan, ?string $customPassword = null): array
    {
        $email = trim((string) $karyawan->email);
        if ($email === '' || User::where('email', $email)->exists()) {
            $slugNik = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $karyawan->nik)) ?: 'user' . $karyawan->id;
            $email = "{$slugNik}@tweely.id";
            if (User::where('email', $email)->exists()) {
                $email = "{$slugNik}.{$karyawan->id}@tweely.id";
            }
        }

        $password = $customPassword ?: 'password123';
        $isHost = in_array(strtolower((string) $karyawan->kategori_kerja), ['host_live', 'hl'], true)
            || str_contains(strtolower((string) KategoriSop::where('kode', $karyawan->kategori_kerja)->value('nama_kategori')), 'host');
        $roleName = $isHost ? 'Host Live' : 'Karyawan';
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        $user = User::create([
            'name' => $karyawan->nama_lengkap,
            'email' => $email,
            'password' => Hash::make($password),
        ]);
        $user->syncRoles([$roleName]);

        $karyawan->update(['user_id' => $user->id]);

        return [
            'user' => $user,
            'email' => $email,
            'password' => $password,
            'role' => $roleName,
        ];
    }
}
