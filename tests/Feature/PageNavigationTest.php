<?php

namespace Tests\Feature;

use App\Services\DatasetImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogs_and_direct_borrowing_have_a_visible_home_link(): void
    {
        foreach (['/ruangan', '/sarana', '/peminjaman/baru'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('data-page-back href="'.route('home').'"', false)
                ->assertSee('class="directory-back-icon" aria-hidden="true">&lt;</span>', false)
                ->assertSeeText('Kembali');
        }

        $this->get('/ruangan')->assertSeeText('Kembali ke beranda');
        $this->get('/sarana')->assertSeeText('Kembali ke beranda');
        $this->get('/peminjaman/baru')->assertDontSeeText('Kembali ke beranda');
    }

    public function test_asset_detail_returns_to_filtered_catalog_or_its_default_catalog(): void
    {
        $importer = app(DatasetImporter::class);
        $importer->importRooms(base_path('tests/Fixtures/datasets/ruangan.csv'));
        $importer->importEquipment(base_path('tests/Fixtures/datasets/logistik.csv'));

        $rooms = route('rooms.index', ['gedung' => 'Gedung Uji', 'page' => 2]);
        $this->withHeader('Referer', $rooms)->get('/ruangan/r-test-101')->assertOk()
            ->assertSee('data-page-back href="'.e($rooms).'"', false)
            ->assertSeeText('Kembali')
            ->assertDontSeeText('Kembali ke katalog ruangan');

        $this->withHeader('Referer', 'https://example.org/sarana')->get('/sarana/l-test-001')->assertOk()
            ->assertSee('data-page-back href="'.route('equipment.index').'"', false)
            ->assertSeeText('Kembali ke katalog sarana')
            ->assertDontSee('https://example.org/sarana', false);
    }

    public function test_borrowing_returns_to_best_fit_with_the_search_parameters(): void
    {
        $search = route('home', [
            'cari' => 1, 'tanggal' => '2027-02-09', 'jam_mulai' => '09:00',
            'jam_selesai' => '10:00', 'jumlah_peserta' => 30, 'gedung' => 'Gedung FLTB',
        ]);
        $target = rtrim(route('home'), '/').'/?'.parse_url($search, PHP_URL_QUERY).'#hasil-pencarian';

        $this->withHeader('Referer', $search)->get('/peminjaman/baru')->assertOk()
            ->assertSee('data-page-back href="'.e($target).'"', false)
            ->assertSeeText('Kembali')
            ->assertDontSeeText('Kembali ke hasil pencarian');
    }

    public function test_borrowing_returns_to_the_originating_asset_detail(): void
    {
        $room = route('rooms.show', ['room' => 'r-vok-101', 'tanggal' => '2027-02-09']);

        $this->withHeader('Referer', $room)->get('/peminjaman/baru')->assertOk()
            ->assertSee('data-page-back href="'.e($room).'"', false)
            ->assertSeeText('Kembali')
            ->assertDontSeeText('Kembali ke detail ruangan');

        $equipment = route('equipment.show', 'l-sar-001');

        $this->withHeader('Referer', $equipment)->get('/peminjaman/baru')->assertOk()
            ->assertSee('data-page-back href="'.$equipment.'"', false)
            ->assertSeeText('Kembali')
            ->assertDontSeeText('Kembali ke detail sarana');
    }

    public function test_borrowing_rejects_external_and_unrelated_return_pages(): void
    {
        foreach (['https://example.org/ruangan', route('login'), route('borrowings.create')] as $previous) {
            $this->withHeader('Referer', $previous)->get('/peminjaman/baru')->assertOk()
                ->assertSee('data-page-back href="'.route('home').'"', false);
        }
    }
}
