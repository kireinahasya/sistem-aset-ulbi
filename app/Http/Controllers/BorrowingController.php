<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\DemoRoomSchedule;
use App\Services\EquipmentCatalog;
use App\Services\RoomCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

final class BorrowingController extends Controller
{
    public function create(Request $request, DemoRoomSchedule $schedule, EquipmentCatalog $catalog, RoomCatalog $roomCatalog): View
    {
        $initial = array_filter($request->only(['ruangan', 'sarana', 'jumlah_sarana', 'tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta']), 'is_string');
        $weeklyRooms = [];
        if ($roomCatalog->isInstalled()) {
            $rooms = $roomCatalog->choices();
            $selected = $initial['ruangan'] ?? null;

            // Tautan lama ke ruang demo tetap membawa pilihan yang diminta secara eksplisit.
            if (is_string($selected)
                && ! in_array($selected, array_column($rooms, 'slug'), true)
                && ! Room::query()->where('slug', $selected)->exists()) {
                $legacy = Arr::first($schedule->rooms(), fn (array $entry): bool => $entry['slug'] === $selected);

                if ($legacy !== null) {
                    $rooms[] = [
                        'slug' => $legacy['slug'],
                        'name' => $legacy['name'].' (data demo)',
                        'capacity' => $legacy['capacity'],
                        'facilities' => $legacy['facilities'],
                        'scheduleKnown' => false,
                    ];
                }
            }
        } else {
            $rooms = $schedule->rooms();
            $monday = CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta');
            for ($day = 1; $day <= 7; $day++) {
                $weeklyRooms[$day] = $schedule->roomsOn($monday->addDays($day - 1));
            }
        }

        return view('borrowings.create', [
            'rooms' => $rooms,
            'equipment' => $catalog->items(),
            'facilityLabels' => DemoRoomSchedule::FACILITIES + RoomCatalog::FACILITIES,
            'initial' => $initial,
            'availability' => [
                'weeklyRooms' => $weeklyRooms,
                'opensAt' => DemoRoomSchedule::OPENS_AT,
                'closesAt' => DemoRoomSchedule::CLOSES_AT,
            ],
        ]);
    }
}
