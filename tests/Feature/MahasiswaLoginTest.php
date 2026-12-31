<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Support\AkunTerakhir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaLoginTest extends TestCase
{
    use RefreshDatabase;

    private function buatMahasiswa(array $attributes = []): Mahasiswa
    {
        return Mahasiswa::create(array_merge([
            'npm' => '613239001',
            'nama_mahasiswa' => 'Alya Putri Ramadhani',
            'email' => 'alya.uji@example.invalid',
            'program_studi' => 'D3 Teknik Informatika',
            'kode_prodi' => '613',
            'angkatan' => 2023,
            'status_mahasiswa' => 'aktif',
            'jumlah_organisasi' => 0,
            'password' => 'rahasia123',
        ], $attributes));
    }

    public function test_halaman_masuk_memakai_npm_dan_kata_sandi(): void
    {
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('for="npm"', false)
            ->assertSee('name="npm"', false)
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('name="email"', false);
    }

    public function test_mahasiswa_bisa_masuk_dengan_npm_dan_kata_sandi(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $response = $this->post('/masuk', [
            'npm' => '613239001',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('home'))
            ->assertCookie(AkunTerakhir::COOKIE, '613239001');
        $this->assertAuthenticatedAs($mahasiswa, 'mahasiswa');
        $this->assertGuest('web');
        $this->assertSame('Alya', $mahasiswa->namaPanggilan());

        $this->get('/')
            ->assertOk()
            ->assertSee('aria-label="Halo Alya! tangan melambai">Halo Alya! 👋</span>', false)
            ->assertDontSee('Selamat datang')
            ->assertDontSee('Alya Putri Ramadhani')
            ->assertSee('Keluar');
    }

    public function test_halaman_masuk_mengisi_npm_akun_terakhir_dari_perangkat(): void
    {
        $this->withCookie(AkunTerakhir::COOKIE, '613239001')
            ->get('/masuk')
            ->assertOk()
            ->assertSee('value="613239001"', false);
    }

    public function test_isian_npm_yang_gagal_tidak_tertimpa_npm_akun_terakhir(): void
    {
        $this->buatMahasiswa();

        $this->withCookie(AkunTerakhir::COOKIE, '613239001')
            ->from('/masuk')
            ->post('/masuk', [
                'npm' => '613249002',
                'password' => 'salah-terus',
            ])
            ->assertRedirect('/masuk');

        $this->withCookie(AkunTerakhir::COOKIE, '613239001')
            ->get('/masuk')
            ->assertOk()
            ->assertSee('value="613249002"', false)
            ->assertDontSee('value="613239001"', false);
    }

    public function test_mahasiswa_bisa_memilih_ingat_saya(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->post('/masuk', [
            'npm' => '613239001',
            'password' => 'rahasia123',
            'remember' => '1',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($mahasiswa, 'mahasiswa');
        $this->assertNotNull($mahasiswa->fresh()->remember_token);
    }

    public function test_kata_sandi_salah_ditolak_dengan_pesan_jelas(): void
    {
        $this->buatMahasiswa();

        $this->from('/masuk')
            ->post('/masuk', [
                'npm' => '613239001',
                'password' => 'salah-total',
            ])
            ->assertRedirect('/masuk');

        $this->assertGuest('mahasiswa');

        $this->get('/masuk')
            ->assertSee('NPM atau kata sandi tidak sesuai.')
            ->assertSee('value="613239001"', false);
    }

    public function test_npm_tidak_terdaftar_ditolak(): void
    {
        $this->buatMahasiswa();

        $this->from('/masuk')
            ->post('/masuk', [
                'npm' => '999999999',
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['npm' => 'NPM atau kata sandi tidak sesuai.']);

        $this->assertGuest('mahasiswa');
    }

    public function test_npm_dan_kata_sandi_wajib_valid(): void
    {
        $this->from('/masuk')
            ->post('/masuk', [
                'npm' => '123',
                'password' => '',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors([
                'npm' => 'NPM harus 9 digit angka.',
                'password' => 'Isi kata sandi.',
            ]);

        $this->assertGuest('mahasiswa');
    }

    public function test_percobaan_masuk_dibatasi_setelah_lima_kali_gagal(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/masuk')
                ->post('/masuk', [
                    'npm' => '613239001',
                    'password' => 'salah-terus',
                ])
                ->assertSessionHasErrors('npm');
        }

        $response = $this->from('/masuk')
            ->post('/masuk', [
                'npm' => '613239001',
                'password' => 'salah-terus',
            ]);

        $response->assertSessionHasErrors('npm');
        $pesan = session('errors')->first('npm');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk.', $pesan);

        // Walau kata sandi benar, selama masih dibatasi tetap tidak boleh masuk.
        $this->from('/masuk')
            ->post('/masuk', [
                'npm' => '613239001',
                'password' => 'rahasia123',
            ]);

        $this->assertGuest('mahasiswa');
    }

    public function test_mahasiswa_yang_sudah_masuk_diarahkan_dari_halaman_masuk(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get('/masuk')
            ->assertRedirect(route('home'));
    }

    public function test_mahasiswa_bisa_keluar(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->post('/keluar')
            ->assertRedirect(route('home'))
            ->assertCookie(AkunTerakhir::COOKIE, '613239001');

        $this->assertGuest('mahasiswa');

        $this->get('/')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertDontSee('Keluar');
    }

    public function test_beranda_tamu_menampilkan_sapaan_umum_tanpa_nama(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Halo! 👋')
            ->assertDontSee('Selamat datang')
            ->assertDontSee('Halo Alya')
            ->assertSee('Masuk');
    }

    public function test_tamu_yang_mencoba_keluar_diarahkan_ke_halaman_masuk(): void
    {
        $this->post('/keluar')->assertRedirect(route('login'));

        $this->assertGuest('mahasiswa');
    }
}
