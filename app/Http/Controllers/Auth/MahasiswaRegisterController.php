<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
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
     * Buat akun mahasiswa baru atau aktifkan akun hasil impor dataset
     * yang belum memiliki kata sandi.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'npm' => trim((string) $request->input('npm')),
            'nama_mahasiswa' => trim((string) $request->input('nama_mahasiswa')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $npm = (string) $request->input('npm');
        $existing = preg_match('/^\d{9}$/', $npm) === 1
            ? Mahasiswa::where('npm', $npm)->first()
            : null;

        $validator = Validator::make($request->all(), [
            'npm' => ['required', 'string', 'digits:9'],
            'nama_mahasiswa' => ['required', 'string', 'max:255'],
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
            'nama_mahasiswa.required' => 'Isi nama lengkap.',
            'nama_mahasiswa.max' => 'Nama lengkap maksimal 255 karakter.',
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

        $validator->after(function ($validator) use ($existing) {
            if ($existing && $existing->password !== null) {
                $validator->errors()->add('npm', 'NPM sudah terdaftar. Silakan masuk.');
            }
        });

        $validated = $validator->validate();

        $akun = [
            'nama_mahasiswa' => $validated['nama_mahasiswa'],
            'program_studi' => $validated['program_studi'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ];

        if ($existing) {
            // Data impor belum punya kata sandi: pendaftaran mengaktifkan akun tersebut
            // tanpa menimpa data akademik lain (organisasi, angkatan, status data).
            $existing->fill(array_merge($akun, [
                'kode_prodi' => ProgramStudi::kode($validated['program_studi']),
                'angkatan' => $existing->angkatan ?? $this->angkatanDariNpm($validated['npm']),
            ]));
            $existing->save();
            $mahasiswa = $existing;
        } else {
            $mahasiswa = Mahasiswa::create(array_merge($akun, [
                'npm' => $validated['npm'],
                'kode_prodi' => ProgramStudi::kode($validated['program_studi']),
                'angkatan' => $this->angkatanDariNpm($validated['npm']),
                'status_mahasiswa' => 'aktif',
                'jumlah_organisasi' => 0,
                'status_data' => 'registrasi_mandiri',
            ]));
        }

        Auth::guard('mahasiswa')->login($mahasiswa);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    /**
     * Dua digit setelah kode prodi pada NPM adalah tahun angkatan.
     */
    private function angkatanDariNpm(string $npm): ?int
    {
        $tahun = 2000 + (int) substr($npm, 3, 2);

        return $tahun <= (int) date('Y') + 1 ? $tahun : null;
    }
}
