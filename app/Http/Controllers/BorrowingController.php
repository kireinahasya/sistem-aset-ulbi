<?php

namespace App\Http\Controllers;

use App\Services\DemoRoomSchedule;
use App\Services\EquipmentCatalog;
use App\Services\RoomCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class BorrowingController extends Controller
{
    public function create(Request $request, DemoRoomSchedule $schedule, EquipmentCatalog $catalog, RoomCatalog $roomCatalog): View
    {
        $weeklyRooms = [];
        if ($roomCatalog->isInstalled()) {
            $rooms = $roomCatalog->choices();
        } else {
            $rooms = $schedule->rooms();
            $monday = CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta');
            for ($day = 1; $day <= 7; $day++) {
                $weeklyRooms[$day] = $schedule->roomsOn($monday->addDays($day - 1));
            }
        }

        $initial = array_filter($request->only(['ruangan', 'sarana', 'jumlah_sarana', 'tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta']), 'is_string');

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
