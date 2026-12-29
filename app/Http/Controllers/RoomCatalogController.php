<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\DemoRoomSchedule;
use App\Services\RoomCatalog;
use App\Services\RoomTimetable;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

final class RoomCatalogController extends Controller
{
    public function index(Request $request, RoomCatalog $catalog): View
    {
        $parameters = $request->query();
        $filters = [];
        foreach (['q', 'gedung', 'lantai', 'pengelola', 'kapasitas', 'fasilitas', 'status'] as $key) {
            $value = $parameters[$key] ?? '';
            $filters[$key] = is_string($value) ? trim(mb_substr($value, 0, 150)) : '';
        }

        if (! in_array($filters['fasilitas'], array_keys(RoomCatalog::FACILITIES), true)) {
            $filters['fasilitas'] = '';
        }
        if (! in_array($filters['status'], ['boleh', 'tidak'], true)) {
            $filters['status'] = '';
        }
        if (! ctype_digit($filters['kapasitas']) || (int) $filters['kapasitas'] < 1 || (int) $filters['kapasitas'] > 65535) {
            $filters['kapasitas'] = '';
        }

        $query = Room::query();
        $buildings = Room::query()->whereNotNull('gedung')->distinct()->orderBy('gedung')->pluck('gedung');
        $floors = Room::query()->whereNotNull('lantai')->distinct()->orderBy('lantai')->pluck('lantai');
        $managers = Room::query()->whereNotNull('pengelola')->distinct()->orderBy('pengelola')->pluck('pengelola');

        if ($filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->where('nama_ruangan', 'like', $term)
                ->orWhere('kode_ruangan', 'like', $term)
                ->orWhere('gedung', 'like', $term));
        }
        foreach (['gedung', 'lantai', 'pengelola'] as $key) {
            if ($filters[$key] !== '') {
                $query->where($key, $filters[$key]);
            }
        }
        if ($filters['kapasitas'] !== '') {
            $query->where('kapasitas_orang', '>=', (int) $filters['kapasitas']);
        }
        if ($filters['fasilitas'] !== '') {
            $query->whereJsonContains('fasilitas', $filters['fasilitas']);
        }
        if ($filters['status'] === 'boleh') {
            $query->where('status_operasional', 'aktif')->where('status_peminjaman', 'boleh_dipinjam');
        } elseif ($filters['status'] === 'tidak') {
            $query->where(fn ($q) => $q->where('status_operasional', '!=', 'aktif')
                ->orWhere('status_peminjaman', '!=', 'boleh_dipinjam'));
        }

        $rooms = $query->orderBy('gedung')->orderBy('lantai')->orderBy('kode_ruangan')
            ->paginate(12)
            ->appends(array_filter($filters, fn ($value) => $value !== ''))
            ->through(fn (Room $room) => $catalog->describe($room));

        return view('rooms.index', [
            'rooms' => $rooms,
            'filters' => $filters,
            'buildings' => $buildings,
            'floors' => $floors,
            'managers' => $managers,
            'facilityLabels' => RoomCatalog::FACILITIES,
            'hasRooms' => Room::query()->exists(),
        ]);
    }

    public function show(Request $request, DemoRoomSchedule $schedule, RoomCatalog $catalog, RoomTimetable $timetable, string $room): View
    {
        $validator = Validator::make($request->query(), [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['bail', 'required', 'date_format:H:i', 'after_or_equal:'.DemoRoomSchedule::OPENS_AT],
            'jam_selesai' => ['bail', 'required', 'date_format:H:i', 'after:jam_mulai', 'before_or_equal:'.DemoRoomSchedule::CLOSES_AT],
            'jumlah_peserta' => ['required', 'integer', 'min:1'],
        ]);
        $bookingFields = $validator->passes() ? $validator->validated() : [];

        if (Schema::hasTable('rooms')) {
            $detail = Room::where('slug', $room)->first();
            if ($detail !== null) {
                $input = $request->validate(['tanggal' => ['sometimes', 'date_format:Y-m-d']]);
                $date = $input['tanggal'] ?? CarbonImmutable::today('Asia/Jakarta')->toDateString();
                $entry = $timetable->on($date, $detail->id)[$room] ?? null;
                $roomData = $catalog->describe($detail);
                $roomData['scheduleKnown'] = $entry !== null;

                return view('rooms.show', [
                    'room' => $roomData,
                    'date' => $date,
                    'slots' => $entry['slots'] ?? null,
                    'bookingFields' => $bookingFields,
                ]);
            }
        }

        // Keep old bookmarks for rooms outside the imported catalog working.
        $legacy = Arr::first($schedule->rooms(), fn (array $entry): bool => $entry['slug'] === $room);
        abort_if($legacy === null, 404);

        return view('rooms.show', ['room' => $catalog->legacy($legacy), 'bookingFields' => $bookingFields]);
    }
}
