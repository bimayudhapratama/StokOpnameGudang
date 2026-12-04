<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended($this->defaultDestination());
        }

        return view('login');
    }

    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($validated)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Username atau password salah.',
                ], 422);
            }

            return back()
                ->withErrors(['username' => 'Username atau password salah.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();
        $destination = $this->defaultDestination();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Login berhasil.',
                'redirect_url' => $destination,
            ]);
        }

        return redirect()->intended($destination);
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Logout berhasil.',
            ]);
        }

        return redirect()->route('login');
    }

    private function defaultDestination(): string
    {
        return Auth::user()?->role?->nama_role === 'Karyawan'
            ? route('barang.keluar.scan')
            : route('dashboard');
    }
}
