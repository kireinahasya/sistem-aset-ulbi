<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MahasiswaRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function buatMahasiswa(array $attributes = []): Mahasiswa
    {
        return Mahasiswa::create(array_merge([
            'npm' => '613239001',
            'nama_mahasiswa' => 'Alya Putri Ramadhani',
            'email' => 'alya.lama@example.invalid',
            'program_studi' => 'D3 Administrasi Logistik',
            'kode_prodi' => '611',
            'angkatan' => 2023,
            'status_mahasiswa' => 'aktif',
            'jumlah_organisasi' => 0,
            'status_data' => 'DATA_PENGGUNA_DAN_CONTOH_STATUS',
        ], $attributes));
    }

    public function test_halaman_daftar_meminta_npm_nama_prodi_dan_email(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('name="npm"', false)
            ->assertDontSee('name="nim"', false)
            ->assertSee('name="nama_mahasiswa"', false)
            ->assertSee('name="program_studi"', false)
            ->assertSee('name="email"', false)
            ->assertSee('S2 Manajemen Logistik')
            ->assertSee('action="'.route('register.store').'"', false)
            ->assertSee('Dipakai untuk lupa kata sandi dan pemberitahuan peminjaman yang disetujui.');
    }

    public function test_mahasiswa_baru_bisa_mendaftar_dan_langsung_masuk(): void
    {
        $response = $this->post('/daftar', [
            'npm' => ' 613269999 ',
            'nama_mahasiswa' => '  Budi Uji  ',
            'program_studi' => 'D4 Teknik Informatika',
            'email' => ' Budi.Uji@Example.com ',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated('mahasiswa');

        $mahasiswa = Mahasiswa::where('npm', '613269999')->firstOrFail();

        $this->assertAuthenticatedAs($mahasiswa, 'mahasiswa');
        $this->assertSame('Budi Uji', $mahasiswa->nama_mahasiswa);
        $this->assertSame('budi.uji@example.com', $mahasiswa->email);
        $this->assertSame('D4 Teknik Informatika', $mahasiswa->program_studi);
        $this->assertSame('713', $mahasiswa->kode_prodi);
        $this->assertSame(2026, $mahasiswa->angkatan);
        $this->assertSame('aktif', $mahasiswa->status_mahasiswa);
        $this->assertSame(0, $mahasiswa->jumlah_organisasi);
        $this->assertSame('registrasi_mandiri', $mahasiswa->status_data);
        $this->assertNull($mahasiswa->email_verified_at);
        $this->assertNotSame('rahasia123', $mahasiswa->password);
        $this->assertTrue(Hash::check('rahasia123', $mahasiswa->password));

        $this->get('/')
            ->assertOk()
            ->assertSee('Budi Uji')
            ->assertSee('Keluar');
    }

    public function test_npm_dataset_yang_belum_punya_kata_sandi_bisa_diklaim_saat_daftar(): void
    {
        $existing = $this->buatMahasiswa([
            'organisasi' => 'HIMATIF',
            'jumlah_organisasi' => 2,
            'kategori_keikutsertaan' => 'contoh',
            'school' => 'contoh',
        ]);

        $this->assertNull($existing->password);

        $this->post('/daftar', [
            'npm' => '613239001',
            'nama_mahasiswa' => 'Alya Putri',
            'program_studi' => 'D3 Teknik Informatika',
            'email' => 'alya.putri@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseCount('mahasiswa', 1);
        $this->assertAuthenticated('mahasiswa');

        $claimed = $existing->fresh();

        $this->assertAuthenticatedAs($claimed, 'mahasiswa');
        $this->assertSame('Alya Putri', $claimed->nama_mahasiswa);
        $this->assertSame('alya.putri@example.com', $claimed->email);
        $this->assertSame('D3 Teknik Informatika', $claimed->program_studi);
        $this->assertSame('613', $claimed->kode_prodi);
        $this->assertSame(2023, $claimed->angkatan);
        $this->assertSame('HIMATIF', $claimed->organisasi);
        $this->assertSame(2, $claimed->jumlah_organisasi);
        $this->assertSame('DATA_PENGGUNA_DAN_CONTOH_STATUS', $claimed->status_data);
        $this->assertTrue(Hash::check('rahasia123', $claimed->password));
    }

    public function test_npm_yang_sudah_punya_kata_sandi_tidak_bisa_didaftarkan_ulang(): void
    {
        $existing = $this->buatMahasiswa([
            'email' => 'alya@example.com',
            'password' => 'sandiLama123',
        ]);

        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '613239001',
                'nama_mahasiswa' => 'Nama Baru',
                'program_studi' => 'D4 Teknik Informatika',
                'email' => 'email.baru@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['npm' => 'NPM sudah terdaftar. Silakan masuk.']);

        $this->assertGuest('mahasiswa');
        $this->assertDatabaseCount('mahasiswa', 1);

        $reloaded = $existing->fresh();
        $this->assertSame('alya@example.com', $reloaded->email);
        $this->assertSame('Alya Putri Ramadhani', $reloaded->nama_mahasiswa);
        $this->assertTrue(Hash::check('sandiLama123', $reloaded->password));
    }

    public function test_email_yang_sudah_dipakai_akun_lain_ditolak(): void
    {
        $this->buatMahasiswa([
            'email' => 'terpakai@example.com',
            'password' => 'sandiLama123',
        ]);

        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '613269998',
                'nama_mahasiswa' => 'Mahasiswa Baru',
                'program_studi' => 'S1 Sains Data',
                'email' => 'TERPAKAI@Example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['email' => 'Email sudah dipakai akun lain.']);

        $this->assertGuest('mahasiswa');
        $this->assertDatabaseCount('mahasiswa', 1);
        $this->assertDatabaseMissing('mahasiswa', ['npm' => '613269998']);
    }

    public function test_data_pendaftaran_tidak_valid_ditolak(): void
    {
        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '123',
                'nama_mahasiswa' => '',
                'program_studi' => 'S1 Fiktif',
                'email' => 'bukan-email',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors([
                'npm' => 'NPM harus 9 digit angka.',
                'nama_mahasiswa' => 'Isi nama lengkap.',
                'program_studi' => 'Program studi tidak dikenali.',
                'email' => 'Masukkan alamat email yang valid.',
                'password' => 'Kata sandi minimal 8 karakter.',
            ]);

        $this->assertGuest('mahasiswa');
        $this->assertDatabaseCount('mahasiswa', 0);
    }

    public function test_konfirmasi_kata_sandi_yang_tidak_sama_ditolak(): void
    {
        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '613269999',
                'nama_mahasiswa' => 'Budi Uji',
                'program_studi' => 'D4 Teknik Informatika',
                'email' => 'budi.uji@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia321',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi belum sama.']);

        $this->assertGuest('mahasiswa');
        $this->assertDatabaseCount('mahasiswa', 0);
    }

    public function test_mahasiswa_yang_sudah_masuk_diarahkan_dari_halaman_daftar(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get('/daftar')
            ->assertRedirect(route('home'));
    }
}
