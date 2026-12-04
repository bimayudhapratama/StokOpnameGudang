<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function create(): View
    {
        $users = User::query()
            ->with('role')
            ->orderBy('username')
            ->get();

        return view('admin.buatakun', compact('users'));
    }

    public function edit(User $user): View
    {
        $users = User::query()
            ->with('role')
            ->orderBy('username')
            ->get();

        return view('admin.buatakun', [
            'users' => $users,
            'userToEdit' => $user->load('role'),
            'roleAkun' => $user->role?->nama_role === 'Admin' ? 'admin' : 'user',
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'user'])],
        ]);

        $role = $this->resolveRole($validated['role']);
        $user = User::query()->create([
            'username' => $validated['username'],
            'name' => $validated['username'],   
            'password' => $validated['password'],
            'plain_text' => $request->password,
            'id_role' => $role->id_role,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Akun berhasil dibuat.',
                'user' => [
                    'username' => $user->username,
                    'role' => $role->nama_role,
                ],
            ], 201);
        }

        return redirect()
            ->route('admin.buatakun')
            ->with('success', 'Akun berhasil dibuat.');
    }

    public function update(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash:ascii',
                Rule::unique('users', 'username')->ignore($user),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'user'])],
        ]);

        $role = $this->resolveRole($validated['role']);
        $attributes = [
            'username' => $validated['username'],
            'name' => $validated['username'],
            'plain_text' => $request->password,
            'id_role' => $role->id_role,
        ];

        if (! empty($validated['password'])) {
            $attributes['password'] = $validated['password'];
        }

        $user->update($attributes);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Akun berhasil diperbarui.',
                'user' => [
                    'username' => $user->username,
                    'role' => $role->nama_role,
                ],
            ]);
        }

        return redirect()
            ->route('admin.buatakun')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $username = $user->username;
        $user->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Akun berhasil dihapus.',
                'user' => ['username' => $username],
            ]);
        }

        return redirect()
            ->route('admin.buatakun')
            ->with('success', 'Akun berhasil dihapus.');
    }

    private function resolveRole(string $role): Role
    {
        $namaRole = $role === 'admin' ? 'Admin' : 'Karyawan';

        return Role::query()->firstOrCreate(['nama_role' => $namaRole]);
    }
}
