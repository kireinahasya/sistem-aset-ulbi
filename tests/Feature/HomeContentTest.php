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

    public function test_home_has_search_metadata_open_graph_and_quick_links_for_guests(): void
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
            ->assertSee('class="home-quick"', false)
            ->assertSeeTextInOrder(['Cari waktu & ruang', 'Pilih ruang & sarana', 'Masuk & kirim pengajuan', 'Tunggu persetujuan'])
            ->assertDontSeeText('Pilih tanggal & jam')
            ->assertDontSeeText('Pengajuan terakhir')
            ->assertDontSee('href="'.route('borrowings.index').'"', false);

        $html = $response->getContent();
        $this->assertSame(3, substr_count($html, 'class="feature-card"'));
        $this->assertStringContainsString('href="'.route('rooms.index').'"', $html);
        $this->assertStringContainsString('href="'.route('equipment.index').'"', $html);
        $this->assertStringContainsString('href="'.route('availability').'"', $html);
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
            ->assertSee('class="asset-status status-available"', false);

        $this->assertSame(4, substr_count($response->getContent(), 'class="feature-card"'));
    }

    public function test_logged_in_student_without_requests_does_not_see_latest_request_card(): void
    {
        $this->actingAs($this->student(), 'mahasiswa')->get('/')->assertOk()
            ->assertDontSeeText('Pengajuan terakhir')
            ->assertDontSee('class="latest-request-card"', false)
            ->assertSee('href="'.route('borrowings.index').'"', false);
    }
}
