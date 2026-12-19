<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $departments = Department::orderBy('code')->get();

        $query = User::query()->with('department');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role')->toString());
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        $users = $query->orderBy('role')->orderBy('name')->paginate(15)->withQueryString();

        return view('users.index', [
            'users' => $users,
            'departments' => $departments,
            'roles' => User::ROLES,
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'departments' => Department::active()->orderBy('code')->get(),
            'roles' => User::ROLES,
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::create([
            'name' => $data['name'],
            'nik' => $data['nik'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'department_id' => $data['department_id'] ?? null,
            'role' => $data['role'],
            'receive_notifications' => $request->boolean('receive_notifications', false),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'departments' => Department::orderBy('code')->get(),
            'roles' => User::ROLES,
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $payload = [
            'name' => $data['name'],
            'nik' => $data['nik'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'role' => $data['role'],
            'receive_notifications' => $request->boolean('receive_notifications', false),
            'is_active' => $request->boolean('is_active', false),
        ];

        // Hindari admin menonaktifkan akunnya sendiri
        if ($user->id === $request->user()->id) {
            $payload['is_active'] = true;
        }

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return redirect()
            ->route('users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($request->string('new_password')->toString()),
        ]);

        return back()->with('success', "Password untuk {$user->name} berhasil di-reset.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dinonaktifkan.');
        }

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $label = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->name} berhasil {$label}.");
    }

    public function toggleNotification(User $user): RedirectResponse
    {
        $user->update(['receive_notifications' => ! $user->receive_notifications]);

        $label = $user->receive_notifications ? 'diaktifkan sebagai penerima notifikasi' : 'dinonaktifkan dari penerima notifikasi';

        return back()->with('success', "{$user->name} berhasil {$label}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dihapus.');
        }

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $hasHistory = $user->createdSafetyRecords()->exists()
            || \App\Models\SafetyIncident::where('created_by', $user->id)->exists()
            || \App\Models\AccidentReport::where('created_by', $user->id)->exists()
            || \App\Models\MonthlyManHour::where('created_by', $user->id)->exists();

        if ($hasHistory) {
            return back()->with('error', "Pengguna {$user->name} memiliki riwayat pelaporan K3 / kecelakaan / man-hours (bukti audit). Nonaktifkan akun saja.");
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "Pengguna {$name} berhasil dihapus.");
    }
}
