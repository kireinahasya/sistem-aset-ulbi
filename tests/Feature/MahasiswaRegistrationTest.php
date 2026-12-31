<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Support\AkunTerakhir;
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
            'program_studi' => 'D3 Teknik Informatika',
            'kode_prodi' => '613',
            'angkatan' => 2023,
            'status_mahasiswa' => 'aktif',
            'jumlah_organisasi' => 0,
            'status_data' => 'SINTETIS',
        ], $attributes));
    }

    public function test_halaman_daftar_hanya_meminta_npm_prodi_email_dan_kata_sandi(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('name="npm"', false)
            ->assertDontSee('name="nim"', false)
            ->assertDontSee('name="nama_mahasiswa"', false)
            ->assertDontSee('Nama lengkap')
            ->assertSee('name="program_studi"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('S2 Manajemen Logistik')
            ->assertSee('NPM dan program studi harus sesuai data mahasiswa.')
            ->assertSee('action="'.route('register.store').'"', false)
            ->assertSee('Dipakai untuk lupa kata sandi dan pemberitahuan peminjaman yang disetujui.');
    }

    public function test_npm_yang_tidak_terdaftar_di_dataset_ditolak(): void
    {
        $this->buatMahasiswa();

        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '613269999',
                'program_studi' => 'D4 Teknik Informatika',
                'email' => 'budi.uji@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['npm' => 'NPM tidak terdaftar di data mahasiswa.']);

        $this->assertGuest('mahasiswa');
        $this->assertDatabaseCount('mahasiswa', 1);
        $this->assertDatabaseMissing('mahasiswa', ['npm' => '613269999']);
    }

    public function test_npm_dataset_dengan_prodi_cocok_bisa_diklaim_dan_nama_tetap_dari_dataset(): void
    {
        $existing = $this->buatMahasiswa([
            'email' => 'mahasiswa01@example.invalid',
            'organisasi' => 'HIMATIF',
            'jumlah_organisasi' => 2,
            'kategori_keikutsertaan' => 'Tidak mengikuti',
            'school' => 'School of Information Technology',
        ]);

        $this->assertNull($existing->password);

        $this->post('/daftar', [
            'npm' => ' 613239001 ',
            'nama_mahasiswa' => 'Nama Palsu Dari Form',
            'program_studi' => 'D3 Teknik Informatika',
            'email' => ' Alya.Asli@Example.com ',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
            ->assertRedirect(route('home'))
            ->assertCookie(AkunTerakhir::COOKIE, '613239001');

        $this->assertDatabaseCount('mahasiswa', 1);
        $this->assertAuthenticated('mahasiswa');

        $claimed = $existing->fresh();

        $this->assertAuthenticatedAs($claimed, 'mahasiswa');
        $this->assertSame('Alya Putri Ramadhani', $claimed->nama_mahasiswa);
        $this->assertSame('alya.asli@example.com', $claimed->email);
        $this->assertSame('D3 Teknik Informatika', $claimed->program_studi);
        $this->assertSame('613', $claimed->kode_prodi);
        $this->assertSame(2023, $claimed->angkatan);
        $this->assertSame('HIMATIF', $claimed->organisasi);
        $this->assertSame(2, $claimed->jumlah_organisasi);
        $this->assertSame('SINTETIS', $claimed->status_data);
        $this->assertSame('School of Information Technology', $claimed->school);
        $this->assertSame('Tidak mengikuti', $claimed->kategori_keikutsertaan);
        $this->assertNull($claimed->email_verified_at);
        $this->assertTrue(Hash::check('rahasia123', $claimed->password));

        $this->get('/')
            ->assertOk()
            ->assertSee('aria-label="Halo Alya! tangan melambai">Halo Alya! 👋</span>', false)
            ->assertDontSee('Selamat datang')
            ->assertDontSee('Halo Alya Putri Ramadhani')
            ->assertDontSee('Alya Putri Ramadhani')
            ->assertDontSee('nav-user', false)
            ->assertSee('Keluar');
    }

    public function test_program_studi_yang_tidak_sesuai_dengan_dataset_ditolak(): void
    {
        $existing = $this->buatMahasiswa([
            'email' => 'mahasiswa01@example.invalid',
            'program_studi' => 'D3 Teknik Informatika',
        ]);

        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '613239001',
                'program_studi' => 'D4 Teknik Informatika',
                'email' => 'alya.asli@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['program_studi' => 'Program studi tidak sesuai dengan data NPM.']);

        $this->assertGuest('mahasiswa');

        $reloaded = $existing->fresh();
        $this->assertSame('mahasiswa01@example.invalid', $reloaded->email);
        $this->assertNull($reloaded->password);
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
                'program_studi' => 'D3 Teknik Informatika',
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
        $this->assertTrue(Hash::check('sandiLama123', $reloaded->password));
    }

    public function test_email_yang_sudah_dipakai_akun_lain_ditolak(): void
    {
        $first = $this->buatMahasiswa([
            'email' => 'mahasiswa01@example.invalid',
            'program_studi' => 'D3 Teknik Informatika',
        ]);

        $this->buatMahasiswa([
            'npm' => '613249002',
            'nama_mahasiswa' => 'Rizky Aditya Pratama',
            'email' => 'terpakai@example.com',
            'program_studi' => 'D3 Teknik Informatika',
        ]);

        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '613239001',
                'program_studi' => 'D3 Teknik Informatika',
                'email' => 'TERPAKAI@Example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['email' => 'Email sudah dipakai akun lain.']);

        $this->assertGuest('mahasiswa');
        $this->assertDatabaseCount('mahasiswa', 2);

        $reloaded = $first->fresh();
        $this->assertSame('mahasiswa01@example.invalid', $reloaded->email);
        $this->assertNull($reloaded->password);
    }

    public function test_data_pendaftaran_tidak_valid_ditolak(): void
    {
        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '123',
                'program_studi' => 'S1 Fiktif',
                'email' => 'bukan-email',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors([
                'npm' => 'NPM harus 9 digit angka.',
                'program_studi' => 'Program studi tidak dikenali.',
                'email' => 'Masukkan alamat email yang valid.',
                'password' => 'Kata sandi minimal 8 karakter.',
            ]);

        $this->assertGuest('mahasiswa');
        $this->assertDatabaseCount('mahasiswa', 0);
    }

    public function test_konfirmasi_kata_sandi_yang_tidak_sama_ditolak(): void
    {
        $existing = $this->buatMahasiswa([
            'email' => 'mahasiswa01@example.invalid',
        ]);

        $this->from('/daftar')
            ->post('/daftar', [
                'npm' => '613239001',
                'program_studi' => 'D3 Teknik Informatika',
                'email' => 'alya.asli@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia321',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi belum sama.']);

        $this->assertGuest('mahasiswa');

        $reloaded = $existing->fresh();
        $this->assertSame('mahasiswa01@example.invalid', $reloaded->email);
        $this->assertNull($reloaded->password);
    }

    public function test_mahasiswa_yang_sudah_masuk_diarahkan_dari_halaman_daftar(): void
    {
        $mahasiswa = $this->buatMahasiswa(['password' => 'rahasia123']);

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get('/daftar')
            ->assertRedirect(route('home'));
    }
}
