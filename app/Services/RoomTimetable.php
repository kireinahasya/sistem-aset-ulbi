<?php

namespace App\Services;

use App\Models\Borrowing;
use App\Models\RoomSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

final class RoomTimetable
{
    public const OPENS_AT = '08:00';

    public const CLOSES_AT = '17:00';

    /**
     * Load the requested dates together. Do not repeat schedules on the same weekday.
     *
     * @return array<string, array<string, array<string, mixed>>> Date, then room slug.
     */
    public function between(string $from, string $to, ?int $roomId = null): array
    {
        if (! Schema::hasTable('room_schedules')) {
            return [];
        }

        $entries = RoomSchedule::query()
            ->whereBetween('tanggal', [$from, $to])
            ->when($roomId !== null, fn (Builder $query) => $query->where('room_id', $roomId))
            ->whereHas('room', fn (Builder $query) => $query->borrowable())
            ->with('room:id,slug,kode_ruangan,nama_ruangan,gedung,kapasitas_orang')
            ->get();

        $allocated = [];
        if ($entries->isNotEmpty() && Schema::hasTable('borrowings')) {
            $reservations = Borrowing::query()->allocated()
                ->whereIn('room_id', $entries->pluck('room_id')->unique())
                ->whereBetween('tanggal', [$from, $to])
                ->get(['room_id', 'tanggal', 'jam_mulai', 'jam_selesai']);
            foreach ($reservations as $reservation) {
                $allocated[$reservation->tanggal->toDateString()][$reservation->room_id][] = [
                    substr($reservation->jam_mulai, 0, 5), substr($reservation->jam_selesai, 0, 5),
                ];
            }
        }

        $days = [];
        foreach ($entries as $entry) {
            $room = $entry->room;
            if ($room === null) {
                continue;
            }

            $days[$entry->tanggal][$room->slug] = [
                'slug' => $room->slug,
                'name' => $room->nama_ruangan,
                'code' => $room->kode_ruangan,
                'building' => $room->gedung,
                'capacity' => $room->kapasitas_orang,
                'slots' => self::availableSlots(array_merge(
                    $entry->jam_terpakai,
                    $allocated[$entry->tanggal][$entry->room_id] ?? [],
                )),
            ];
        }

        return $days;
    }

    public function on(string $date, ?int $roomId = null): array
    {
        return $this->between($date, $date, $roomId)[$date] ?? [];
    }

    /**
     * A request must fit in a single free interval. Touching boundaries are allowed.
     */
    public function status(array $day, string $slug, string $start, string $end): string
    {
        if (! isset($day[$slug])) {
            return 'unknown';
        }

        foreach ($day[$slug]['slots'] as $slot) {
            if ($start < $end && $start >= $slot['start'] && $end <= $slot['end']) {
                return 'available';
            }
        }

        return 'conflict';
    }

    /**
     * Preserve Best-Fit order within each group. A confirmed slot takes priority
     * over a closer capacity match with an unconfirmed schedule.
     *
     * @return array{rooms: list<array<string, mixed>>, total: int}
     */
    public function recommendWithTotal(array $candidates, array $day, string $start, string $end): array
    {
        $available = [];
        $unconfirmed = [];
        foreach ($candidates as $room) {
            $status = $this->status($day, $room['slug'], $start, $end);
            if ($status === 'available') {
                $room['scheduleKnown'] = true;
                $room['slots'] = $day[$room['slug']]['slots'] ?? [];
                $available[] = $room;
            } elseif ($status === 'unknown') {
                $room['slots'] = null;
                $unconfirmed[] = $room;
            }
        }

        $matches = [...$available, ...$unconfirmed];

        return ['rooms' => array_slice($matches, 0, 5), 'total' => count($matches)];
    }

    public function recommendations(array $candidates, array $day, string $start, string $end): array
    {
        return $this->recommendWithTotal($candidates, $day, $start, $end)['rooms'];
    }

    /**
     * @param  list<array{0:string, 1:string}>  $bookings
     * @return list<array{start:string, end:string}>
     */
    public static function availableSlots(array $bookings): array
    {
        sort($bookings);
        $slots = [];
        $cursor = self::OPENS_AT;

        foreach ($bookings as [$start, $end]) {
            if ($cursor < $start) {
                $slots[] = ['start' => $cursor, 'end' => $start];
            }

            $cursor = max($cursor, $end);
        }

        if ($cursor < self::CLOSES_AT) {
            $slots[] = ['start' => $cursor, 'end' => self::CLOSES_AT];
        }

        return $slots;
    }
}
