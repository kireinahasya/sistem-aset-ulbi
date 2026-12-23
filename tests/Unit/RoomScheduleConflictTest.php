<?php

namespace Tests\Unit;

use App\Services\DemoRoomSchedule;
use PHPUnit\Framework\TestCase;

class RoomScheduleConflictTest extends TestCase
{
    public function test_interval_conflict_detection_uses_half_open_intervals(): void
    {
        $schedule = new DemoRoomSchedule;
        $bookings = [['09:00', '11:00'], ['13:00', '14:00']];

        $this->assertTrue($schedule->hasConflict($bookings, '10:00', '12:00'));
        $this->assertTrue($schedule->hasConflict($bookings, '08:00', '09:30'));
        $this->assertTrue($schedule->hasConflict($bookings, '10:30', '10:45'));
        $this->assertTrue($schedule->hasConflict($bookings, '13:30', '14:30'));

        $this->assertFalse($schedule->hasConflict($bookings, '08:00', '09:00'));
        $this->assertFalse($schedule->hasConflict($bookings, '11:00', '13:00'));
        $this->assertFalse($schedule->hasConflict($bookings, '14:00', '15:00'));
        $this->assertFalse($schedule->hasConflict($bookings, '10:00', '10:00'));
    }

    public function test_recommendations_filter_conflicts_then_rank_best_fit(): void
    {
        $schedule = new DemoRoomSchedule;
        $rooms = [
            [
                'slug' => 'ruang-a',
                'name' => 'Ruang A',
                'capacity' => 40,
                'facilities' => ['ac'],
                'slots' => [['start' => '11:00', 'end' => '17:00']],
                'bookings' => [['10:00', '11:00']],
            ],
            [
                'slug' => 'ruang-b',
                'name' => 'Ruang B',
                'capacity' => 50,
                'facilities' => ['ac'],
                'slots' => [['start' => '11:00', 'end' => '17:00']],
                'bookings' => [['09:00', '10:00']],
            ],
            [
                'slug' => 'ruang-c',
                'name' => 'Ruang C',
                'capacity' => 24,
                'facilities' => ['ac'],
                'slots' => [['start' => '08:00', 'end' => '17:00']],
                'bookings' => [],
            ],
        ];

        $matches = $schedule->recommendations($rooms, '11:00', '12:00', 20, ['ac']);

        $this->assertSame(['Ruang C', 'Ruang A', 'Ruang B'], array_column($matches, 'name'));
        $this->assertSame([4, 20, 30], array_column($matches, 'spareSeats'));
        $this->assertSame([], $schedule->recommendations($rooms, '12:00', '11:00', 20, ['ac']));
    }
}
