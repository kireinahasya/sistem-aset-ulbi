<?php

namespace Tests\Feature;

use App\Models\Borrowing;
use App\Models\Mahasiswa;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomeContentTest extends TestCase
{
    use RefreshDatabase;

    private function student(): Mahasiswa
    {
        return Mahasiswa::create([
            'npm' => '613239001',
            'nama_mahasiswa' => 'Alya Putri Ramadhani',
            'email' => 'alya.uji@example.invalid',
            'program_studi' => 'D3 Teknik Informatika',
            'password' => 'rahasia123',
        ]);
    }

    private function borrowing(Mahasiswa $student, Room $room, string $event, string $date = '2027-02-09'): Borrowing
    {
        return $student->borrowings()->create([
            'submission_key' => (string) Str::uuid(),
            'room_id' => $room->id,
            'room_manager' => 'BAAK',
            'borrower_name' => $student->nama_mahasiswa,
            'unit' => $student->program_studi,
            'email' => $student->email,
            'phone' => '081234567890',
            'event_name' => $event,
            'purpose' => 'Kegiatan uji',
            'tanggal' => $date,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'jumlah_peserta' => 25,
        ]);
    }

    public function test_home_loads_scroll_restoration_script_and_scroll_targets(): void
    {
        $response = $this->get('/')->assertOk()
            ->assertSee('<script src="'.asset('assets/ulbi/scroll.js').'"></script>', false)
            ->assertSee('id="ketersediaan" tabindex="-1"', false)
            ->assertSee('id="cari-ruangan" tabindex="-1"', false)
            ->assertSee('action="'.route('home').'#hasil-pencarian"', false);

        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'assets/ulbi/theme.css'),
            strpos($html, 'assets/ulbi/scroll.js')
        );
        $this->assertFileExists(public_path('assets/ulbi/scroll.js'));

        $script = file_get_contents(public_path('assets/ulbi/scroll.js'));
        $theme = file_get_contents(public_path('assets/ulbi/theme.css'));
        $this->assertStringContainsString("const fadeClass = 'is-scroll-fade';", $script);
        $this->assertStringContainsString('root.classList.add(visibleClass);', $script);
        $this->assertMatchesRegularExpression('/html\.is-scroll-fade\s*\{\s*scroll-behavior:\s*auto;/', $theme);
        $this->assertStringContainsString('html.is-scroll-fade body > :not(script)', $theme);
        $this->assertStringContainsString('html.is-scroll-fade.is-scroll-visible body > :not(script)', $theme);
    }

    public function test_home_has_search_metadata_and_no_quick_access_cards_for_guests(): void
    {
        $description = 'Cek ketersediaan ruangan dan sarana kampus ULBI, cari ruang sesuai kapasitas dan fasilitas, lalu ajukan peminjaman secara daring.';
        $response = $this->get('/')->assertOk()
            ->assertSee('<meta name="description" content="'.$description.'">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:title" content="Beranda | Sistem Aset ULBI">', false)
            ->assertSee('<meta property="og:description" content="'.$description.'">', false)
            ->assertSee('<meta property="og:url" content="'.route('home').'">', false)
            ->assertSee('<meta property="og:image" content="'.asset('assets/ulbi/gedung-ulbi.webp').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertDontSee('class="home-quick"', false)
            ->assertSee('class="home-decor" aria-hidden="true"', false)
            ->assertDontSeeText('Akses cepat')
            ->assertSeeTextInOrder(['Cari waktu & ruang', 'Pilih ruang & sarana', 'Masuk & kirim pengajuan', 'Tunggu persetujuan'])
            ->assertDontSeeText('Pilih tanggal & jam')
            ->assertDontSeeText('Pengajuan terakhir')
            ->assertDontSee('href="'.route('borrowings.index').'"', false);

        $html = $response->getContent();
        $this->assertStringNotContainsString('feature-card', $html);
        $this->assertSame(6, substr_count($html, 'class="home-decor-item'));
        foreach (['home-decor-ring--mid', 'home-decor-arc--b', 'home-decor-diamond', 'home-decor-blob--orange', 'home-decor-dots--orange', 'home-decor-pill'] as $removed) {
            $this->assertStringNotContainsString($removed, $html);
        }

        $theme = file_get_contents(public_path('assets/ulbi/theme.css'));
        $this->assertStringNotContainsString('.home-quick', $theme);
        $this->assertStringNotContainsString('.feature-card', $theme);
        $this->assertStringNotContainsString('.home-welcome', $theme);
        $this->assertStringContainsString('.home-decor {', $theme);
        foreach (['.home-decor-ring--mid', '.home-decor-arc--b', '.home-decor-diamond', '.home-decor-blob--orange', '.home-decor-dots--orange', '.home-decor-pill', '.home-decor-plus--a', '.home-decor-plus--c', '.home-decor-plus--d'] as $removed) {
            $this->assertStringNotContainsString($removed, $theme);
        }
        $this->assertStringContainsString('.home-below::before {', $theme);
        $this->assertStringNotContainsString('.home-below::after', $theme);
    }

    public function test_home_greets_guest_generically_and_logged_in_student_by_nickname(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('aria-label="Halo! tangan melambai">Halo! 👋</span>', false)
            ->assertDontSee('Selamat datang')
            ->assertDontSee('Halo Alya');

        $this->actingAs($this->student(), 'mahasiswa')->get('/')->assertOk()
            ->assertSee('aria-label="Halo Alya! tangan melambai">Halo Alya! 👋</span>', false)
            ->assertDontSee('Selamat datang')
            ->assertDontSee('Alya Putri Ramadhani');
    }

    public function test_logged_in_navbar_groups_account_actions_in_a_three_bar_dropdown(): void
    {
        $student = $this->student();

        $this->get('/')->assertOk()
            ->assertDontSee('class="nav-account"', false)
            ->assertDontSee('data-account-menu', false)
            ->assertDontSee('nav-mobile-account', false);

        $response = $this->actingAs($student, 'mahasiswa')->get('/')->assertOk()
            ->assertSee('class="nav-account" data-account-menu', false)
            ->assertSee('class="nav-account-toggle" type="button" aria-expanded="false"', false)
            ->assertSee('aria-controls="nav-account-menu" aria-label="Buka menu akun"', false)
            ->assertSee('class="nav-toggle-box" aria-hidden="true"><span></span><span></span><span></span></span>', false)
            ->assertSee('class="nav-account-menu" id="nav-account-menu" hidden', false)
            ->assertSee('href="'.route('profile.show').'"', false)
            ->assertSee('href="'.route('borrowings.index').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSeeText('Profil')
            ->assertSeeText('Pengajuan saya')
            ->assertSeeText('Keluar');

        $html = $response->getContent();
        $profile = strpos($html, 'href="'.route('profile.show').'"');
        $borrowings = strpos($html, 'href="'.route('borrowings.index').'"');
        $divider = strpos($html, 'class="nav-account-divider"');
        $logout = strpos($html, 'action="'.route('logout').'"');

        $this->assertNotFalse($profile);
        $this->assertNotFalse($borrowings);
        $this->assertNotFalse($divider);
        $this->assertNotFalse($logout);
        $this->assertTrue($profile < $borrowings && $borrowings < $divider && $divider < $logout);

        $mobileStart = strpos($html, 'class="nav-mobile-account"');
        $this->assertNotFalse($mobileStart);
        $mobile = substr($html, $mobileStart, $logout + 200 - $mobileStart);
        $mobileBorrowings = strpos($mobile, 'href="'.route('borrowings.index').'"');
        $mobileProfile = strpos($mobile, 'href="'.route('profile.show').'"');
        $mobileLogout = strpos($mobile, 'class="nav-mobile-logout"');
        $this->assertNotFalse($mobileBorrowings);
        $this->assertNotFalse($mobileProfile);
        $this->assertNotFalse($mobileLogout);
        $this->assertTrue($mobileBorrowings < $mobileProfile && $mobileProfile < $mobileLogout);
        $this->assertStringNotContainsString('nav-account-toggle', $mobile);

        $theme = file_get_contents(public_path('assets/ulbi/theme.css'));
        $this->assertStringContainsString('.nav-account-toggle {', $theme);
        $this->assertStringContainsString('.nav-account-menu {', $theme);
        $this->assertStringContainsString('.nav-account-divider {', $theme);
        $this->assertStringContainsString('.nav-mobile-account {', $theme);
        $this->assertStringContainsString('.nav-mobile-logout-button {', $theme);
        $this->assertStringContainsString('.nav-account {'."\n".'        display: none;', $theme);

        $script = file_get_contents(public_path('assets/ulbi/nav.js'));
        $this->assertStringContainsString("querySelector('.nav-account-toggle')", $script);
        $this->assertStringContainsString('accountMenu.hidden', $script);
    }

    public function test_logged_in_student_sees_latest_request_summary_and_my_requests_link(): void
    {
        $student = $this->student();
        $room = Room::create([
            'kode_ruangan' => 'R-UJI-101',
            'slug' => 'ruang-uji-101',
            'nama_ruangan' => 'Ruang Seminar',
            'kapasitas_orang' => 40,
        ]);
        $this->borrowing($student, $room, 'Seminar Lama', '2027-02-08');
        $latest = $this->borrowing($student, $room, 'Seminar Akhir');
        $latest->forceFill(['status' => 'disetujui'])->save();

        $response = $this->actingAs($student, 'mahasiswa')->get('/')->assertOk()
            ->assertSeeText('Pengajuan terakhir')
            ->assertSeeText($latest->number())
            ->assertSeeText('Seminar Akhir')
            ->assertSeeText('9 Februari 2027')
            ->assertSeeText('10:00–12:00 WIB')
            ->assertSeeText('Ruang Seminar')
            ->assertSeeText('Disetujui')
            ->assertDontSeeText('Seminar Lama')
            ->assertSee('href="'.route('borrowings.show', $latest).'"', false)
            ->assertSee('href="'.route('borrowings.index').'"', false)
            ->assertSee('class="asset-status status-available"', false)
            ->assertDontSee('class="feature-card"', false);

        $this->assertStringNotContainsString('feature-card', $response->getContent());
    }

    public function test_logged_in_student_without_requests_does_not_see_latest_request_card(): void
    {
        $this->actingAs($this->student(), 'mahasiswa')->get('/')->assertOk()
            ->assertDontSeeText('Pengajuan terakhir')
            ->assertDontSee('class="latest-request-card"', false)
            ->assertSee('href="'.route('borrowings.index').'"', false);
    }
}
