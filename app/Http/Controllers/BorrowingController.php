<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\DemoRoomSchedule;
use App\Services\EquipmentCatalog;
use App\Services\RoomCatalog;
use App\Services\RoomTimetable;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class BorrowingController extends Controller
{
    public function create(Request $request, DemoRoomSchedule $schedule, EquipmentCatalog $catalog, RoomCatalog $roomCatalog, RoomTimetable $timetable): View
    {
        $initial = array_filter($request->only(['ruangan', 'sarana', 'jumlah_sarana', 'tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta']), 'is_string');
        $weeklyRooms = [];
        $useCatalog = $roomCatalog->isInstalled();
        if ($useCatalog) {
            $rooms = $roomCatalog->choices();
            if (isset($initial['tanggal']) && Validator::make($initial, ['tanggal' => 'required|date_format:Y-m-d'])->passes()) {
                $day = $timetable->on($initial['tanggal']);
                foreach ($rooms as $index => $room) {
                    $rooms[$index]['scheduleKnown'] = isset($day[$room['slug']]);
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
                'checkUrl' => $useCatalog ? route('borrowings.check') : null,
                'opensAt' => RoomTimetable::OPENS_AT,
                'closesAt' => RoomTimetable::CLOSES_AT,
            ],
        ]);
    }

    public function check(Request $request, RoomTimetable $timetable): JsonResponse
    {
        $data = $request->validate([
            'ruangan' => ['required', 'string', 'max:80'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['bail', 'required', 'date_format:H:i', 'after_or_equal:'.RoomTimetable::OPENS_AT],
            'jam_selesai' => ['bail', 'required', 'date_format:H:i', 'after:jam_mulai', 'before_or_equal:'.RoomTimetable::CLOSES_AT],
            'jumlah_peserta' => ['required', 'integer', 'min:1'],
        ]);
        $room = Room::query()->borrowable()->where('slug', $data['ruangan'])->first();
        if ($room === null) {
            $status = 'unavailable';
        } elseif ($room->kapasitas_orang < (int) $data['jumlah_peserta']) {
            $status = 'capacity';
        } else {
            $day = $timetable->on($data['tanggal'], $room->id);
            $status = $timetable->status($day, $room->slug, $data['jam_mulai'], $data['jam_selesai']);
        }

        return response()->json(['status' => $status])->header('Cache-Control', 'no-store');
    }
}
