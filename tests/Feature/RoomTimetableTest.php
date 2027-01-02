<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomSchedule;
use App\Services\DatasetImporter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RoomTimetableTest extends TestCase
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

    private function importRooms(): void
    {
        app(DatasetImporter::class)->importRooms(base_path('tests/Fixtures/datasets/ruangan.csv'));
    }

    private function schedule(string $slug, array $busy, string $date = '2027-02-09'): RoomSchedule
    {
        return RoomSchedule::create([
            'room_id' => Room::where('slug', $slug)->firstOrFail()->id,
            'tanggal' => $date,
            'jam_terpakai' => $busy,
        ]);
    }

    private function searchParameters(array $options = []): array
    {
        return $options + [
            'tanggal' => '2027-02-09',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'jumlah_peserta' => 30,
        ];
    }

    private function check(array $options, string $status): void
    {
        $params = $this->searchParameters($options + ['ruangan' => 'r-test-101']);
        $this->getJson(route('borrowings.check', $params))->assertOk()->assertExactJson(['status' => $status]);
    }

    public function test_calendar_distinguishes_missing_full_and_partially_available_dates(): void
    {
        $this->importRooms();
        $this->schedule('r-test-101', [['13:00', '15:00'], ['09:00', '10:30'], ['10:00', '11:00'], ['11:00', '12:00']]);
        $this->schedule('r-test-102', [['08:00', '17:00']], '2027-02-10');
        $this->schedule('r-test-201', []);
        $this->schedule('r-test-101', [], '2027-03-01');

        $response = $this->get('/?tanggal=2027-02-09')->assertOk()
            ->assertSeeText('08.00–09.00 WIB')
            ->assertSeeText('12.00–13.00 WIB')
            ->assertSeeText('15.00–17.00 WIB')
            ->assertDontSeeText('R-TEST-201')
            ->assertSee(route('rooms.show', ['room' => 'r-test-101', 'tanggal' => '2027-02-09']));
        $days = collect($response->viewData('calendar')['weeks'])->flatten(1)->filter()->keyBy('date');
        $this->assertSame(1, $days['2027-02-09']['roomCount']);
        $this->assertSame(1, $days['2027-02-09']['scheduledCount']);
        $this->assertSame(0, $days['2027-02-10']['roomCount']);
        $this->assertNull($days['2027-02-16']['roomCount']);
        $this->assertNull($days['2027-02-16']['scheduledCount']);
        $this->assertFalse($days->has('2027-03-01'));

        $response->assertSeeText('1 dari 2 ruangan terjadwal')
            ->assertSeeText('1 ruangan belum berjadwal')
            ->assertSeeText('Belum tercatat');
        $this->get('/?tanggal=2027-02-10')->assertSeeText('Semua ruangan dengan jadwal tercatat sudah penuh');
        $this->get('/?tanggal=2027-02-16')
            ->assertSeeText('Jadwal tanggal ini belum tercatat.')
            ->assertSeeText('0 dari 2 ruangan terjadwal')
            ->assertSeeText('2 ruangan belum berjadwal');
        $this->get('/?tanggal=2027-03-01')->assertSeeText('08.00–17.00 WIB');
        $this->get('/jadwal-stok?tanggal=2027-02-09')->assertSeeText('12.00–13.00 WIB');
        $this->get('/ruangan/r-test-101?tanggal=2027-02-09')->assertSeeText('12.00–13.00 WIB')
            ->assertSeeText('Tanggal dipilih: Selasa, 9 Februari 2027')
            ->assertSee(route('borrowings.create', ['ruangan' => 'r-test-101', 'tanggal' => '2027-02-09']));
        $this->get('/ruangan/r-test-102?tanggal=2027-02-10')->assertSeeText('Penuh pada tanggal ini')
            ->assertSeeText('Tanggal dipilih: Rabu, 10 Februari 2027');
        $this->get('/ruangan/r-test-201?tanggal=2027-02-09')->assertSeeText('Ruangan ini tidak dapat dipinjam.')
            ->assertDontSeeText('Cek jadwal')
            ->assertDontSee('name="tanggal"', false)
            ->assertDontSeeText('Tanggal dipilih');
    }

    public function test_best_fit_removes_conflicts_before_limiting_and_prioritizes_confirmed_slots(): void
    {
        $this->importRooms();
        foreach (range(1, 5) as $number) {
            Room::create([
                'kode_ruangan' => 'U-'.$number,
                'slug' => 'uji-'.$number,
                'nama_ruangan' => 'Uji '.$number,
                'kapasitas_orang' => 30,
            ]);
            $this->schedule('uji-'.$number, [['09:30', '12:00']]);
        }
        $this->schedule('r-test-102', []);
        $params = $this->searchParameters(['cari' => 1]);
        $response = $this->get(route('home', $params))->assertOk()
            ->assertSeeText('Tersedia pada jam pilihanmu')
            ->assertSeeText('Jadwal perlu dikonfirmasi ke BAAK');
        $matches = $response->viewData('recommendations');
        $this->assertSame(['r-test-102', 'r-test-101'], array_column($matches, 'slug'));
        $this->assertSame([true, false], array_column($matches, 'scheduleKnown'));

        $this->schedule('r-test-101', [['10:00', '13:00']]);
        $this->get(route('home', $params))->assertViewHas('recommendations', fn ($rooms) => array_column($rooms, 'slug') === ['r-test-101', 'r-test-102']);
        $this->get(route('home', $this->searchParameters(['cari' => 1, 'jam_selesai' => '10:01', 'fasilitas' => ['proyektor']])))
            ->assertViewHas('recommendations', [])
            ->assertSeeText('Tidak ada ruangan yang cocok.');
    }

    public function test_review_rechecks_the_current_schedule_and_allows_touching_endpoints(): void
    {
        $this->importRooms();
        $entry = $this->schedule('r-test-101', [['10:00', '11:00'], ['14:00', '15:00']]);
        $this->check([], 'available');
        $this->check(['jam_mulai' => '11:00', 'jam_selesai' => '14:00'], 'available');
        $this->check(['jam_selesai' => '10:01'], 'conflict');
        $this->check(['jam_mulai' => '10:00', 'jam_selesai' => '11:00'], 'conflict');
        $this->check(['jam_mulai' => '10:20', 'jam_selesai' => '10:40'], 'conflict');
        $this->check(['jam_selesai' => '16:00'], 'conflict');
        $this->check(['tanggal' => '2027-02-16'], 'unknown');
        $this->check(['ruangan' => 'r-test-102'], 'unknown');
        $this->check(['ruangan' => 'r-test-201'], 'unavailable');
        $this->check(['jumlah_peserta' => 31], 'capacity');

        $entry->update(['jam_terpakai' => [['08:00', '17:00']]]);
        $this->check([], 'conflict');
        Room::where('slug', 'r-test-101')->update(['status_operasional' => 'perbaikan']);
        $this->check([], 'unavailable');
        $this->get('/?tanggal=2027-02-09')->assertViewHas('availableRooms', []);
    }

    public function test_imported_schedule_matches_the_campus_catalog_and_is_passed_to_the_form(): void
    {
        app(DatasetImporter::class)->importRooms(database_path('seeders/data/ruangan.csv'));
        $this->assertDatabaseCount('room_schedules', 0);
        $this->artisan('jadwal:impor', ['file' => base_path('tests/Fixtures/jadwal-uji.csv')])->assertSuccessful();

        $params = $this->searchParameters(['cari' => 1, 'fasilitas' => ['ac', 'tv']]);
        $result = $this->get(route('home', $params))->assertOk();
        $this->assertSame('r-fltb-108', $result->viewData('recommendations')[0]['slug']);
        $this->assertCount(4, $result->viewData('availableRooms'));

        $this->get(route('borrowings.create', $this->searchParameters(['ruangan' => 'r-fltb-108'])))
            ->assertViewHas('rooms', fn (array $rooms): bool => collect($rooms)->firstWhere('slug', 'r-fltb-108')['scheduleKnown']);
        $this->check(['ruangan' => 'r-fltb-108'], 'available');
        $this->check(['ruangan' => 'r-fltb-108', 'jam_selesai' => '10:01'], 'conflict');
    }

    public function test_invalid_time_date_and_participant_counts_cannot_return_available(): void
    {
        $params = $this->searchParameters([
            'ruangan' => '',
            'tanggal' => '2027-02-30',
            'jam_mulai' => '07:59',
            'jam_selesai' => '17:01',
            'jumlah_peserta' => 0,
        ]);
        $this->getJson(route('borrowings.check', $params))->assertUnprocessable()
            ->assertJsonValidationErrors(array_keys($params));
        $this->getJson(route('borrowings.check', $this->searchParameters(['ruangan' => 'r-test-101', 'jam_selesai' => '09:00'])))
            ->assertJsonValidationErrors('jam_selesai');
    }
}
