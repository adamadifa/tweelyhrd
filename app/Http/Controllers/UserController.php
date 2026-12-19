<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $users = $this->filteredUsers($q, $roleFilter);

        $roles = Role::orderBy('name')->get();
        $assignableCreateRoles = Role::whereNotIn('name', ['Karyawan', 'Host Live'])->orderBy('name')->get();

        return view('pengaturan.users.index', [
            'users' => $users,
            'roles' => $roles,
            'assignableCreateRoles' => $assignableCreateRoles,
            'q' => $q,
            'roleFilter' => $roleFilter,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $users = $this->filteredUsers($q, $roleFilter);

        $adminRoles = ['Super Admin', 'Owner', 'CEO', 'HRD', 'Leader'];
        $adminUsers = $users->filter(fn ($u) => $u->hasAnyRole($adminRoles))->values();
        $karyawanUsers = $users->reject(fn ($u) => $u->hasAnyRole($adminRoles))->values();

        $spreadsheet = new Spreadsheet();
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C2185B']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $cellBorder = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ];

        $fillSheet = function ($sheet, string $title, $rows) use ($headerStyle, $cellBorder) {
            $sheet->setTitle($title);
            $sheet->setCellValue('A1', 'DAFTAR USER — ' . strtoupper($title));
            $sheet->mergeCells('A1:H1');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

            $headers = ['No', 'Nama', 'Username', 'Email', 'Role', 'NIK', 'Jabatan', 'Divisi'];
            foreach ($headers as $ci => $h) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($ci + 1) . '3', $h);
            }
            $sheet->getStyle('A3:H3')->applyFromArray($headerStyle);

            $r = 4;
            foreach ($rows as $idx => $u) {
                $sheet->setCellValue("A{$r}", $idx + 1);
                $sheet->setCellValue("B{$r}", $u->name);
                $sheet->setCellValue("C{$r}", $u->username ?: '-');
                $sheet->setCellValue("D{$r}", $u->email);
                $sheet->setCellValue("E{$r}", $u->getRoleNames()->implode(', ') ?: '-');
                $sheet->setCellValue("F{$r}", $u->karyawan?->nik ?? '-');
                $sheet->setCellValue("G{$r}", $u->karyawan?->jabatan?->nama_jabatan ?? '-');
                $sheet->setCellValue("H{$r}", $u->karyawan?->divisi?->nama_divisi ?? '-');
                $sheet->getStyle("A{$r}:H{$r}")->applyFromArray($cellBorder);
                $r++;
            }
            foreach (range('A', 'H') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        };

        $fillSheet($spreadsheet->getActiveSheet(), 'Admin & Manajemen', $adminUsers);
        $fillSheet($spreadsheet->createSheet(), 'Karyawan', $karyawanUsers);
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Daftar_Users_' . date('Ymd_His') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function filteredUsers(string $q, string $roleFilter)
    {
        return User::with(['roles', 'karyawan.jabatan', 'karyawan.divisi'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when($roleFilter !== '', function ($query) use ($roleFilter) {
                $query->whereHas('roles', fn ($r) => $r->where('name', $roleFilter));
            })
            ->orderBy('name')
            ->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['nullable', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ]);

        if (array_intersect($validated['roles'], ['Karyawan', 'Host Live'])) {
            return back()->with('error', 'Akun Karyawan / Host Live harus digenerate dari halaman Data Karyawan agar terafiliasi.');
        }

        $username = strtolower(trim((string) ($validated['username'] ?? '')));
        if ($username === '') {
            $base = strtolower((string) preg_replace('/[^a-zA-Z0-9._-]/', '', explode('@', $validated['email'])[0] ?? 'user')) ?: 'user';
            $username = $base;
            $suffix = 2;
            while (User::where('username', $username)->exists()) {
                $username = $base . $suffix;
                $suffix++;
            }
        }

        $user = User::create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->syncRoles($validated['roles']);

        return redirect()->route('users.index')->with('success', "User {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['nullable', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ]);

        if (
            $user->hasRole('Super Admin')
            && !in_array('Super Admin', $validated['roles'], true)
            && User::role('Super Admin')->count() <= 1
        ) {
            return back()->with('error', 'Minimal harus ada 1 user dengan role Super Admin.');
        }

        $payload = [
            'name' => $validated['name'],
            'username' => trim((string) ($validated['username'] ?? '')) !== '' ? strtolower(trim((string) $validated['username'])) : $user->username,
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        $user->syncRoles($validated['roles']);

        return redirect()->route('users.index')->with('success', "Data user {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->hasRole('Super Admin') && User::role('Super Admin')->count() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 user dengan role Super Admin.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')->with('success', "User {$name} berhasil dihapus.");
    }

    public function loginAs(Request $request, User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda sudah login menggunakan akun ini.');
        }

        if (!$request->session()->has('impersonator_id')) {
            $request->session()->put('impersonator_id', auth()->id());
        }

        Auth::login($user);
        $request->session()->regenerate();

        $isMobileOnly = !$user->can('dashboard.view');

        return redirect()
            ->route($isMobileOnly ? 'mobile.dashboard' : 'dashboard')
            ->with('success', "Berhasil Login As sebagai {$user->name}.");
    }

    public function leaveImpersonate(Request $request)
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        if (!$impersonatorId) {
            return redirect()->route('dashboard');
        }

        $original = User::find($impersonatorId);
        if (!$original) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login');
        }

        Auth::login($original);
        $request->session()->regenerate();

        return redirect()->route('users.index')->with('success', "Kembali ke akun {$original->name}.");
    }
}
