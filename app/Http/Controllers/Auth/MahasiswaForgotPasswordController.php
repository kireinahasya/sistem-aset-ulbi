<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MahasiswaForgotPasswordController extends Controller
{
    /**
     * Tampilkan halaman permintaan tautan lupa kata sandi.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim tautan atur ulang kata sandi ke email terdaftar.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Isi alamat email.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $status = Password::broker('mahasiswa')->sendResetLink([
            'email' => $validated['email'],
        ]);

        if ($status === Password::RESET_THROTTLED) {
            return back()->with(
                'status',
                'Permintaan tautan sebelumnya masih diproses. Tunggu sebentar sebelum mencoba lagi.',
            );
        }

        // Pesan yang sama untuk email terdaftar maupun tidak agar tidak membocorkan data akun.
        return back()->with(
            'status',
            'Jika email terdaftar, tautan pemulihan telah dikirim. Periksa kotak masuk dan folder spam.',
        );
    }
}
