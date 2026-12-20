<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Divisi;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\KategoriSop;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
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
            'tanpa_akun' => Karyawan::where('is_aktif', true)
                ->where(fn ($qr) => $qr->whereNull('user_id')->orWhereDoesntHave('user'))
                ->count(),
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
        $cabangIds = collect($data['cabang_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        unset($data['cabang_ids']);
        if (!empty($cabangIds)) {
            $data['cabang_id'] = $cabangIds[0];
        }
        $data['nik'] = strtoupper($data['nik']);
        $data['is_aktif'] = $request->boolean('is_aktif', true);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('karyawan', 'public');
        }

        $created = Karyawan::create($data);
        $created->cabangs()->sync($cabangIds);
        return $this->redirectToIndex('Data karyawan berhasil ditambahkan.');
    }

    public function edit(Karyawan $karyawan)
    {
        $karyawan->load('cabangs');
        $divisiList = Divisi::orderBy('nama_divisi')->get();
        $jabatanList = Jabatan::orderBy('nama_jabatan')->get();
        $cabangList = Cabang::where('is_aktif', true)->orderBy('nama_cabang')->get();
        $kategoriList = KategoriSop::where('is_aktif', true)->orderBy('id')->get();
        return view('master.karyawan.modal_form', ['item' => $karyawan, 'divisiList' => $divisiList, 'jabatanList' => $jabatanList, 'cabangList' => $cabangList, 'kategoriList' => $kategoriList]);
    }

    public function update(Request $request, Karyawan $karyawan)
    {
        $data = $this->validateKaryawan($request, $karyawan->id);
        $cabangIds = collect($data['cabang_ids'] ?? [])->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        unset($data['cabang_ids']);
        $data['cabang_id'] = !empty($cabangIds) ? $cabangIds[0] : null;
        $data['nik'] = strtoupper($data['nik']);
        $data['is_aktif'] = $request->boolean('is_aktif');

        if ($request->hasFile('foto')) {
            if ($karyawan->foto && Storage::disk('public')->exists($karyawan->foto)) {
                Storage::disk('public')->delete($karyawan->foto);
            }
            $data['foto'] = $request->file('foto')->store('karyawan', 'public');
        }

        $karyawan->update($data);
        $karyawan->cabangs()->sync($cabangIds);
        return $this->redirectToIndex('Data karyawan berhasil diperbarui.');
    }

    public function destroy(Karyawan $karyawan)
    {
        if ($karyawan->foto && Storage::disk('public')->exists($karyawan->foto)) {
            Storage::disk('public')->delete($karyawan->foto);
        }
        $karyawan->delete();
        return $this->redirectToIndex('Data karyawan berhasil dihapus.');
    }

    private function redirectToIndex(string $message)
    {
        $query = [];
        $prev = url()->previous();
        if ($prev && ($qs = parse_url($prev, PHP_URL_QUERY))) {
            parse_str($qs, $query);
        }

        return redirect()->route('karyawan.index', $query)->with('success', $message);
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
            'cabang_ids' => ['nullable', 'array'],
            'cabang_ids.*' => ['integer', 'exists:cabang,id'],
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
        $targets = Karyawan::where('is_aktif', true)
            ->where(fn ($q) => $q->whereNull('user_id')->orWhereDoesntHave('user'))
            ->get();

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

    public function downloadImportTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C2185B']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];

        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('Data Karyawan');
        $headers = [
            'NIK *', 'Nama Lengkap *', 'Kategori Kerja *', 'Status Karyawan *',
            'Divisi', 'Jabatan', 'Cabang', 'No HP', 'Email',
            'Jenis Kelamin (L/P)', 'Tanggal Masuk (YYYY-MM-DD)',
            'No KTP', 'NPWP', 'Tempat Lahir', 'Tanggal Lahir (YYYY-MM-DD)',
            'Alamat', 'Nama Bank', 'No Rekening', 'Nama Rekening', 'Aktif (Ya/Tidak)',
        ];
        foreach ($headers as $ci => $h) {
            $s1->setCellValue(Coordinate::stringFromColumnIndex($ci + 1) . '1', $h);
        }
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $s1->getStyle("A1:{$lastCol}1")->applyFromArray($headerStyle);

        $firstDiv = Divisi::orderBy('id')->value('nama_divisi') ?? 'Operasional';
        $firstJab = Jabatan::orderBy('id')->value('nama_jabatan') ?? 'Staff';
        $firstCab = Cabang::where('is_aktif', true)->orderBy('id')->value('nama_cabang') ?? 'Pusat';
        $firstKat = KategoriSop::where('is_aktif', true)->orderBy('id')->value('kode') ?? 'staff_kantor';

        $sample = [
            'EMP-099', 'Contoh Karyawan', $firstKat, 'Kontrak',
            $firstDiv, $firstJab, $firstCab, '081234567890', 'contoh@tweely.id',
            'P', date('Y-m-d'), '3201010101010001', '', 'Bandung', '1999-05-12',
            'Jl. Contoh No. 10', 'BCA', '1234567890', 'Contoh Karyawan', 'Ya',
        ];
        foreach ($sample as $ci => $val) {
            $s1->setCellValue(Coordinate::stringFromColumnIndex($ci + 1) . '2', $val);
        }
        for ($ci = 1; $ci <= count($headers); $ci++) {
            $s1->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        // Sheet Referensi
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('Referensi');
        $s2->setCellValue('A1', 'Kode Kategori Kerja');
        $s2->setCellValue('B1', 'Nama Kategori');
        $s2->setCellValue('D1', 'Status Karyawan');
        $s2->setCellValue('F1', 'Divisi');
        $s2->setCellValue('H1', 'Jabatan');
        $s2->setCellValue('J1', 'Cabang');
        $s2->getStyle('A1:B1')->applyFromArray($headerStyle);
        $s2->getStyle('D1')->applyFromArray($headerStyle);
        $s2->getStyle('F1')->applyFromArray($headerStyle);
        $s2->getStyle('H1')->applyFromArray($headerStyle);
        $s2->getStyle('J1')->applyFromArray($headerStyle);

        foreach (KategoriSop::where('is_aktif', true)->orderBy('id')->get() as $i => $k) {
            $s2->setCellValue('A' . ($i + 2), $k->kode);
            $s2->setCellValue('B' . ($i + 2), $k->nama_kategori);
        }
        foreach (['Tetap', 'Kontrak', 'Probation', 'Freelance'] as $i => $st) {
            $s2->setCellValue('D' . ($i + 2), $st);
        }
        foreach (Divisi::orderBy('nama_divisi')->pluck('nama_divisi') as $i => $d) {
            $s2->setCellValue('F' . ($i + 2), $d);
        }
        foreach (Jabatan::orderBy('nama_jabatan')->pluck('nama_jabatan') as $i => $j) {
            $s2->setCellValue('H' . ($i + 2), $j);
        }
        foreach (Cabang::where('is_aktif', true)->orderBy('nama_cabang')->pluck('nama_cabang') as $i => $c) {
            $s2->setCellValue('J' . ($i + 2), $c);
        }
        foreach (['A', 'B', 'D', 'F', 'H', 'J'] as $col) {
            $s2->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_Import_Karyawan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel/CSV terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        } catch (\Throwable $e) {
            return back()->with('error', 'File Excel tidak dapat dibaca: ' . $e->getMessage());
        }

        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        if (count($rows) < 2) {
            return back()->with('error', 'File Excel kosong atau tidak memiliki baris data.');
        }

        $headerRow = array_map(function ($h) {
            $clean = strtolower(trim(str_replace('*', '', (string) $h)));
            $clean = preg_replace('/\([^)]*\)/', '', $clean);
            return trim((string) preg_replace('/[^a-z0-9]+/', '_', $clean), '_');
        }, $rows[0]);
        $colMap = array_flip(array_filter($headerRow, fn ($h) => $h !== ''));

        if (!isset($colMap['nik']) || !isset($colMap['nama_lengkap'])) {
            return back()->with('error', 'Kolom wajib "NIK" dan "Nama Lengkap" tidak ditemukan pada baris header.');
        }

        $divisiMap = Divisi::all()->mapWithKeys(fn ($d) => [strtolower(trim($d->nama_divisi)) => $d->id]);
        $jabatanMap = Jabatan::all()->mapWithKeys(fn ($j) => [strtolower(trim($j->nama_jabatan)) => $j->id]);
        $cabangMap = Cabang::all()->mapWithKeys(fn ($c) => [strtolower(trim($c->nama_cabang)) => $c->id]);
        $katAll = KategoriSop::all();
        $katByKode = $katAll->mapWithKeys(fn ($k) => [strtolower(trim($k->kode)) => $k->kode]);
        $katByNama = $katAll->mapWithKeys(fn ($k) => [strtolower(trim($k->nama_kategori)) => $k->kode]);
        $defaultKat = $katAll->where('is_aktif', true)->first()?->kode ?? 'staff_kantor';

        $validStatuses = ['tetap' => 'Tetap', 'kontrak' => 'Kontrak', 'probation' => 'Probation', 'freelance' => 'Freelance'];

        $created = 0;
        $updated = 0;
        $skipped = [];

        DB::transaction(function () use (
            $rows, $colMap, $divisiMap, $jabatanMap, $cabangMap,
            $katByKode, $katByNama, $defaultKat, $validStatuses,
            &$created, &$updated, &$skipped
        ) {
            foreach (array_slice($rows, 1) as $idx => $r) {
                $rowNum = $idx + 2;
                $get = fn (string $key): string => isset($colMap[$key]) ? trim((string) ($r[$colMap[$key]] ?? '')) : '';

                $nik = strtoupper($get('nik'));
                $nama = $get('nama_lengkap');
                if ($nik === '' && $nama === '') {
                    continue;
                }
                if ($nik === '' || $nama === '') {
                    $skipped[] = "Baris {$rowNum}: NIK atau Nama Lengkap kosong";
                    continue;
                }

                $katRaw = strtolower($get('kategori_kerja'));
                $katKode = $katByKode->get($katRaw) ?? $katByNama->get($katRaw) ?? $defaultKat;

                $statusRaw = strtolower($get('status_karyawan'));
                $statusKar = $validStatuses[$statusRaw] ?? 'Kontrak';

                $jkRaw = strtoupper($get('jenis_kelamin'));
                $jk = in_array($jkRaw, ['L', 'P'], true) ? $jkRaw : null;

                $aktifRaw = strtolower($get('aktif'));
                $isAktif = $aktifRaw === '' ? true : !in_array($aktifRaw, ['tidak', 'nonaktif', '0', 'no', 'false'], true);

                $email = $get('email');
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $email = null;
                }

                $payload = [
                    'nama_lengkap' => mb_substr($nama, 0, 120),
                    'kategori_kerja' => $katKode,
                    'status_karyawan' => $statusKar,
                    'divisi_id' => $divisiMap->get(strtolower($get('divisi'))),
                    'jabatan_id' => $jabatanMap->get(strtolower($get('jabatan'))),
                    'cabang_id' => $cabangMap->get(strtolower($get('cabang'))),
                    'no_hp' => $get('no_hp') !== '' ? mb_substr($get('no_hp'), 0, 25) : null,
                    'email' => $email !== '' ? $email : null,
                    'jenis_kelamin' => $jk,
                    'tanggal_masuk' => $this->parseExcelDate($colMap['tanggal_masuk'] ?? null, $r),
                    'no_ktp' => $get('no_ktp') !== '' ? mb_substr($get('no_ktp'), 0, 20) : null,
                    'npwp' => $get('npwp') !== '' ? mb_substr($get('npwp'), 0, 30) : null,
                    'tempat_lahir' => $get('tempat_lahir') !== '' ? mb_substr($get('tempat_lahir'), 0, 80) : null,
                    'tanggal_lahir' => $this->parseExcelDate($colMap['tanggal_lahir'] ?? null, $r),
                    'alamat' => $get('alamat') !== '' ? $get('alamat') : null,
                    'nama_bank' => $get('nama_bank') !== '' ? mb_substr($get('nama_bank'), 0, 50) : null,
                    'no_rekening' => $get('no_rekening') !== '' ? mb_substr($get('no_rekening'), 0, 40) : null,
                    'nama_rekening' => $get('nama_rekening') !== '' ? mb_substr($get('nama_rekening'), 0, 100) : null,
                    'is_aktif' => $isAktif,
                ];

                $existing = Karyawan::where('nik', $nik)->first();
                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    Karyawan::create(array_merge(['nik' => $nik], $payload));
                    $created++;
                }
            }
        });

        $msg = "Import selesai: {$created} karyawan ditambahkan, {$updated} diperbarui.";
        if (!empty($skipped)) {
            $msg .= ' Dilewati (' . count($skipped) . '): ' . implode('; ', array_slice($skipped, 0, 3));
        }

        return redirect()->route('karyawan.index')->with('success', $msg);
    }

    private function parseExcelDate(?int $colIdx, array $row): ?string
    {
        if ($colIdx === null || !isset($row[$colIdx]) || $row[$colIdx] === '' || $row[$colIdx] === null) {
            return null;
        }
        $val = $row[$colIdx];
        if (is_numeric($val)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $val))->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }
        try {
            return Carbon::parse(str_replace('/', '-', trim((string) $val)))->toDateString();
        } catch (\Throwable) {
            return null;
        }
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

        $nikClean = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', trim((string) $karyawan->nik)));
        $firstWord = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', explode(' ', trim((string) $karyawan->nama_lengkap))[0] ?? ''));
        $baseUsername = $nikClean !== '' ? $nikClean : ($firstWord !== '' ? $firstWord : 'user' . $karyawan->id);
        $username = $baseUsername;
        $suffix = 2;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $suffix;
            $suffix++;
        }

        $password = $customPassword ?: 'password123';
        $isHost = in_array(strtolower((string) $karyawan->kategori_kerja), ['host_live', 'hl'], true)
            || str_contains(strtolower((string) KategoriSop::where('kode', $karyawan->kategori_kerja)->value('nama_kategori')), 'host');
        $roleName = $isHost ? 'Host Live' : 'Karyawan';
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        $user = User::create([
            'name' => $karyawan->nama_lengkap,
            'email' => $email,
            'username' => $username,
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
