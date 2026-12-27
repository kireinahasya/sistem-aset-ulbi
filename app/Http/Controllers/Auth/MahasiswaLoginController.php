<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AkunTerakhir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MahasiswaLoginController extends Controller
{
    /**
     * Tampilkan halaman masuk mahasiswa.
     */
    public function create(Request $request): View
    {
        return view('auth.login', [
            'npmTerakhir' => AkunTerakhir::npm($request),
        ]);
    }

    /**
     * Proses masuk memakai NPM dan kata sandi.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'npm' => trim((string) $request->input('npm')),
        ]);

        $validated = $request->validate([
            'npm' => ['required', 'string', 'digits:9'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ], [
            'npm.required' => 'Isi NPM.',
            'npm.string' => 'NPM harus 9 digit angka.',
            'npm.digits' => 'NPM harus 9 digit angka.',
            'password.required' => 'Isi kata sandi.',
            'remember.boolean' => 'Pilihan ingat saya tidak valid.',
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['npm']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'npm' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $guard = Auth::guard('mahasiswa');

        if (! $guard->attempt(
            ['npm' => $validated['npm'], 'password' => $validated['password']],
            $request->boolean('remember'),
        )) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'npm' => 'NPM atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        AkunTerakhir::simpan($validated['npm']);

        return redirect()->intended(route('home'));
    }

    /**
     * Keluar dari sesi mahasiswa.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $npm = Auth::guard('mahasiswa')->user()?->npm;

        if (is_string($npm)) {
            AkunTerakhir::simpan($npm);
        }

        Auth::guard('mahasiswa')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
