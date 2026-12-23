<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MahasiswaResetPasswordController extends Controller
{
    /**
     * Tampilkan halaman atur ulang kata sandi dari tautan email.
     */
    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Simpan kata sandi baru setelah token dan email cocok.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'token.required' => 'Tautan atur ulang tidak lengkap. Minta tautan baru.',
            'email.required' => 'Isi alamat email.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Isi kata sandi baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
        ]);

        $status = Password::broker('mahasiswa')->reset(
            [
                'token' => $validated['token'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'password_confirmation' => (string) $request->input('password_confirmation'),
            ],
            function (Mahasiswa $mahasiswa, string $password): void {
                $mahasiswa->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($mahasiswa));
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.');
        }

        return back()
            ->withInput($request->only('email', 'token'))
            ->withErrors([
                'token' => 'Tautan atur ulang tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
            ]);
    }
}
