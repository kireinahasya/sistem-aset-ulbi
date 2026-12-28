<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\DemoRoomSchedule;
use App\Services\EquipmentCatalog;
use App\Services\RoomCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

final class BorrowingController extends Controller
{
    public function create(Request $request, DemoRoomSchedule $schedule, EquipmentCatalog $catalog, RoomCatalog $roomCatalog): View
    {
        $weeklyRooms = [];
        $monday = CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta');

        for ($day = 1; $day <= 7; $day++) {
            $weeklyRooms[$day] = $schedule->roomsOn($monday->addDays($day - 1));
        }

        $rooms = $schedule->rooms();
        $initial = array_filter($request->only(['ruangan', 'sarana', 'jumlah_sarana', 'tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta']), 'is_string');
        $selected = $initial['ruangan'] ?? null;

        if ($selected !== null && ! in_array($selected, array_column($rooms, 'slug'), true) && Schema::hasTable('rooms')) {
            $room = Room::where('slug', $selected)->first();
            if ($room !== null && $roomCatalog->canRequest($room)) {
                $detail = $roomCatalog->describe($room);
                $rooms[] = [
                    'slug' => $detail['slug'],
                    'name' => $detail['name'].' — '.$detail['building'].' ('.$detail['code'].')',
                    'capacity' => $detail['capacity'],
                    'facilities' => array_values(array_intersect($detail['facilityCodes'], array_keys(RoomCatalog::FACILITIES))),
                    'scheduleKnown' => false,
                ];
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
