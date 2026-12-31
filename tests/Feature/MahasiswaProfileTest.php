<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MahasiswaProfileTest extends TestCase
{
    use RefreshDatabase;

    private function buatMahasiswa(array $attributes = []): Mahasiswa
    {
        return Mahasiswa::create(array_merge([
            'npm' => '613239001',
            'nama_mahasiswa' => 'Alya Putri Ramadhani',
            'email' => 'alya@example.com',
            'program_studi' => 'D3 Teknik Informatika',
            'kode_prodi' => '613',
            'angkatan' => 2023,
            'status_mahasiswa' => 'aktif',
            'jumlah_organisasi' => 0,
            'password' => 'rahasia123',
        ], $attributes));
    }

    public function test_tamu_diarahkan_ke_halaman_masuk_dari_profil_dan_ganti_kata_sandi(): void
    {
        $this->get('/profil')->assertRedirect(route('login'));
        $this->put('/profil/kata-sandi', [])->assertRedirect(route('login'));
    }

    public function test_halaman_profil_menampilkan_data_akun_dan_formulir_ganti_kata_sandi(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get('/profil')
            ->assertOk()
            ->assertSee('Profil mahasiswa')
            ->assertSee('Alya Putri Ramadhani')
            ->assertSee('613239001')
            ->assertSee('D3 Teknik Informatika')
            ->assertSee('2023')
            ->assertSee('alya@example.com')
            ->assertSee('Aktif')
            ->assertSee('Ganti kata sandi')
            ->assertSee('action="'.route('profile.password.update').'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('autocomplete="new-password"', false);
    }

    public function test_navbar_menampilkan_menu_akun_dengan_tautan_profil_saat_mahasiswa_masuk(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get('/')
            ->assertOk()
            ->assertSee('class="nav-account" data-account-menu', false)
            ->assertSee('href="'.route('profile.show').'"', false)
            ->assertSee('Profil')
            ->assertSee('href="'.route('borrowings.index').'"', false)
            ->assertSee('Pengajuan saya')
            ->assertSee('Keluar');
    }

    public function test_mahasiswa_bisa_mengganti_kata_sandi_dengan_kata_sandi_saat_ini(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $mahasiswa->forceFill(['remember_token' => 'token-lama'])->save();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->put('/profil/kata-sandi', [
                'current_password' => 'rahasia123',
                'password' => 'sandibaru456',
                'password_confirmation' => 'sandibaru456',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

        $segar = $mahasiswa->fresh();

        $this->assertAuthenticatedAs($segar, 'mahasiswa');
        $this->assertTrue(Hash::check('sandibaru456', $segar->password));
        $this->assertFalse(Hash::check('rahasia123', $segar->password));
        $this->assertNotNull($segar->remember_token);
        $this->assertNotSame('token-lama', $segar->remember_token);

        $this->get('/profil')
            ->assertOk()
            ->assertSee('Kata sandi berhasil diperbarui.');

        $this->post('/keluar')->assertRedirect(route('home'));
        $this->assertGuest('mahasiswa');

        $this->from('/masuk')
            ->post('/masuk', [
                'npm' => '613239001',
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/masuk');
        $this->assertGuest('mahasiswa');

        $this->post('/masuk', [
            'npm' => '613239001',
            'password' => 'sandibaru456',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($segar, 'mahasiswa');
    }

    public function test_kata_sandi_saat_ini_salah_menolak_perubahan(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $mahasiswa->forceFill(['remember_token' => 'token-lama'])->save();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->from('/profil')
            ->put('/profil/kata-sandi', [
                'current_password' => 'salah-total',
                'password' => 'sandibaru456',
                'password_confirmation' => 'sandibaru456',
            ])
            ->assertRedirect('/profil');

        $segar = $mahasiswa->fresh();

        $this->assertAuthenticatedAs($segar, 'mahasiswa');
        $this->assertTrue(Hash::check('rahasia123', $segar->password));
        $this->assertSame('token-lama', $segar->remember_token);

        $this->get('/profil')
            ->assertOk()
            ->assertSee('Kata sandi saat ini tidak sesuai.');
    }

    public function test_kata_sandi_baru_dan_konfirmasi_wajib_diisi(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->from('/profil')
            ->put('/profil/kata-sandi', [
                'current_password' => 'rahasia123',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors([
                'password' => 'Isi kata sandi baru.',
                'password_confirmation' => 'Ulangi kata sandi baru.',
            ]);

        $this->assertTrue(Hash::check('rahasia123', $mahasiswa->fresh()->password));
    }

    public function test_kata_sandi_baru_minimal_delapan_karakter(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->from('/profil')
            ->put('/profil/kata-sandi', [
                'current_password' => 'rahasia123',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors(['password' => 'Kata sandi baru minimal 8 karakter.']);

        $this->assertTrue(Hash::check('rahasia123', $mahasiswa->fresh()->password));
    }

    public function test_konfirmasi_kata_sandi_baru_harus_sama(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->from('/profil')
            ->put('/profil/kata-sandi', [
                'current_password' => 'rahasia123',
                'password' => 'sandibaru456',
                'password_confirmation' => 'sandibaru789',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi baru belum sama.']);

        $this->assertTrue(Hash::check('rahasia123', $mahasiswa->fresh()->password));
    }

    public function test_kata_sandi_baru_harus_berbeda_dari_kata_sandi_saat_ini(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->from('/profil')
            ->put('/profil/kata-sandi', [
                'current_password' => 'rahasia123',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors(['password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.']);

        $this->assertTrue(Hash::check('rahasia123', $mahasiswa->fresh()->password));
    }

    public function test_pilihan_ingat_saya_tetap_berlaku_setelah_ganti_kata_sandi(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->post('/masuk', [
            'npm' => '613239001',
            'password' => 'rahasia123',
            'remember' => '1',
        ])->assertRedirect(route('home'));

        $recaller = Auth::guard('mahasiswa')->getRecallerName();

        $this->put('/profil/kata-sandi', [
            'current_password' => 'rahasia123',
            'password' => 'sandibaru456',
            'password_confirmation' => 'sandibaru456',
        ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.')
            ->assertCookie($recaller);

        $this->assertAuthenticatedAs($mahasiswa->fresh(), 'mahasiswa');
        $this->assertTrue(Hash::check('sandibaru456', $mahasiswa->fresh()->password));
    }
}
