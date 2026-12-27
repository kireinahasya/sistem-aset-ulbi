<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Notifications\ResetMahasiswaPassword;
use App\Support\AkunTerakhir;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class MahasiswaPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function buatMahasiswa(array $attributes = []): Mahasiswa
    {
        return Mahasiswa::create(array_merge([
            'npm' => '613239001',
            'nama_mahasiswa' => 'Alya Putri',
            'email' => 'alya@example.com',
            'program_studi' => 'D3 Teknik Informatika',
            'kode_prodi' => '613',
            'angkatan' => 2023,
            'status_mahasiswa' => 'aktif',
            'jumlah_organisasi' => 0,
            'password' => 'rahasia123',
        ], $attributes));
    }

    public function test_halaman_lupa_kata_sandi_menampilkan_form_email(): void
    {
        $this->get('/lupa-kata-sandi')
            ->assertOk()
            ->assertSee('action="'.route('password.email').'"', false)
            ->assertSee('name="email"', false);
    }

    public function test_dengan_akun_terakhir_halaman_lupa_kata_sandi_cukup_satu_tombol_kirim(): void
    {
        $this->buatMahasiswa();

        $this->withCookie(AkunTerakhir::COOKIE, '613239001')
            ->get('/lupa-kata-sandi')
            ->assertOk()
            ->assertSee('action="'.route('password.email').'"', false)
            ->assertSee('name="npm" value="613239001"', false)
            ->assertSee('alya@example.com')
            ->assertSee('Kirim tautan ke email')
            ->assertDontSee('name="email"', false)
            ->assertDontSee('name="npm" type="text"', false);
    }

    public function test_tombol_kirim_ke_email_mengirim_notifikasi_ke_email_terdaftar(): void
    {
        Notification::fake();

        $mahasiswa = $this->buatMahasiswa([
            'email' => 'email.aktif.hasil.registrasi@example.com',
        ]);

        $this->withCookie(AkunTerakhir::COOKIE, '613239001')
            ->from('/lupa-kata-sandi')
            ->post('/lupa-kata-sandi', ['npm' => '613239001'])
            ->assertRedirect('/lupa-kata-sandi')
            ->assertSessionHas('reset_terkirim', $mahasiswa->email);

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $mahasiswa->email]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'alya@example.com']);

        $this->withCookie(AkunTerakhir::COOKIE, '613239001')
            ->get('/lupa-kata-sandi')
            ->assertOk()
            ->assertSee('Periksa email Anda')
            ->assertSee('Tautan atur ulang kata sandi telah dikirim ke email terdaftar akun Anda:')
            ->assertSee($mahasiswa->email)
            ->assertSee('kirim ulang tautan')
            ->assertDontSee('Kirim tautan ke email');

        Notification::assertSentTo(
            $mahasiswa,
            ResetMahasiswaPassword::class,
            function (ResetMahasiswaPassword $notification) use ($mahasiswa) {
                $stored = DB::table('password_reset_tokens')->where('email', $mahasiswa->email)->value('token');

                return is_string($stored) && Hash::check($notification->token, $stored);
            },
        );
    }

    public function test_tautan_gunakan_email_lain_menampilkan_form_email_manual(): void
    {
        $this->buatMahasiswa();

        $this->withCookie(AkunTerakhir::COOKIE, '613239001')
            ->get('/lupa-kata-sandi?ganti=1')
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('Kirim tautan pemulihan')
            ->assertDontSee('Kirim tautan ke email');
    }

    public function test_akun_terakhir_yang_tidak_dikenal_kembali_menampilkan_form_email(): void
    {
        $this->withCookie(AkunTerakhir::COOKIE, '999999999')
            ->get('/lupa-kata-sandi')
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('Kirim tautan pemulihan')
            ->assertDontSee('Kirim tautan ke email');
    }

    public function test_npm_pada_tombol_kirim_ke_email_tidak_valid_ditolak(): void
    {
        Notification::fake();

        $this->from('/lupa-kata-sandi')
            ->post('/lupa-kata-sandi', ['npm' => '123'])
            ->assertRedirect('/lupa-kata-sandi')
            ->assertSessionHasErrors('npm');

        Notification::assertNothingSent();
    }

    public function test_email_terdaftar_menerima_notifikasi_reset(): void
    {
        Notification::fake();

        $mahasiswa = $this->buatMahasiswa();

        $this->from('/lupa-kata-sandi')
            ->post('/lupa-kata-sandi', ['email' => ' ALYA@Example.com '])
            ->assertRedirect('/lupa-kata-sandi?ganti=1')
            ->assertSessionHas('reset_terkirim', 'alya@example.com');

        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'alya@example.com']);

        Notification::assertSentTo(
            $mahasiswa,
            ResetMahasiswaPassword::class,
            function (ResetMahasiswaPassword $notification) use ($mahasiswa) {
                $stored = DB::table('password_reset_tokens')->where('email', $mahasiswa->email)->value('token');

                return is_string($stored) && Hash::check($notification->token, $stored);
            },
        );
    }

    public function test_email_tidak_terdaftar_tetap_mendapat_pesan_generik_tanpa_notifikasi(): void
    {
        Notification::fake();

        $this->from('/lupa-kata-sandi')
            ->post('/lupa-kata-sandi', ['email' => 'tidak.terdaftar@example.com'])
            ->assertRedirect('/lupa-kata-sandi?ganti=1')
            ->assertSessionHas('reset_terkirim', 'tidak.terdaftar@example.com');

        $this->get('/lupa-kata-sandi?ganti=1')
            ->assertOk()
            ->assertSee('Periksa email Anda')
            ->assertSee('Jika email tersebut terdaftar, tautan atur ulang kata sandi telah dikirim ke:')
            ->assertSee('tidak.terdaftar@example.com');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_permintaan_tautan_berulang_dibatasi(): void
    {
        Notification::fake();

        $mahasiswa = $this->buatMahasiswa();

        $this->from('/lupa-kata-sandi')
            ->post('/lupa-kata-sandi', ['email' => $mahasiswa->email])
            ->assertSessionHas('reset_terkirim');

        $this->from('/lupa-kata-sandi')
            ->post('/lupa-kata-sandi', ['email' => $mahasiswa->email])
            ->assertRedirect('/lupa-kata-sandi?ganti=1')
            ->assertSessionHas('status', 'Permintaan tautan sebelumnya masih diproses. Tunggu sebentar sebelum mencoba lagi.');

        $this->get('/lupa-kata-sandi?ganti=1')
            ->assertOk()
            ->assertSee('Permintaan tautan sebelumnya masih diproses. Tunggu sebentar sebelum mencoba lagi.')
            ->assertSee('name="email"', false);

        Notification::assertSentTimes(ResetMahasiswaPassword::class, 1);
    }

    public function test_email_lupa_kata_sandi_harus_valid(): void
    {
        Notification::fake();

        $this->from('/lupa-kata-sandi')
            ->post('/lupa-kata-sandi', ['email' => 'bukan-email'])
            ->assertRedirect('/lupa-kata-sandi')
            ->assertSessionHasErrors(['email' => 'Masukkan alamat email yang valid.']);

        Notification::assertNothingSent();
    }

    public function test_halaman_setelah_kirim_menampilkan_konfirmasi_cek_email(): void
    {
        Notification::fake();

        $mahasiswa = $this->buatMahasiswa();

        $this->from('/lupa-kata-sandi?ganti=1')
            ->post('/lupa-kata-sandi', ['email' => $mahasiswa->email])
            ->assertRedirect('/lupa-kata-sandi?ganti=1');

        $this->get('/lupa-kata-sandi?ganti=1')
            ->assertOk()
            ->assertSee('Periksa email Anda')
            ->assertSee('Jika email tersebut terdaftar, tautan atur ulang kata sandi telah dikirim ke:')
            ->assertSee($mahasiswa->email)
            ->assertSee('kirim ulang tautan')
            ->assertDontSee('name="email"', false);
    }

    public function test_kirim_ulang_setelah_konfirmasi_kembali_ke_form_email_manual(): void
    {
        Notification::fake();

        $mahasiswa = $this->buatMahasiswa();

        $this->from('/lupa-kata-sandi?ganti=1')
            ->post('/lupa-kata-sandi', ['email' => $mahasiswa->email]);

        $this->get('/lupa-kata-sandi?ganti=1')
            ->assertOk()
            ->assertSee('href="'.route('password.request', ['ganti' => 1]).'"', false)
            ->assertSee('kirim ulang tautan');
    }

    public function test_kegagalan_layanan_email_menampilkan_pesan_ramah(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $broker = \Mockery::mock(PasswordBroker::class);
        $broker->shouldReceive('sendResetLink')->once()->andThrow(new \RuntimeException('SMTP gagal'));
        Password::shouldReceive('broker')->once()->with('mahasiswa')->andReturn($broker);

        $this->from('/lupa-kata-sandi?ganti=1')
            ->post('/lupa-kata-sandi', ['email' => $mahasiswa->email])
            ->assertRedirect('/lupa-kata-sandi?ganti=1')
            ->assertSessionHas('status', 'Tautan belum bisa dikirim karena layanan email sedang bermasalah. Coba lagi beberapa saat.');

        $this->get('/lupa-kata-sandi?ganti=1')
            ->assertOk()
            ->assertSee('Tautan belum bisa dikirim karena layanan email sedang bermasalah.')
            ->assertSee('name="email"', false);
    }

    public function test_halaman_reset_menampilkan_token_dan_email(): void
    {
        $this->get('/reset-kata-sandi/token-uji?email=alya%40example.com')
            ->assertOk()
            ->assertSee('action="'.route('password.update').'"', false)
            ->assertSee('name="token" value="token-uji"', false)
            ->assertSee('value="alya@example.com"', false);
    }

    public function test_reset_dengan_token_valid_mengganti_kata_sandi(): void
    {
        $mahasiswa = $this->buatMahasiswa(['remember_token' => 'ingat-lama']);
        $token = Password::broker('mahasiswa')->createToken($mahasiswa);
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $mahasiswa->email]);

        $this->from($resetUrl)
            ->post('/reset-kata-sandi', [
                'token' => $token,
                'email' => 'ALYA@Example.com',
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.');

        $this->assertGuest('mahasiswa');

        $fresh = $mahasiswa->fresh();
        $this->assertTrue(Hash::check('baru12345', $fresh->password));
        $this->assertFalse(Hash::check('rahasia123', $fresh->password));
        $this->assertNotSame('ingat-lama', $fresh->remember_token);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $mahasiswa->email]);

        $this->post('/masuk', [
            'npm' => $mahasiswa->npm,
            'password' => 'baru12345',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($fresh, 'mahasiswa');

        $this->post('/keluar')->assertRedirect(route('home'));
        $this->assertGuest('mahasiswa');

        $this->from('/masuk')
            ->post('/masuk', [
                'npm' => $mahasiswa->npm,
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['npm' => 'NPM atau kata sandi tidak sesuai.']);
    }

    public function test_reset_dengan_token_salah_ditolak(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $token = Password::broker('mahasiswa')->createToken($mahasiswa);
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $mahasiswa->email]);

        $this->from($resetUrl)
            ->post('/reset-kata-sandi', [
                'token' => 'token-salah',
                'email' => $mahasiswa->email,
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertRedirect($resetUrl)
            ->assertSessionHasErrors(['token' => 'Tautan atur ulang tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);

        $this->assertGuest('mahasiswa');
        $this->assertTrue(Hash::check('rahasia123', $mahasiswa->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $mahasiswa->email]);
    }

    public function test_reset_dengan_token_kedaluwarsa_ditolak(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $token = Password::broker('mahasiswa')->createToken($mahasiswa);
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $mahasiswa->email]);

        DB::table('password_reset_tokens')
            ->where('email', $mahasiswa->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->from($resetUrl)
            ->post('/reset-kata-sandi', [
                'token' => $token,
                'email' => $mahasiswa->email,
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertRedirect($resetUrl)
            ->assertSessionHasErrors(['token' => 'Tautan atur ulang tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);

        $this->assertGuest('mahasiswa');
        $this->assertTrue(Hash::check('rahasia123', $mahasiswa->fresh()->password));
    }

    public function test_reset_validasi_kata_sandi_baru(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $token = Password::broker('mahasiswa')->createToken($mahasiswa);
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $mahasiswa->email]);

        $this->from($resetUrl)
            ->post('/reset-kata-sandi', [
                'token' => $token,
                'email' => $mahasiswa->email,
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertRedirect($resetUrl)
            ->assertSessionHasErrors(['password' => 'Kata sandi minimal 8 karakter.']);

        $this->assertGuest('mahasiswa');
        $this->assertTrue(Hash::check('rahasia123', $mahasiswa->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $mahasiswa->email]);
    }

    public function test_notifikasi_reset_berbahasa_indonesia_dan_berisi_url_reset(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $notification = new ResetMahasiswaPassword('token-uji');
        $mail = $notification->toMail($mahasiswa);

        $this->assertSame(['mail'], $notification->via($mahasiswa));
        $this->assertSame('Atur Ulang Kata Sandi', $mail->subject);
        $this->assertSame('Halo, Alya Putri!', $mail->greeting);
        $this->assertSame(
            url(route('password.reset', ['token' => 'token-uji', 'email' => 'alya@example.com'])),
            $mail->actionUrl,
        );
        $this->assertContains('Tautan ini berlaku selama 60 menit.', $mail->outroLines);
    }

    public function test_email_reset_dapat_dirender_dan_dikirim_oleh_mailer(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->from('/lupa-kata-sandi')
            ->post('/lupa-kata-sandi', ['email' => $mahasiswa->email])
            ->assertRedirect('/lupa-kata-sandi?ganti=1');

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        $email = $messages->first()->getOriginalMessage();
        $this->assertSame('Atur Ulang Kata Sandi', $email->getSubject());
        $this->assertSame('alya@example.com', $email->getTo()[0]->getAddress());
        $this->assertStringContainsString('Atur Ulang Kata Sandi', $email->getHtmlBody());
        $this->assertStringContainsString('/reset-kata-sandi/', $email->getHtmlBody());
    }

    public function test_mahasiswa_yang_sudah_masuk_diarahkan_dari_halaman_lupa_kata_sandi(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa, 'mahasiswa')
            ->get('/lupa-kata-sandi')
            ->assertRedirect(route('home'));
    }
}
