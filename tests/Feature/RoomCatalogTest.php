<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Services\DatasetImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function importRooms(): void
    {
        app(DatasetImporter::class)->importRooms(base_path('tests/Fixtures/datasets/ruangan.csv'));
    }

    public function test_catalog_reads_imported_rooms_and_links_to_their_unique_codes(): void
    {
        $this->importRooms();

        $catalog = $this->get('/ruangan')->assertOk()
            ->assertSeeText('3 ruangan ditemukan')
            ->assertSeeText('Kapasitas minimal')
            ->assertSeeText('perlu dikonfirmasi kepada pengelola');

        foreach (['r-test-101', 'r-test-102', 'r-test-201'] as $slug) {
            $catalog->assertSee('href="'.route('rooms.show', $slug).'"', false);

            $this->get('/ruangan/'.$slug)->assertOk()
                ->assertViewHas('room', fn (array $room): bool => $room['slug'] === $slug);
        }
    }

    public function test_catalog_cards_use_combined_design_with_compact_facts_and_example_photo(): void
    {
        $this->importRooms();
        Room::where('slug', 'r-test-201')->update(['gedung' => 'Gedung Pendidikan / Vokasi']);

        $this->get('/ruangan')->assertOk()
            ->assertSee('class="container-xl room-directory room-catalog"', false)
            ->assertSee('class="directory-card is-restricted"', false)
            ->assertSee('class="directory-card-photo"', false)
            ->assertSee('assets/ulbi/auditorium-800.webp', false)
            ->assertSee('assets/ulbi/auditorium-1600.webp', false)
            ->assertSee('class="directory-card-link"', false)
            ->assertSee('aria-label="Lihat detail Ruangan Uji 101 R-TEST-101"', false)
            ->assertSee('class="directory-card-facts"', false)
            ->assertSee('class="directory-card-facilities"', false)
            ->assertSee('class="directory-tags list-unstyled"', false)
            ->assertSee('class="directory-card-action"', false)
            ->assertSee('class="directory-card-action-icon"', false)
            ->assertSee('Ruang kuliah · Gedung Uji · Lantai 1')
            ->assertSeeText('Gudang · Gedung Pendidikan / Vokasi · Lantai 2')
            ->assertSee('<li>AC</li>', false)
            ->assertSee('<li>Infocus / proyektor</li>', false)
            ->assertSee('<li>Papan tulis</li>', false)
            ->assertSeeText('Fasilitas belum tercatat')
            ->assertDontSeeText('Kursi kuliah · AC · Papan tulis · Infocus / proyektor')
            ->assertDontSee('class="directory-card has-photo"', false)
            ->assertDontSee('class="directory-photo"', false)
            ->assertDontSeeText('Foto ruangan belum tersedia')
            ->assertDontSeeText('Foto gedung · Foto ruang belum tersedia');

        Storage::fake('public');
        Storage::disk('public')->put('ruangan/foto-katalog.jpg', 'image fixture');
        Room::where('slug', 'r-test-101')->update(['foto_ruangan' => 'ruangan/foto-katalog.jpg']);

        $this->get('/ruangan')->assertOk()
            ->assertSee('class="directory-card has-photo"', false)
            ->assertSee('alt="Foto Ruangan Uji 101"', false)
            ->assertSee('ruangan/foto-katalog.jpg', false)
            ->assertDontSeeText('Foto gedung · Foto ruang belum tersedia');

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('.room-catalog .directory-card {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-card-photo {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-card-link::after {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-card-facts {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-card-meta > div {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-tags li {', $theme);
        $this->assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr));', $theme);
        $this->assertStringContainsString('transform: translateY(-6px) scale(1.02);', $theme);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $theme);
    }

    public function test_catalog_filters_collapse_on_mobile_and_show_active_filter_chips(): void
    {
        $this->importRooms();

        $default = $this->get('/ruangan')->assertOk()
            ->assertSee('data-room-more-filters', false)
            ->assertSee('data-has-active="false"', false)
            ->assertSee('class="directory-more-toggle"', false)
            ->assertSee('class="directory-filter-reset"', false)
            ->assertDontSee('class="directory-active-filters"', false)
            ->assertViewHas('activeFilters', fn (array $filters): bool => $filters === [])
            ->assertViewHas('secondaryFilterCount', 0);

        $this->assertDoesNotMatchRegularExpression(
            '~<details class="directory-more-filters"[^>]*\bopen\b~',
            $default->getContent(),
        );

        $filters = [
            'gedung' => 'Gedung Uji',
            'lantai' => '1',
            'kapasitas' => '20',
            'fasilitas' => 'ac',
            'status' => 'boleh',
        ];
        $active = $this->get('/ruangan?'.http_build_query($filters))->assertOk()
            ->assertSee('data-has-active="true"', false)
            ->assertSee('class="directory-active-filters"', false)
            ->assertSee('class="directory-filter-chip"', false)
            ->assertSee('directory-filter-chip-key">Gedung:</span> Gedung Uji', false)
            ->assertSee('directory-filter-chip-key">Lantai:</span> Lantai 1', false)
            ->assertSee('directory-filter-chip-key">Kapasitas:</span> ≥ 20 orang', false)
            ->assertSee('directory-filter-chip-key">Fasilitas:</span> AC', false)
            ->assertSee('directory-filter-chip-key">Status:</span> Boleh dipinjam', false)
            ->assertSeeText('Hapus semua filter')
            ->assertSeeText('R-TEST-101')
            ->assertDontSeeText('R-TEST-102')
            ->assertViewHas('secondaryFilterCount', 4);

        $this->assertMatchesRegularExpression(
            '~<details class="directory-more-filters"[^>]*\bopen\b~',
            $active->getContent(),
        );

        $active->assertViewHas('activeFilters', function (array $chips): bool {
            if (array_keys($chips) !== ['gedung', 'lantai', 'kapasitas', 'fasilitas', 'status']) {
                return false;
            }

            $removeCapacity = $chips['kapasitas']['removeUrl'];

            return $chips['kapasitas']['value'] === '≥ 20 orang'
                && ! str_contains($removeCapacity, 'kapasitas=')
                && str_contains($removeCapacity, 'gedung=Gedung')
                && str_contains($removeCapacity, 'lantai=1')
                && str_contains($removeCapacity, 'fasilitas=ac')
                && str_contains($removeCapacity, 'status=boleh');
        });

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('.room-catalog .directory-more-filters {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-more-filters:not([open]) .directory-more-fields {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-active-filters {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-filter-chip {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-filter-reset {', $theme);

        $script = file_get_contents(public_path('assets/ulbi/rooms.js'));
        $this->assertStringContainsString("matchMedia('(max-width: 767.98px)')", $script);
        $this->assertStringContainsString('panel.open =', $script);
    }

    public function test_catalog_empty_state_suggests_how_to_relax_active_filters(): void
    {
        $this->importRooms();

        $response = $this->get('/ruangan?'.http_build_query([
            'kapasitas' => '999',
            'fasilitas' => 'tv',
            'status' => 'tidak',
        ]))->assertOk()
            ->assertSeeText('Tidak ada ruangan yang cocok.')
            ->assertSeeText('Coba longgarkan filter berikut:')
            ->assertSeeText('Turunkan kapasitas minimal di bawah 999 orang')
            ->assertSeeText('Hapus filter fasilitas TV')
            ->assertSeeText('Tampilkan semua status peminjaman')
            ->assertSee('class="directory-empty-suggestions list-unstyled"', false)
            ->assertSee('directory-empty-reset', false)
            ->assertSee('class="directory-active-filters"', false)
            ->assertSee('class="directory-filter-chip"', false);

        $response->assertViewHas('emptySuggestions', function (array $suggestions): bool {
            if (count($suggestions) !== 3) {
                return false;
            }

            $relaxCapacity = $suggestions[0]['url'];

            return $suggestions[0]['label'] === 'Turunkan kapasitas minimal di bawah 999 orang'
                && ! str_contains($relaxCapacity, 'kapasitas=')
                && str_contains($relaxCapacity, 'fasilitas=tv')
                && str_contains($relaxCapacity, 'status=tidak');
        });

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('.room-catalog .directory-empty-suggestions {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-empty-reset {', $theme);
    }

    public function test_catalog_filters_location_capacity_facility_and_status(): void
    {
        $this->importRooms();

        $this->get('/ruangan?'.http_build_query([
            'gedung' => 'Gedung Lain',
            'lantai' => '2',
            'pengelola' => 'BAAK',
            'kapasitas' => '35',
            'fasilitas' => 'tv',
            'status' => 'boleh',
        ]))->assertOk()
            ->assertSeeText('R-TEST-102')
            ->assertDontSeeText('R-TEST-101')
            ->assertDontSeeText('R-TEST-201');

        $this->get('/ruangan?status=tidak')->assertOk()
            ->assertSeeText('R-TEST-201')
            ->assertDontSeeText('R-TEST-101');
    }

    public function test_catalog_has_an_empty_state_for_missing_data_and_filters(): void
    {
        $this->get('/ruangan')->assertOk()->assertSeeText('Data ruangan belum tersedia.');

        $this->importRooms();

        $this->get('/ruangan?q=tidak-ada-ruangan')->assertOk()
            ->assertSeeText('Tidak ada ruangan yang cocok.');
    }

    public function test_imported_room_details_show_own_facilities_and_missing_photo(): void
    {
        $this->importRooms();

        $this->get('/ruangan/r-test-101')->assertOk()
            ->assertSeeText('30 orang')
            ->assertSeeText('Gedung Uji')
            ->assertSeeText('Papan tulis')
            ->assertDontSeeText('papan tulis')
            ->assertSeeText('Infocus / proyektor')
            ->assertSeeText('Foto ruangan belum tersedia')
            ->assertSeeText('Jadwal ruangan ini belum tercatat.');

        $this->get('/ruangan/r-test-102')->assertOk()
            ->assertSeeText('1.000 orang')
            ->assertSeeText('TV')
            ->assertDontSeeText('Infocus / proyektor');
    }

    public function test_blacklisted_room_explains_restriction_and_has_no_borrowing_link(): void
    {
        $this->importRooms();

        $this->get('/ruangan/r-test-201')->assertOk()
            ->assertSeeText('Tidak dapat dipinjam')
            ->assertSeeText('CONTOH BLACKLIST: gudang')
            ->assertDontSee('href="'.route('borrowings.create', ['ruangan' => 'r-test-201']).'#aset-peminjaman"', false);
    }

    public function test_photo_path_on_public_disk_is_used_without_claiming_a_building_photo_is_a_room_photo(): void
    {
        $this->importRooms();
        Storage::fake('public');
        Storage::disk('public')->put('ruangan/foto-uji.jpg', 'image fixture');
        Room::where('slug', 'r-test-101')->update(['foto_ruangan' => 'ruangan/foto-uji.jpg']);

        $this->get('/ruangan/r-test-101')->assertOk()
            ->assertViewHas('room', fn (array $room): bool => count($room['photos']) === 1
                && str_ends_with($room['photos'][0], '/ruangan/foto-uji.jpg'))
            ->assertSeeText('Buka foto ukuran penuh')
            ->assertSee('loading="eager"', false);

        Room::where('slug', 'r-test-101')->update(['foto_ruangan' => '../foto-uji.jpg']);

        $this->get('/ruangan/r-test-101')->assertOk()
            ->assertViewHas('room', fn (array $room): bool => $room['photos'] === []);
    }

    public function test_selected_imported_room_is_carried_to_form_without_an_assumed_schedule(): void
    {
        $this->importRooms();

        $this->get('/peminjaman/baru?ruangan=r-test-101')->assertOk()
            ->assertViewHas('rooms', fn (array $rooms): bool => collect($rooms)->contains(
                fn (array $room): bool => $room['slug'] === 'r-test-101' && $room['scheduleKnown'] === false
            ))
            ->assertSee('data-schedule-known="false"', false);

        $this->get('/peminjaman/baru?ruangan=r-test-201')->assertOk()
            ->assertViewHas('rooms', fn (array $rooms): bool => ! in_array('r-test-201', array_column($rooms, 'slug'), true));
    }

    public function test_legacy_room_links_from_calendar_still_work(): void
    {
        $this->get('/ruangan/ruang-c')->assertOk()
            ->assertSeeText('24 orang')
            ->assertSeeText('AC')
            ->assertSeeText('Papan tulis')
            ->assertDontSeeText('Proyektor')
            ->assertDontSeeText('Sound system');
    }

    public function test_database_room_takes_priority_when_its_slug_matches_a_demo_room(): void
    {
        $this->importRooms();

        Room::create([
            'kode_ruangan' => 'R-TEST-LEGACY',
            'slug' => 'ruang-c',
            'nama_ruangan' => 'Ruang C dari Dataset',
            'kapasitas_orang' => 12,
            'status_operasional' => 'aktif',
            'status_peminjaman' => 'boleh_dipinjam',
        ]);

        $this->get('/ruangan/ruang-c')->assertOk()
            ->assertSeeText('Ruang C dari Dataset')
            ->assertSeeText('12 orang')
            ->assertDontSeeText('24 orang');
    }

    public function test_room_detail_marks_room_catalog_navigation_as_current(): void
    {
        $this->importRooms();

        $html = $this->get('/ruangan/r-test-101')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '~<a class="nav-link" href="'.preg_quote(route('rooms.index'), '~').'"\s+aria-current="page"\s*>Katalog ruangan</a>~',
            $html,
        );
    }

    public function test_an_unknown_room_returns_not_found(): void
    {
        $this->get('/ruangan/tidak-ada')->assertNotFound();
    }
}
