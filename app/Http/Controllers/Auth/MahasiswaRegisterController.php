<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Support\AkunTerakhir;
use App\Support\ProgramStudi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MahasiswaRegisterController extends Controller
{
    /**
     * Tampilkan halaman pendaftaran akun mahasiswa.
     */
    public function create(): View
    {
        return view('auth.register', [
            'programStudi' => ProgramStudi::names(),
        ]);
    }

    /**
     * Aktifkan akun hasil impor dataset yang belum memiliki kata sandi.
     * NPM dan program studi wajib cocok dengan data dataset; nama tetap
     * diambil dari dataset, sedangkan email dan kata sandi diisi user.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'npm' => trim((string) $request->input('npm')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $npm = (string) $request->input('npm');
        $existing = preg_match('/^\d{9}$/', $npm) === 1
            ? Mahasiswa::where('npm', $npm)->first()
            : null;

        $validator = Validator::make($request->all(), [
            'npm' => ['required', 'string', 'digits:9'],
            'program_studi' => ['required', 'string', Rule::in(ProgramStudi::names())],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('mahasiswa', 'email')->ignore($existing?->id),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'npm.required' => 'Isi NPM.',
            'npm.string' => 'NPM harus 9 digit angka.',
            'npm.digits' => 'NPM harus 9 digit angka.',
            'program_studi.required' => 'Pilih program studi.',
            'program_studi.in' => 'Program studi tidak dikenali.',
            'email.required' => 'Isi alamat email.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'password.required' => 'Isi kata sandi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
        ]);

        $validator->after(function ($validator) use ($existing, $request, $npm) {
            if (preg_match('/^\d{9}$/', $npm) !== 1) {
                return;
            }

            if (! $existing) {
                $validator->errors()->add('npm', 'NPM tidak terdaftar di data mahasiswa.');

                return;
            }

            if (! $validator->errors()->has('program_studi')
                && $request->input('program_studi') !== $existing->program_studi) {
                $validator->errors()->add('program_studi', 'Program studi tidak sesuai dengan data NPM.');
            }

            if ($existing->password !== null) {
                $validator->errors()->add('npm', 'NPM sudah terdaftar. Silakan masuk.');
            }
        });

        $validated = $validator->validate();

        // Nama dan data akademik tetap dari dataset; user hanya mengisi email dan kata sandi.
        $existing->fill([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);
        $existing->save();

        Auth::guard('mahasiswa')->login($existing);
        $request->session()->regenerate();
        AkunTerakhir::simpan($existing->npm);

        return redirect()->intended(route('home'));
    }
}
