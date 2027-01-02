<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\DemoRoomSchedule;
use App\Services\RoomCatalog;
use App\Services\RoomTimetable;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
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

        $hasRooms = Room::query()->exists();
        $facilityLabels = RoomCatalog::FACILITIES;
        $filterValues = [
            'q' => $filters['q'],
            'gedung' => $filters['gedung'],
            'lantai' => $filters['lantai'] !== '' ? 'Lantai '.$filters['lantai'] : '',
            'pengelola' => $filters['pengelola'],
            'kapasitas' => $filters['kapasitas'] !== '' ? '≥ '.$filters['kapasitas'].' orang' : '',
            'fasilitas' => $facilityLabels[$filters['fasilitas']] ?? '',
            'status' => match ($filters['status']) {
                'boleh' => 'Boleh dipinjam',
                'tidak' => 'Tidak dapat dipinjam',
                default => '',
            },
        ];
        $filterLabels = [
            'q' => 'Kata kunci',
            'gedung' => 'Gedung',
            'lantai' => 'Lantai',
            'pengelola' => 'Pengelola',
            'kapasitas' => 'Kapasitas',
            'fasilitas' => 'Fasilitas',
            'status' => 'Status',
        ];
        $activeFilters = [];
        foreach ($filterLabels as $key => $label) {
            if ($filterValues[$key] === '') {
                continue;
            }
            $activeFilters[$key] = [
                'key' => $key,
                'label' => $label,
                'value' => $filterValues[$key],
                'removeUrl' => route('rooms.index', array_filter(Arr::except($filters, $key), fn ($value) => $value !== '')),
            ];
        }
        $secondaryFilterCount = count(array_diff(array_keys($activeFilters), ['q', 'gedung']));

        $emptySuggestions = [];
        if ($hasRooms && $rooms->isEmpty()) {
            $suggestions = [
                'kapasitas' => 'Turunkan kapasitas minimal di bawah '.$filters['kapasitas'].' orang',
                'fasilitas' => 'Hapus filter fasilitas '.($facilityLabels[$filters['fasilitas']] ?? $filters['fasilitas']),
                'status' => 'Tampilkan semua status peminjaman',
                'q' => 'Hapus kata kunci “'.$filters['q'].'”',
                'gedung' => 'Tampilkan semua gedung',
                'lantai' => 'Tampilkan semua lantai',
                'pengelola' => 'Tampilkan semua pengelola',
            ];
            foreach ($suggestions as $key => $label) {
                if (! isset($activeFilters[$key])) {
                    continue;
                }
                $emptySuggestions[] = ['label' => $label, 'url' => $activeFilters[$key]['removeUrl']];
                if (count($emptySuggestions) === 4) {
                    break;
                }
            }
        }

        return view('rooms.index', [
            'rooms' => $rooms,
            'filters' => $filters,
            'buildings' => $buildings,
            'floors' => $floors,
            'managers' => $managers,
            'facilityLabels' => $facilityLabels,
            'hasRooms' => $hasRooms,
            'activeFilters' => $activeFilters,
            'secondaryFilterCount' => $secondaryFilterCount,
            'emptySuggestions' => $emptySuggestions,
            'pageItems' => $this->pageItems($rooms),
        ]);
    }

    /**
     * Compact page window: 1 … 4 5 6 … 12.
     *
     * @return list<int|null>
     */
    private function pageItems(LengthAwarePaginator $paginator): array
    {
        $last = $paginator->lastPage();
        if ($last <= 7) {
            return range(1, $last);
        }

        $current = $paginator->currentPage();
        $start = max(2, $current - 1);
        $end = min($last - 1, $current + 1);

        if ($current <= 3) {
            $start = 2;
            $end = 4;
        } elseif ($current >= $last - 2) {
            $start = $last - 3;
            $end = $last - 1;
        }

        $pages = [1, $last];
        for ($page = $start; $page <= $end; $page++) {
            $pages[] = $page;
        }
        $pages = array_values(array_unique($pages));
        sort($pages);

        $items = [];
        $previous = 0;
        foreach ($pages as $page) {
            if ($previous > 0 && $page - $previous > 1) {
                $items[] = null;
            }
            $items[] = $page;
            $previous = $page;
        }

        return $items;
    }

    public function show(Request $request, DemoRoomSchedule $schedule, RoomCatalog $catalog, RoomTimetable $timetable, string $room): View
    {
        $bookingRules = [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['bail', 'required', 'date_format:H:i', 'after_or_equal:'.DemoRoomSchedule::OPENS_AT],
            'jam_selesai' => ['bail', 'required', 'date_format:H:i', 'after_or_equal:'.DemoRoomSchedule::OPENS_AT, 'before_or_equal:'.DemoRoomSchedule::CLOSES_AT],
            'jumlah_peserta' => ['required', 'integer', 'min:1'],
        ];

        $bookingFields = [];
        foreach ($bookingRules as $field => $rules) {
            $fieldValidator = Validator::make($request->only($field), [$field => $rules]);
            if ($fieldValidator->passes()) {
                $bookingFields[$field] = $fieldValidator->validated()[$field];
            }
        }

        if (isset($bookingFields['jam_mulai'], $bookingFields['jam_selesai'])
            && $bookingFields['jam_selesai'] <= $bookingFields['jam_mulai']) {
            unset($bookingFields['jam_selesai']);
        }

        if (Schema::hasTable('rooms')) {
            $detail = Room::where('slug', $room)->first();
            if ($detail !== null) {
                $date = $bookingFields['tanggal'] ?? CarbonImmutable::today('Asia/Jakarta')->toDateString();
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
