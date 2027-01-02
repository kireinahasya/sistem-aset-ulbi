<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Services\DatasetImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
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
            ->assertSee('class="container-xl room-directory room-catalog is-room-enter"', false)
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

    public function test_catalog_pagination_is_numbered_and_keeps_active_filters(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Room::create([
                'kode_ruangan' => sprintf('R-PAGE-%02d', $i),
                'slug' => sprintf('r-page-%02d', $i),
                'nama_ruangan' => 'Ruangan Halaman '.$i,
                'pengelola' => 'BAAK',
                'gedung' => 'Gedung Uji',
                'lantai' => '1',
                'jenis_tempat' => 'ruang_kuliah',
                'kapasitas_orang' => 20,
                'status_operasional' => 'aktif',
                'status_peminjaman' => 'boleh_dipinjam',
            ]);
        }

        $page1 = $this->get('/ruangan?gedung=Gedung+Uji')->assertOk()
            ->assertSeeText('25 ruangan ditemukan')
            ->assertSeeText('Menampilkan 1–12 dari 25')
            ->assertSee('class="directory-pagination"', false)
            ->assertSee('class="directory-page-summary">Halaman 1 dari 3</span>', false)
            ->assertSee('class="directory-page-number is-current" aria-current="page">1</span>', false)
            ->assertSee('aria-label="Halaman 2"', false)
            ->assertSee('class="directory-page-nav directory-page-prev directory-page-disabled" aria-disabled="true"', false);

        $paginator = $page1->viewData('rooms');
        $page1->assertSee('href="'.e($paginator->url(2)).'"', false)
            ->assertSee('rel="next"', false);

        $this->get('/ruangan?gedung=Gedung+Uji&page=2')->assertOk()
            ->assertSeeText('Menampilkan 13–24 dari 25')
            ->assertSee('aria-current="page">2</span>', false)
            ->assertSee('rel="prev"', false)
            ->assertSee('rel="next"', false);

        $this->get('/ruangan?gedung=Gedung+Uji&page=3')->assertOk()
            ->assertSeeText('Menampilkan 25–25 dari 25')
            ->assertSee('aria-current="page">3</span>', false)
            ->assertSee('class="directory-page-nav directory-page-next directory-page-disabled" aria-disabled="true"', false);

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('.room-catalog .directory-pagination {', $theme);
        $this->assertStringContainsString('.room-catalog .directory-page-number.is-current {', $theme);
        $this->assertStringContainsString('"prev summary next"', $theme);
        $this->assertStringContainsString('min-height: 44px;', $theme);
    }

    public function test_catalog_pagination_compacts_long_page_lists_with_an_ellipsis(): void
    {
        $now = now();
        $rows = [];
        for ($i = 1; $i <= 85; $i++) {
            $rows[] = [
                'kode_ruangan' => sprintf('R-LONG-%03d', $i),
                'slug' => sprintf('r-long-%03d', $i),
                'nama_ruangan' => 'Ruangan Panjang '.$i,
                'pengelola' => 'BAAK',
                'gedung' => 'Gedung Panjang',
                'lantai' => '1',
                'jenis_tempat' => 'ruang_kuliah',
                'kapasitas_orang' => 20,
                'status_operasional' => 'aktif',
                'status_peminjaman' => 'boleh_dipinjam',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        Room::query()->insert($rows);

        $response = $this->get('/ruangan?page=4')->assertOk()
            ->assertSeeText('Menampilkan 37–48 dari 85')
            ->assertSee('aria-current="page">4</span>', false)
            ->assertSee('aria-label="Halaman 1"', false)
            ->assertSee('aria-label="Halaman 3"', false)
            ->assertSee('aria-label="Halaman 5"', false)
            ->assertSee('aria-label="Halaman 8"', false)
            ->assertSee('class="directory-page-gap"', false);

        $this->assertSame([1, null, 3, 4, 5, null, 8], $response->viewData('pageItems'));
        $this->assertSame(2, substr_count($response->getContent(), 'class="directory-page-gap"'));
    }

    public function test_catalog_and_room_detail_link_to_schedule_and_stock_page(): void
    {
        $this->importRooms();

        $this->get('/ruangan')->assertOk()
            ->assertSee('class="directory-heading-link"', false)
            ->assertSee('href="'.route('availability').'"', false)
            ->assertSeeText('Jadwal & stok');

        $detail = $this->get('/ruangan/r-test-101?tanggal=2026-12-30')->assertOk()
            ->assertSee('class="directory-panel-link"', false)
            ->assertSeeText('Jadwal & stok');

        $detail->assertSee('href="'.e(route('availability', ['tanggal' => '2026-12-30'])).'"', false);
    }

    public function test_room_detail_uses_temporary_auditorium_photo_without_caption_when_room_photo_is_missing(): void
    {
        $this->importRooms();
        Room::where('slug', 'r-test-201')->update(['gedung' => 'Gedung Pendidikan / Vokasi']);

        $education = $this->get('/ruangan/r-test-201')->assertOk()
            ->assertSee('assets/ulbi/auditorium-800.webp', false)
            ->assertSee('assets/ulbi/auditorium-800.webp 800w', false)
            ->assertSee('assets/ulbi/auditorium-1600.webp 1600w', false)
            ->assertSee('sizes="(min-width: 992px) 720px, 100vw"', false)
            ->assertSee('width="800" height="450"', false)
            ->assertSee('class="directory-gallery is-temporary-photo"', false)
            ->assertDontSee('class="directory-photo-caption"', false)
            ->assertDontSeeText('Foto gedung')
            ->assertDontSeeText('Foto ruangan belum tersedia');

        $this->assertStringNotContainsString('gedung-pendidikan-800.webp', $education->getContent());

        Room::where('slug', 'r-test-201')->update(['gedung' => 'Gedung Auditorium']);

        $this->get('/ruangan/r-test-201')->assertOk()
            ->assertSee('assets/ulbi/auditorium-800.webp 800w', false)
            ->assertSee('assets/ulbi/auditorium-1600.webp 1600w', false)
            ->assertDontSee('class="directory-photo-caption"', false);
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

    public function test_imported_room_details_show_own_facilities_and_temporary_photo(): void
    {
        $this->importRooms();

        $this->get('/ruangan/r-test-101')->assertOk()
            ->assertSeeText('30 orang')
            ->assertSeeText('Gedung Uji')
            ->assertSeeText('Papan tulis')
            ->assertDontSeeText('papan tulis')
            ->assertSeeText('Infocus / proyektor')
            ->assertSee('assets/ulbi/auditorium-800.webp', false)
            ->assertDontSeeText('Foto ruangan belum tersedia')
            ->assertSeeText('Belum ada jadwal untuk tanggal ini.');

        $this->get('/ruangan/r-test-102')->assertOk()
            ->assertSeeText('1.000 orang')
            ->assertSeeText('TV')
            ->assertDontSeeText('Infocus / proyektor');
    }

    public function test_room_detail_also_uses_temporary_auditorium_photo_for_buildings_with_building_photos(): void
    {
        $this->importRooms();
        Room::where('slug', 'r-test-101')->update(['gedung' => 'Gedung Pendidikan / Vokasi']);

        $photo = asset('assets/ulbi/auditorium-800.webp');
        $largePhoto = asset('assets/ulbi/auditorium-1600.webp');

        $this->get('/ruangan/r-test-101')->assertOk()
            ->assertViewHas('room', fn (array $room): bool => $room['photos'] === [])
            ->assertSee('src="'.$photo.'"', false)
            ->assertSee('srcset="'.$photo.' 800w, '.$largePhoto.' 1600w"', false)
            ->assertDontSee('gedung-pendidikan-800.webp', false)
            ->assertDontSee('class="directory-photo-caption"', false)
            ->assertDontSeeText('Foto gedung');
    }

    public function test_room_detail_hides_breadcrumb_cleans_repeated_info_and_uses_short_back_label(): void
    {
        $this->importRooms();

        $this->get('/ruangan/r-test-101')->assertOk()
            ->assertDontSee('directory-breadcrumb', false)
            ->assertSee('data-page-back', false)
            ->assertSeeText('Kembali')
            ->assertDontSeeText('Kembali ke katalog ruangan')
            ->assertDontSeeText('Lokasi')
            ->assertDontSeeText('Status operasional');

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertMatchesRegularExpression('/\.room-detail \.directory-back-link\s*[,{]/', $theme);
        $this->assertStringContainsString('.room-detail .directory-gallery.is-temporary-photo .directory-photo {', $theme);
    }

    public function test_blacklisted_room_explains_restriction_and_has_no_borrowing_link(): void
    {
        $this->importRooms();

        $this->get('/ruangan/r-test-201')->assertOk()
            ->assertSeeText('Tidak dapat dipinjam')
            ->assertSeeText('Alasan tidak dapat dipinjam')
            ->assertViewHas('room', fn (array $room): bool => $room['restriction'] === 'Gudang')
            ->assertDontSeeText('CONTOH BLACKLIST')
            ->assertDontSeeText('Cek jadwal')
            ->assertDontSee('name="tanggal"', false)
            ->assertDontSee('href="'.route('borrowings.create', ['ruangan' => 'r-test-201']).'#aset-peminjaman"', false);

        $this->assertDatabaseHas('rooms', [
            'slug' => 'r-test-201',
            'alasan_blacklist' => 'CONTOH BLACKLIST: gudang',
            'status_peminjaman' => 'diblacklist',
        ]);
    }

    public function test_room_restriction_displays_the_reason_without_a_sample_prefix(): void
    {
        app(DatasetImporter::class)->importRooms(database_path('seeders/data/ruangan.csv'));

        $this->get('/ruangan/r-ang-a4')->assertOk()
            ->assertSeeText('Digunakan sebagai ruangan prodi')
            ->assertSeeText('Kapasitas, fasilitas, dan status peminjaman perlu dikonfirmasi')
            ->assertDontSeeText('CONTOH BLACKLIST');
    }

    public function test_room_restriction_preserves_an_admin_reason_without_the_sample_prefix(): void
    {
        $this->importRooms();
        Room::where('slug', 'r-test-201')->update(['alasan_blacklist' => 'Dalam perawatan hingga pemberitahuan lebih lanjut.']);

        $this->get('/ruangan/r-test-201')->assertOk()
            ->assertSeeText('Dalam perawatan hingga pemberitahuan lebih lanjut.');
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
            ->assertSee('loading="eager"', false)
            ->assertSee('data-room-gallery', false)
            ->assertSee('data-room-gallery-main', false)
            ->assertSee('data-room-gallery-main-link', false)
            ->assertSee('aria-label="Buka foto ukuran penuh Ruangan Uji 101 (tab baru)"', false);

        Room::where('slug', 'r-test-101')->update(['foto_ruangan' => '../foto-uji.jpg']);

        $this->get('/ruangan/r-test-101')->assertOk()
            ->assertViewHas('room', fn (array $room): bool => $room['photos'] === []);
    }

    public function test_room_detail_multi_photo_gallery_switches_photos_through_thumbnails(): void
    {
        $this->importRooms();
        $root = public_path('assets/rooms');
        $folder = $root.'/r-test-101';
        $rootExisted = File::isDirectory($root);
        File::ensureDirectoryExists($folder);
        File::put($folder.'/01.jpg', 'image fixture');
        File::put($folder.'/02.jpg', 'image fixture');

        try {
            $response = $this->get('/ruangan/r-test-101')->assertOk()
                ->assertSee('data-room-gallery', false)
                ->assertSee('data-room-gallery-counter', false)
                ->assertSee('1 / 2')
                ->assertSee('class="directory-thumbnail is-active"', false)
                ->assertSee('aria-label="Tampilkan foto 1 dari 2"', false)
                ->assertSee('aria-label="Tampilkan foto 2 dari 2"', false)
                ->assertSee('aria-pressed="true"', false)
                ->assertSee('aria-pressed="false"', false);

            $this->assertSame(2, substr_count($response->getContent(), 'data-room-gallery-thumb'));
        } finally {
            File::deleteDirectory($folder);
            if (! $rootExisted) {
                File::deleteDirectory($root);
            }
        }

        $script = file_get_contents(public_path('assets/ulbi/rooms.js'));
        $this->assertStringContainsString('data-room-gallery-thumb', $script);
        $this->assertStringContainsString('data-room-gallery-main', $script);
        $this->assertStringContainsString('data-room-gallery-counter', $script);

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('.directory-thumbnails .directory-thumbnail.is-active', $theme);
    }

    public function test_room_detail_has_sticky_mobile_cta_and_sticky_info_panel(): void
    {
        $this->importRooms();

        $response = $this->get('/ruangan/r-test-101')->assertOk()
            ->assertSee('class="room-detail-sticky-cta"', false)
            ->assertSeeText('Pinjam ruangan dan sarana');

        $this->assertSame(2, substr_count($response->getContent(), 'Pinjam ruangan dan sarana'));

        $this->get('/ruangan/r-test-201')->assertOk()
            ->assertDontSee('room-detail-sticky-cta', false)
            ->assertDontSeeText('Pinjam ruangan dan sarana');

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('.room-detail-sticky-cta {', $theme);
        $this->assertStringContainsString('position: fixed;', $theme);
        $this->assertStringContainsString('.room-detail .directory-detail-side {', $theme);
        $this->assertStringContainsString('top: 5.25rem;', $theme);
        $this->assertStringContainsString('.room-detail .directory-booking-panel .directory-borrow-btn {', $theme);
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
            ->assertDontSeeText('Sound system')
            ->assertSeeText('Informasi terbatas')
            ->assertSee('class="directory-status is-neutral"', false)
            ->assertDontSeeText('Lihat kalender ketersediaan')
            ->assertSeeText('Jadwal & stok');

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('.directory-status.is-neutral', $theme);
    }

    public function test_room_schedule_heading_can_receive_focus_after_checking_schedule(): void
    {
        $this->importRooms();

        $this->get('/ruangan/r-test-101?tanggal=2027-02-09')->assertOk()
            ->assertSee('id="room-schedule-heading" tabindex="-1"', false)
            ->assertSee('action="'.e(route('rooms.show', 'r-test-101')).'#room-schedule-heading"', false)
            ->assertSeeText('Tanggal dipilih: Selasa, 9 Februari 2027')
            ->assertSeeText('Belum ada jadwal untuk tanggal ini.');

        $script = file_get_contents(public_path('assets/ulbi/scroll.js'));
        $this->assertStringContainsString('focus({ preventScroll: true })', $script);
        $this->assertStringContainsString('focusTarget(target)', $script);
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

    public function test_catalogs_and_room_detail_share_soft_background(): void
    {
        $this->importRooms();

        foreach (['/ruangan', '/ruangan/r-test-101'] as $path) {
            $response = $this->get($path)->assertOk()
                ->assertSee('class="room-bg-decor" aria-hidden="true"', false)
                ->assertSee('class="room-bg-item room-bg-ring room-bg-ring--top"', false)
                ->assertSee('class="room-bg-item room-bg-plus room-bg-plus--b"', false);

            $this->assertSame(1, substr_count($response->getContent(), 'class="room-bg-decor"'));
        }

        $this->get('/sarana')->assertOk()
            ->assertSee('class="room-bg-decor"', false);

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('html:has(.room-catalog),', $theme);
        $this->assertStringContainsString('.room-catalog .room-bg-decor,', $theme);
        $this->assertStringContainsString('.room-detail-page .room-bg-decor {', $theme);
        $this->assertStringContainsString('.room-bg-decor .room-bg-paths {', $theme);
        $this->assertStringNotContainsString('home-decor', $theme);
        $this->assertStringNotContainsString('room-bg-drift', $theme);
    }

    public function test_catalog_and_detail_have_load_animation_hooks_and_search_loading_state(): void
    {
        $this->importRooms();

        $catalog = $this->get('/ruangan')->assertOk()
            ->assertSee('class="container-xl room-directory room-catalog is-room-enter"', false)
            ->assertSee('assets/ulbi/rooms.js', false)
            ->assertSee('class="btn btn-primary directory-filter-submit"', false);

        $this->get('/ruangan/r-test-101')->assertOk()
            ->assertSee('class="container-xl room-directory room-detail-page room-detail is-room-enter"', false)
            ->assertSee('assets/ulbi/rooms.js', false);

        $this->get('/sarana')->assertOk()
            ->assertSee('is-room-enter', false)
            ->assertSee('assets/ulbi/rooms.js', false);

        $script = file_get_contents(public_path('assets/ulbi/rooms.js'));
        $this->assertStringContainsString("'is-room-loading'", $script);
        $this->assertStringContainsString("'is-room-enter'", $script);
        $this->assertStringContainsString("addEventListener('submit'", $script);
        $this->assertStringContainsString("addEventListener('pageshow'", $script);
        $this->assertStringContainsString('.directory-filter-submit', $script);

        $theme = file_get_contents(public_path('assets/ulbi/rooms.css'));
        $this->assertStringContainsString('@keyframes room-enter', $theme);
        $this->assertStringContainsString('@keyframes room-load-slide', $theme);
        $this->assertStringContainsString('@keyframes room-spin', $theme);
        $this->assertStringContainsString('.room-catalog.is-room-enter > :not(.room-bg-decor):not(script),', $theme);
        $this->assertStringContainsString('.room-catalog.is-room-loading .directory-filters::after', $theme);
        $this->assertStringContainsString('.room-catalog.is-room-loading .directory-grid,', $theme);
        $this->assertStringContainsString('animation: room-enter .42s cubic-bezier(.22, 1, .36, 1) backwards;', $theme);
    }

    public function test_an_unknown_room_returns_not_found(): void
    {
        $this->get('/ruangan/tidak-ada')->assertNotFound();
    }
}
