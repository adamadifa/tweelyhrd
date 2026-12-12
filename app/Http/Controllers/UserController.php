<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $users = User::with(['roles', 'karyawan'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when($roleFilter !== '', function ($query) use ($roleFilter) {
                $query->whereHas('roles', fn ($r) => $r->where('name', $roleFilter));
            })
            ->orderBy('name')
            ->get();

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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ]);

        if (array_intersect($validated['roles'], ['Karyawan', 'Host Live'])) {
            return back()->with('error', 'Akun Karyawan / Host Live harus digenerate dari halaman Data Karyawan agar terafiliasi.');
        }

        $user = User::create([
            'name' => $validated['name'],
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
