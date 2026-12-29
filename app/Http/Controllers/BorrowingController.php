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
use Illuminate\Support\Arr;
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
                'checkUrl' => $useCatalog ? route('borrowings.check') : null,
                'opensAt' => RoomTimetable::OPENS_AT,
                'closesAt' => RoomTimetable::CLOSES_AT,
            ],
        ]);
    }

    public function check(Request $request, DemoRoomSchedule $schedule, RoomTimetable $timetable): JsonResponse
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
            $isLegacyDemoRoom = ! Room::query()->where('slug', $data['ruangan'])->exists()
                && Arr::first($schedule->rooms(), fn (array $entry): bool => $entry['slug'] === $data['ruangan']) !== null;
            $status = $isLegacyDemoRoom ? 'unknown' : 'unavailable';
        } elseif ($room->kapasitas_orang < (int) $data['jumlah_peserta']) {
            $status = 'capacity';
        } else {
            $day = $timetable->on($data['tanggal'], $room->id);
            $status = $timetable->status($day, $room->slug, $data['jam_mulai'], $data['jam_selesai']);
        }

        return response()->json(['status' => $status])->header('Cache-Control', 'no-store');
    }
}
