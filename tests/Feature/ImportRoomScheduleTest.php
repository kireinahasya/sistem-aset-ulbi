<?php

namespace Tests\Feature;

use App\Models\RoomSchedule;
use App\Services\DatasetImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportRoomScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function file(string $content): string
    {
        $disk = Storage::fake('local');
        $disk->put('jadwal.csv', $content);

        return $disk->path('jadwal.csv');
    }

    public function test_repeated_import_is_safe_and_a_conflicting_day_requires_an_explicit_replacement(): void
    {
        app(DatasetImporter::class)->importRooms(base_path('tests/Fixtures/datasets/ruangan.csv'));
        $file = $this->file("\xEF\xBB\xBFkode_ruangan;tanggal;jam_terpakai\nR-TEST-101;2027-02-01;13:00-15:00|09:00-11:00\nR-TEST-102;2027-02-01;KOSONG\n");
        $this->artisan('jadwal:impor', ['file' => $file])->assertSuccessful();
        $this->artisan('jadwal:impor', ['file' => $file])->assertSuccessful();
        $this->assertDatabaseCount('room_schedules', 2);
        $this->assertSame([['09:00', '11:00'], ['13:00', '15:00']], RoomSchedule::first()->jam_terpakai);
        $this->assertSame([], RoomSchedule::orderByDesc('id')->first()->jam_terpakai);

        $file = $this->file("kode_ruangan,tanggal,jam_terpakai\nR-TEST-101,2027-02-02,KOSONG\nR-TEST-101,2027-02-01,PENUH\n");
        $this->artisan('jadwal:impor', ['file' => $file])->assertFailed();
        $this->assertDatabaseMissing('room_schedules', ['tanggal' => '2027-02-02']);
        $this->artisan('jadwal:impor', ['file' => $file, '--ganti' => true])->assertSuccessful();
        $this->assertDatabaseCount('room_schedules', 3);
        $this->assertSame([['08:00', '17:00']], RoomSchedule::first()->jam_terpakai);
    }

    public function test_invalid_rows_stop_the_entire_import_without_marking_any_room_free(): void
    {
        app(DatasetImporter::class)->importRooms(base_path('tests/Fixtures/datasets/ruangan.csv'));
        $header = "kode_ruangan;tanggal;jam_terpakai\nR-TEST-101;2027-02-01;KOSONG\n";
        foreach ([
            'R-TEST-102;2027-02-01;',
            'R-TEST-102;2027-02-30;PENUH',
            'R-TEST-101;2027-02-01;10:00-11:00',
            'R-TEST-201;2027-02-01;KOSONG',
            'UNKNOWN;2027-02-01;KOSONG',
            'R-TEST-102;2027-02-01;07:00-11:00',
            'R-TEST-102;2027-02-01;11:00-17:01',
            'R-TEST-102;2027-02-01;13:20-12:20',
            'R-TEST-102;2027-02-01;09:15-09:15',
            'R-TEST-102;2027-02-01;10:00-11:60',
        ] as $badRow) {
            $this->artisan('jadwal:impor', ['file' => $this->file($header.$badRow)])->assertFailed();
            $this->assertDatabaseCount('room_schedules', 0);
        }
    }
}
