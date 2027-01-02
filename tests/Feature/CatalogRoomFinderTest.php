<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomSchedule;
use App\Services\DatasetImporter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CatalogRoomFinderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2027-02-08 11:30', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function search(array $filters = []): string
    {
        return route('home', $filters + [
            'cari' => 1,
            'tanggal' => '2027-02-09',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'jumlah_peserta' => 30,
        ]);
    }

    private function importRooms(): void
    {
        app(DatasetImporter::class)->importRooms(base_path('tests/Fixtures/datasets/ruangan.csv'));
    }

    public function test_catalog_ranks_by_spare_seats_and_distinguishes_rooms_with_the_same_name(): void
    {
        $this->importRooms();
        Room::where('slug', 'r-test-102')->update(['kapasitas_orang' => 31]);
        Room::where('slug', 'r-test-201')->update(['kapasitas_orang' => 30]);

        $this->get($this->search())->assertOk()
            ->assertViewHas('recommendations', fn (array $rooms): bool => array_column($rooms, 'slug') === ['r-test-101', 'r-test-102']
                && array_column($rooms, 'spareSeats') === [0, 1])
            ->assertSeeTextInOrder(['Gedung Uji', 'R-TEST-101', 'Gedung Lain', 'R-TEST-102'])
            ->assertDontSeeText('R-TEST-201')
            ->assertSeeText('Jadwal perlu dikonfirmasi')
            ->assertSeeText('Pengelola BAAK')
            ->assertDontSeeText('Jam kosong')
            ->assertDontSeeText('Tidak bentrok')
            ->assertDontSeeText('slot kosong')
            ->assertDontSeeText('Ruang A');
    }

    public function test_confirmed_matches_show_free_slots_and_catalog_link_with_filters(): void
    {
        $this->importRooms();
        RoomSchedule::create([
            'room_id' => Room::where('slug', 'r-test-101')->firstOrFail()->id,
            'tanggal' => '2027-02-09',
            'jam_terpakai' => [],
        ]);

        $this->get($this->search(['gedung' => 'Gedung Uji', 'fasilitas' => ['ac', 'proyektor']]))->assertOk()
            ->assertSeeText('Menampilkan 1 dari 1 ruangan cocok')
            ->assertSeeText('Pengelola BAAK')
            ->assertSeeText('Jam kosong 9 Februari 2027')
            ->assertSeeText('08.00–17.00 WIB')
            ->assertSeeText('Lihat semua di katalog ruangan')
            ->assertSee(route('rooms.index', ['gedung' => 'Gedung Uji', 'kapasitas' => 30, 'fasilitas' => 'ac', 'status' => 'boleh']));
    }

    public function test_five_closest_choices_are_returned_in_a_stable_order_when_capacity_ties(): void
    {
        foreach ([6, 5, 4, 3, 2, 1] as $number) {
            Room::create([
                'nama_ruangan' => 'Ruang '.$number,
                'kode_ruangan' => 'R-'.$number,
                'slug' => 'ruang-'.$number,
                'gedung' => 'Gedung Uji',
                'kapasitas_orang' => $number === 1 ? 35 : 30,
            ]);
        }

        $this->get($this->search())->assertOk()
            ->assertSeeText('Menampilkan 5 dari 6 ruangan cocok')
            ->assertSeeTextInOrder(['R-2', 'R-3', 'R-4', 'R-5', 'R-6'])
            ->assertDontSeeText('R-1')
            ->assertSeeText('Fasilitas belum tercatat');

        $this->get('/peminjaman/baru')->assertOk()
            ->assertViewHas('rooms', fn (array $rooms): bool => count($rooms) === 6);
    }

    public function test_required_facilities_are_combined_and_choice_carries_into_borrowing_form(): void
    {
        $this->importRooms();
        $choice = [
            'ruangan' => 'r-test-102',
            'tanggal' => '2027-02-09',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'jumlah_peserta' => 30,
        ];
        $url = route('borrowings.create', $choice);

        $this->get($this->search(['fasilitas' => ['tv', 'ac']]))->assertOk()
            ->assertSeeText('R-TEST-102')
            ->assertDontSeeText('R-TEST-101')
            ->assertSee(route('rooms.show', 'r-test-102'))
            ->assertSee($url.'#aset-peminjaman');

        $this->get($url)->assertOk()
            ->assertSee('value="r-test-102" selected', false)
            ->assertSee('data-schedule-known="false"', false)
            ->assertSee('value="2027-02-09"', false)
            ->assertSee('value="10:00"', false)
            ->assertSee('value="11:00"', false)
            ->assertSee('value="30"', false)
            ->assertDontSee('value="ruang-a"', false);

        $this->get($this->search(['fasilitas' => ['tv', 'proyektor']]))->assertOk()
            ->assertSeeText('Tidak ada ruangan yang cocok.');
    }

    public function test_explicit_legacy_room_remains_selected_without_listing_other_demo_rooms(): void
    {
        $this->importRooms();
        $check = [
            'tanggal' => '2027-02-09', 'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'jumlah_peserta' => 30,
        ];

        $this->get('/ruangan/ruang-c')->assertOk()
            ->assertSee(route('borrowings.create', ['ruangan' => 'ruang-c']).'#aset-peminjaman');
        $this->getJson(route('borrowings.check', ['ruangan' => 'ruang-c'] + $check))
            ->assertOk()->assertExactJson(['status' => 'unknown']);

        $this->get('/peminjaman/baru?ruangan=ruang-c')->assertOk()
            ->assertViewHas('rooms', fn (array $rooms): bool => collect($rooms)->contains(
                fn (array $room): bool => $room['slug'] === 'ruang-c'
                    && $room['name'] === 'Ruang C (data demo)'
                    && $room['scheduleKnown'] === false
            ) && ! collect($rooms)->contains('slug', 'ruang-a'))
            ->assertSee('value="ruang-c" selected', false)
            ->assertDontSee('value="ruang-a"', false);

        Room::create([
            'kode_ruangan' => 'R-LEGACY-B',
            'slug' => 'ruang-b',
            'nama_ruangan' => 'Ruang B Database',
            'kapasitas_orang' => 20,
            'status_operasional' => 'aktif',
            'status_peminjaman' => 'diblacklist',
        ]);

        $this->get('/peminjaman/baru?ruangan=ruang-b')->assertOk()
            ->assertViewHas('rooms', fn (array $rooms): bool => ! collect($rooms)->contains('slug', 'ruang-b'));
        $this->getJson(route('borrowings.check', ['ruangan' => 'ruang-b'] + $check))
            ->assertOk()->assertExactJson(['status' => 'unavailable']);
    }

    public function test_building_is_applied_before_ranking_and_the_five_room_limit(): void
    {
        $this->importRooms();
        foreach (range(1, 5) as $number) {
            Room::create([
                'nama_ruangan' => 'Ruang '.$number,
                'kode_ruangan' => 'RF-'.$number,
                'slug' => 'rf-'.$number,
                'gedung' => 'Gedung A',
                'kapasitas_orang' => 30,
                'fasilitas' => ['ac', 'tv'],
            ]);
        }

        $this->get($this->search(['gedung' => 'Gedung Lain', 'fasilitas' => ['tv', 'ac']]))->assertOk()
            ->assertViewHas('recommendations', fn (array $rooms): bool => array_column($rooms, 'slug') === ['r-test-102'])
            ->assertSee('class="room-search home-room-search room-search-method has-building-field"', false)
            ->assertSee('value="Gedung Lain" selected', false);

        $this->get($this->search(['gedung' => 'Gedung Uji', 'fasilitas' => ['tv']]))->assertOk()
            ->assertViewHas('recommendations', [])
            ->assertSeeText('Cari di semua gedung');

        $this->get($this->search(['gedung' => 'Gedung yang tidak ada']))->assertOk()
            ->assertSeeText('Pilih gedung dari daftar.')
            ->assertSee('aria-describedby="gedung-error"', false)
            ->assertSee('id="gedung-error" data-error-for="gedung">Pilih gedung dari daftar.</span>', false)
            ->assertSee('autofocus', false)
            ->assertViewHas('recommendations', null);
    }

    public function test_inline_errors_identify_each_invalid_search_field(): void
    {
        $response = $this->get($this->search([
            'tanggal' => '2027-02-07',
            'jam_mulai' => '07:00',
            'jam_selesai' => '18:00',
            'jumlah_peserta' => '0',
            'fasilitas' => ['bukan-fasilitas'],
        ]))->assertOk()
            ->assertSee('id="jam-mulai-error" data-error-for="jam_mulai">Jam mulai paling awal 08.00 WIB.</span>', false)
            ->assertSee('id="jam-selesai-error" data-error-for="jam_selesai">Jam selesai paling akhir 17.00 WIB.</span>', false)
            ->assertSee('id="jumlah-peserta-error" data-error-for="jumlah_peserta">Jumlah peserta minimal 1 orang.</span>', false)
            ->assertSee('id="fasilitas-error" data-error-for="fasilitas">Pilih fasilitas dari daftar.</span>', false)
            ->assertViewHas('recommendations', null);
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<details class="facility-disclosure"\s+open\s*>/', $html);
        $this->assertSame(1, substr_count($html, 'autofocus'));
        $this->assertMatchesRegularExpression('/id="jam-mulai"[^>]*aria-invalid="true"[^>]*autofocus/', $html);
    }

    public function test_calendar_does_not_repeat_search_filters_when_opening_past_dates(): void
    {
        $this->importRooms();
        $filters = [
            'cari' => 1, 'tanggal' => '2027-02-09', 'jam_mulai' => '10:00', 'jam_selesai' => '11:00',
            'jumlah_peserta' => 30, 'gedung' => 'Gedung Uji',
        ];

        $this->get(route('home', $filters))->assertOk()
            ->assertSee(route('home', ['tanggal' => '2027-02-10', 'cari' => 1, 'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'jumlah_peserta' => 30, 'gedung' => 'Gedung Uji']).'#ketersediaan')
            ->assertSee(route('home', ['tanggal' => '2027-02-07']).'#ketersediaan')
            ->assertDontSee(route('home', ['tanggal' => '2027-02-07', 'cari' => 1]).'#ketersediaan');
    }

    public function test_changing_calendar_day_keeps_the_last_valid_search(): void
    {
        $this->importRooms();
        $filters = [
            'cari' => 1, 'jam_mulai' => '10:00', 'jam_selesai' => '11:00',
            'jumlah_peserta' => 30, 'gedung' => 'Gedung Uji', 'fasilitas' => ['ac', 'proyektor'],
        ];
        $nextDay = route('home', ['tanggal' => '2027-02-10'] + $filters);

        $this->get($this->search($filters))->assertOk()->assertSee($nextDay.'#ketersediaan');
        $this->get($nextDay)->assertOk()
            ->assertSee('value="2027-02-10"', false)
            ->assertViewHas('recommendations', fn (array $rooms): bool => array_column($rooms, 'slug') === ['r-test-101']);
    }

    public function test_detail_passes_only_valid_booking_fields_from_search(): void
    {
        $this->importRooms();
        $fields = [
            'tanggal' => '2027-02-09', 'jam_mulai' => '10:00', 'jam_selesai' => '11:00', 'jumlah_peserta' => '30',
        ];
        $detail = route('rooms.show', ['room' => 'r-test-101'] + $fields);
        $this->get($this->search())->assertOk()->assertSee($detail);

        $this->get($detail.'&ruangan=r-test-201&email=leak%40example.org')->assertOk()
            ->assertSee(route('borrowings.create', ['ruangan' => 'r-test-101'] + $fields).'#aset-peminjaman')
            ->assertSee('type="hidden" name="jam_mulai" value="10:00"', false)
            ->assertSee('type="hidden" name="jam_selesai" value="11:00"', false)
            ->assertSee('type="hidden" name="jumlah_peserta" value="30"', false)
            ->assertDontSee('leak%40example.org');

        $this->get('/ruangan/r-test-101?tanggal=2027-02-09&jam_mulai=10:00&jam_selesai=09:00&jumlah_peserta=30')
            ->assertOk()
            ->assertSee(route('borrowings.create', [
                'ruangan' => 'r-test-101', 'tanggal' => '2027-02-09', 'jam_mulai' => '10:00', 'jumlah_peserta' => '30',
            ]).'#aset-peminjaman')
            ->assertSee('type="hidden" name="jam_mulai" value="10:00"', false)
            ->assertSee('type="hidden" name="jumlah_peserta" value="30"', false)
            ->assertDontSee('type="hidden" name="jam_selesai"', false);

        $this->get('/ruangan/r-test-101?tanggal=2027-02-09&jam_mulai=07:00&jam_selesai=11:00&jumlah_peserta=0')
            ->assertOk()
            ->assertSee(route('borrowings.create', [
                'ruangan' => 'r-test-101', 'tanggal' => '2027-02-09', 'jam_selesai' => '11:00',
            ]).'#aset-peminjaman')
            ->assertSee('type="hidden" name="jam_selesai" value="11:00"', false)
            ->assertDontSee('type="hidden" name="jam_mulai"', false)
            ->assertDontSee('type="hidden" name="jumlah_peserta"', false);

        $this->get('/ruangan/r-test-101?tanggal=bukan-tanggal&jam_mulai=10:00')
            ->assertOk()
            ->assertDontSee('type="hidden" name="tanggal"', false)
            ->assertSee('type="hidden" name="jam_mulai" value="10:00"', false);
    }

    public function test_unavailable_rooms_and_small_rooms_are_excluded(): void
    {
        $this->importRooms();
        Room::where('slug', 'r-test-102')->update(['status_operasional' => 'perbaikan']);
        Room::where('slug', 'r-test-201')->update(['kapasitas_orang' => 40]);

        $this->get($this->search(['jumlah_peserta' => 31]))->assertOk()
            ->assertViewHas('recommendations', [])
            ->assertSeeText('Tidak ada ruangan yang cocok.');

        $this->get('/peminjaman/baru?ruangan=r-test-102')->assertOk()
            ->assertViewHas('rooms', fn (array $rooms): bool => array_column($rooms, 'slug') === ['r-test-101']);
    }

    public function test_schedule_page_uses_recorded_inventory_without_fictitious_slots_or_requests(): void
    {
        app(DatasetImporter::class)->importEquipment(base_path('tests/Fixtures/datasets/logistik.csv'));

        $this->get('/jadwal-stok')->assertOk()
            ->assertSeeText('Jadwal ruangan belum tercatat.')
            ->assertSeeTextInOrder(['Mikrofon Uji', '6 unit', 'Tiang Uji', '4 set'])
            ->assertSee(route('equipment.show', 'l-test-001'))
            ->assertDontSeeText('Stok tidak cukup')
            ->assertDontSeeText('Ruang A');
    }

    public function test_empty_catalog_never_suggests_fictitious_rooms_and_rejects_unknown_facilities(): void
    {
        $this->get('/jadwal-stok')->assertOk()
            ->assertSeeText('Data stok belum tersedia.');

        $this->get($this->search())->assertOk()
            ->assertViewHas('recommendations', [])
            ->assertDontSee('has-building-field', false)
            ->assertDontSeeText('Ruang A');

        $this->get($this->search(['fasilitas' => ['key' => 'ac']]))->assertOk()
            ->assertSeeText('Pilih fasilitas dari daftar.')
            ->assertViewHas('recommendations', null);

        $this->get($this->search(['fasilitas' => ['bukan-fasilitas']]))->assertOk()
            ->assertSeeText('Pilih fasilitas dari daftar.')
            ->assertViewHas('recommendations', null);
    }
}
