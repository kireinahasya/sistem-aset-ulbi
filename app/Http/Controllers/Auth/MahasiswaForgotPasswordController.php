<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Support\AkunTerakhir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class MahasiswaForgotPasswordController extends Controller
{
    private const PESAN_DIBATASI = 'Permintaan tautan sebelumnya masih diproses. Tunggu sebentar sebelum mencoba lagi.';

    private const PESAN_GAGAL = 'Tautan belum bisa dikirim karena layanan email sedang bermasalah. Coba lagi beberapa saat.';

    /**
     * Tampilkan halaman permintaan tautan lupa kata sandi.
     *
     * Jika perangkat ini pernah dipakai mendaftar/masuk, tampilkan satu tombol
     * kirim ke email akun terakhir. Jika tidak, minta email akun secara manual.
     */
    public function create(Request $request): View
    {
        $manual = $request->boolean('ganti');
        $akun = $manual ? null : AkunTerakhir::mahasiswa($request);

        return view('auth.forgot-password', [
            'akun' => $akun,
            'terkirimKe' => $request->session()->get('reset_terkirim'),
            'kirimUlangUrl' => route(
                'password.request',
                $akun ? [] : ['ganti' => 1],
            ),
        ]);
    }

    /**
     * Kirim tautan atur ulang kata sandi ke email terdaftar.
     */
    public function store(Request $request): RedirectResponse
    {
        $manual = ! $request->filled('npm');
        $tujuan = $manual
            ? redirect()->route('password.request', ['ganti' => 1])
            : redirect()->route('password.request');

        if (! $manual) {
            $validated = $request->validate([
                'npm' => ['required', 'string', 'digits:9'],
            ], [
                'npm.required' => 'NPM tidak dikenali. Minta tautan baru dari halaman lupa kata sandi.',
                'npm.string' => 'NPM tidak dikenali. Minta tautan baru dari halaman lupa kata sandi.',
                'npm.digits' => 'NPM tidak dikenali. Minta tautan baru dari halaman lupa kata sandi.',
            ]);

            $email = Mahasiswa::where('npm', $validated['npm'])->value('email');

            if (! is_string($email) || trim($email) === '') {
                return $tujuan->with('reset_terkirim', 'email terdaftar');
            }
        } else {
            $request->merge([
                'email' => Str::lower(trim((string) $request->input('email'))),
            ]);

            $validated = $request->validate([
                'email' => ['required', 'string', 'email'],
            ], [
                'email.required' => 'Isi alamat email.',
                'email.email' => 'Masukkan alamat email yang valid.',
            ]);

            $email = $validated['email'];
        }

        try {
            $status = Password::broker('mahasiswa')->sendResetLink([
                'email' => $email,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return $tujuan->with('status', self::PESAN_GAGAL);
        }

        if ($status === Password::RESET_THROTTLED) {
            return $tujuan->with('status', self::PESAN_DIBATASI);
        }

        // Halaman konfirmasi memakai pesan yang sama untuk email terdaftar maupun
        // tidak, agar tidak membocorkan apakah suatu email memiliki akun.
        return $tujuan->with('reset_terkirim', $email);
    }
}
