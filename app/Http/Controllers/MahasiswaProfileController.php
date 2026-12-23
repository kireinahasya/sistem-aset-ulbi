<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MahasiswaProfileController extends Controller
{
    /**
     * Tampilkan profil dan formulir ganti kata sandi mahasiswa.
     */
    public function show(Request $request): View
    {
        return view('profile.show', [
            'mahasiswa' => $request->user('mahasiswa'),
        ]);
    }

    /**
     * Perbarui kata sandi mahasiswa yang sedang masuk.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var Mahasiswa $mahasiswa */
        $mahasiswa = $request->user('mahasiswa');

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => 'Isi kata sandi saat ini.',
        ]);

        if (! Hash::check($validated['current_password'], (string) $mahasiswa->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        $baru = $request->validate([
            'password' => ['required', 'string', 'min:8'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'password.required' => 'Isi kata sandi baru.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password_confirmation.required' => 'Ulangi kata sandi baru.',
        ]);

        if ($baru['password'] !== $baru['password_confirmation']) {
            throw ValidationException::withMessages([
                'password' => 'Konfirmasi kata sandi baru belum sama.',
            ]);
        }

        if ($baru['password'] === $validated['current_password']) {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            ]);
        }

        $mahasiswa->forceFill([
            'password' => $baru['password'],
            'remember_token' => Str::random(60),
        ])->save();

        // Perbarui cookie "ingat saya" agar sesi di perangkat ini tetap berlaku
        // setelah token ingat saya diganti.
        $guard = Auth::guard('mahasiswa');

        if ($request->cookies->has($guard->getRecallerName())) {
            $guard->login($mahasiswa, true);
        }

        return redirect()
            ->route('profile.show')
            ->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
