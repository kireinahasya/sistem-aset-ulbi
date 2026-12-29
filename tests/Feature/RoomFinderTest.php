<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RoomFinderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-16 08:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_calendar_changes_the_available_rooms_and_form_date(): void
    {
        $tuesday = $this->get('/?tanggal=2026-11-17')->assertOk();
        $tuesday->assertViewHas('availableRooms', fn (array $rooms): bool => array_column($rooms, 'name') === ['Ruang A', 'Ruang B', 'Ruang D', 'Ruang E']);
        $tuesday->assertSee('value="2026-11-17"', false)->assertSee('min="2026-11-16"', false);

        $this->get('/?tanggal=2026-11-18')->assertOk()
            ->assertViewHas('availableRooms', fn (array $rooms): bool => array_column($rooms, 'name') === ['Ruang A', 'Ruang B', 'Ruang C', 'Ruang D']);
    }

    public function test_calendar_shows_schedule_coverage_legend_and_today_shortcut(): void
    {
        $response = $this->get('/')->assertOk()
            ->assertSeeText('5 dari 5 ruangan terjadwal')
            ->assertSeeText('Hari ini')
            ->assertSeeText('Ada jam kosong')
            ->assertDontSeeText('Belum tercatat')
            ->assertSeeText('Penuh')
            ->assertSee('class="calendar-legend"', false)
            ->assertSee('href="'.route('home', ['tanggal' => '2026-11-16']).'#ketersediaan"', false);

        $response->assertSee('class="calendar-today is-current"', false)
            ->assertSee('aria-current="date" >Hari ini', false);

        $days = collect($response->viewData('calendar')['weeks'])->flatten(1)->filter()->keyBy('date');
        $this->assertSame(5, $days['2026-11-17']['scheduledCount']);
        $this->assertSame(4, $days['2026-11-17']['roomCount']);
    }

    public function test_recommendations_show_result_count_free_slots_and_catalog_link(): void
    {
        $query = [
            'cari' => 1,
            'tanggal' => '2026-11-17',
            'jam_mulai' => '11:00',
            'jam_selesai' => '12:00',
            'jumlah_peserta' => 35,
            'fasilitas' => ['ac', 'proyektor'],
        ];

        $response = $this->get('/?'.http_build_query($query))->assertOk()
            ->assertSeeText('Menampilkan 2 dari 2 ruangan cocok')
            ->assertSeeText('Jam kosong 17 November 2026')
            ->assertSeeText('11.00–17.00 WIB')
            ->assertSeeText('Lihat semua di katalog ruangan')
            ->assertSee(route('rooms.index', ['kapasitas' => 35, 'fasilitas' => 'ac', 'status' => 'boleh']));

        $response->assertSee('class="recommendation-card is-best-fit"', false)
            ->assertSee('class="recommendation-card"', false)
            ->assertSee('class="recommendation-facts"', false)
            ->assertSee('class="recommendation-card-action"', false)
            ->assertSee('class="recommendation-card-action-icon"', false)
            ->assertSee('aria-label="Pilih ruangan dan sarana Ruang A"', false)
            ->assertSee('aria-label="Pilih ruangan dan sarana Ruang D"', false)
            ->assertSee('href="'.e(route('rooms.show', ['room' => 'ruang-a', 'tanggal' => '2026-11-17', 'jam_mulai' => '11:00', 'jam_selesai' => '12:00', 'jumlah_peserta' => 35])).'"', false)
            ->assertSee(route('borrowings.create', ['ruangan' => 'ruang-a', 'tanggal' => '2026-11-17', 'jam_mulai' => '11:00', 'jam_selesai' => '12:00', 'jumlah_peserta' => 35]).'#aset-peminjaman');

        $theme = file_get_contents(public_path('assets/ulbi/theme.css'));
        $this->assertStringContainsString('.recommendation-card-action::after {', $theme);
        $this->assertStringContainsString('.room-recommendations .recommendation-card:hover {', $theme);
        $this->assertStringContainsString('transform: translateY(-6px) scale(1.02);', $theme);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $theme);
    }

    public function test_recommendations_respect_time_facilities_and_capacity_and_rank_by_spare_seats(): void
    {
        $query = [
            'cari' => 1,
            'tanggal' => '2026-11-17',
            'jam_mulai' => '11:00',
            'jam_selesai' => '12:00',
            'jumlah_peserta' => 35,
            'fasilitas' => ['ac', 'proyektor'],
        ];

        $this->get('/?'.http_build_query($query))->assertOk()
            ->assertViewHas('recommendations', fn (array $rooms): bool => array_column($rooms, 'name') === ['Ruang A', 'Ruang D']
                && array_column($rooms, 'spareSeats') === [5, 45]);

        $query['jam_mulai'] = '10:00';

        $this->get('/?'.http_build_query($query))->assertOk()
            ->assertViewHas('recommendations', fn (array $rooms): bool => array_column($rooms, 'name') === ['Ruang D']);

        $query['jumlah_peserta'] = 100;

        $this->get('/?'.http_build_query($query))->assertOk()
            ->assertSeeText('Tidak ada ruangan yang cocok.');
    }

    public function test_search_explains_invalid_date_times_and_participant_count(): void
    {
        $response = $this->get('/?cari=1&tanggal=2026-02-30&jam_mulai=10:00&jam_selesai=09:00&jumlah_peserta=0')
            ->assertOk()
            ->assertSeeText('Pilih tanggal yang valid.')
            ->assertSeeText('Jam selesai harus setelah jam mulai.')
            ->assertSeeText('Jumlah peserta minimal 1 orang.')
            ->assertSee('id="tanggal-error" data-error-for="tanggal">Pilih tanggal yang valid.</span>', false)
            ->assertSee('id="jam-selesai-error" data-error-for="jam_selesai">Jam selesai harus setelah jam mulai.</span>', false)
            ->assertSee('id="jumlah-peserta-error" data-error-for="jumlah_peserta">Jumlah peserta minimal 1 orang.</span>', false);

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'autofocus'));
        $this->assertMatchesRegularExpression('/id="tanggal"[^>]*aria-invalid="true"[^>]*autofocus/', $html);
    }

    public function test_search_rejects_past_dates_and_start_times_in_wib(): void
    {
        $query = [
            'cari' => 1,
            'tanggal' => '2026-11-15',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'jumlah_peserta' => 30,
        ];

        $pastDate = $this->get('/?'.http_build_query($query))->assertOk()
            ->assertSeeText('Pilih tanggal hari ini atau setelahnya.')
            ->assertSee('id="tanggal-error" data-error-for="tanggal">Pilih tanggal hari ini atau setelahnya.</span>', false)
            ->assertViewHas('recommendations', null);
        $this->assertMatchesRegularExpression('/id="tanggal"[^>]*aria-invalid="true"[^>]*autofocus/', $pastDate->getContent());

        $pastTime = $this->get('/?'.http_build_query(['tanggal' => '2026-11-16', 'jam_mulai' => '08:00'] + $query))->assertOk()
            ->assertSeeText('Jam mulai sudah lewat. Pilih waktu setelah 08.00 WIB.')
            ->assertSee('id="jam-mulai-error" data-error-for="jam_mulai">Jam mulai sudah lewat. Pilih waktu setelah 08.00 WIB.</span>', false)
            ->assertViewHas('recommendations', null);
        $this->assertMatchesRegularExpression('/id="jam-mulai"[^>]*aria-invalid="true"[^>]*autofocus/', $pastTime->getContent());

        $this->get('/?'.http_build_query(['tanggal' => '2026-11-16', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00'] + $query))
            ->assertOk()
            ->assertViewHas('recommendations', fn ($rooms): bool => is_array($rooms) && $rooms !== []);
    }

    public function test_search_rejects_times_outside_demo_hours_and_unlisted_facilities(): void
    {
        $query = [
            'cari' => 1,
            'tanggal' => '2026-11-17',
            'jam_mulai' => '07:30',
            'jam_selesai' => '17:30',
            'jumlah_peserta' => 30,
            'fasilitas' => ['fasilitas-lain'],
        ];

        $this->get('/?'.http_build_query($query))->assertOk()
            ->assertSeeText('Jam mulai paling awal 08.00 WIB.')
            ->assertSeeText('Jam selesai paling akhir 17.00 WIB.')
            ->assertSeeText('Pilih fasilitas dari daftar.');
    }
}
