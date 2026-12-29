<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBorrowingRequest;
use App\Models\Borrowing;
use App\Models\Room;
use App\Services\DemoRoomSchedule;
use App\Services\EquipmentCatalog;
use App\Services\RoomCatalog;
use App\Services\RoomTimetable;
use App\Services\SubmitBorrowing;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BorrowingController extends Controller
{
    public function create(Request $request, DemoRoomSchedule $schedule, EquipmentCatalog $catalog, RoomCatalog $roomCatalog, RoomTimetable $timetable): View
    {
        $student = $request->user('mahasiswa');
        $draft = $student && $request->boolean('lanjut') ? $request->session()->pull('borrowing_draft', []) : [];
        $old = $request->session()->getOldInput();
        $submitted = $old ?: $draft;
        $initial = array_filter($submitted, 'is_string') + array_filter($request->only(['ruangan', 'sarana', 'jumlah_sarana', 'tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta']), 'is_string');
        if ($student !== null && $submitted === []) {
            $initial['borrower_name'] = $student->nama_mahasiswa;
            $initial['email'] = $student->email;
            $initial['unit'] = $student->program_studi;
        }

        $quantities = is_array($submitted['sarana'] ?? null)
            ? array_filter($submitted['sarana'], 'is_scalar') : [];
        $submissionKey = Str::isUuid($submitted['submission_key'] ?? null)
            ? $submitted['submission_key'] : (string) Str::uuid();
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
            'quantities' => $quantities,
            'submissionKey' => $submissionKey,
            'resumed' => $draft !== [],
            'pdfLimit' => min(5 * 1024 * 1024, UploadedFile::getMaxFilesize()),
            'availability' => [
                'weeklyRooms' => $weeklyRooms,
                'checkUrl' => $useCatalog ? route('borrowings.check') : null,
                'opensAt' => RoomTimetable::OPENS_AT,
                'closesAt' => RoomTimetable::CLOSES_AT,
            ],
        ]);
    }

    public function resume(StoreBorrowingRequest $request): RedirectResponse
    {
        $request->session()->put('borrowing_draft', $request->validated());
        redirect()->setIntendedUrl(route('borrowings.create', ['lanjut' => 1]));

        return redirect()->route('login')->with('status', 'Masuk untuk melanjutkan. Isian pengajuan akan ditampilkan kembali.');
    }

    public function store(StoreBorrowingRequest $request, SubmitBorrowing $submit): RedirectResponse
    {
        $borrowing = $submit->handle($request->user('mahasiswa'), $request->validated());

        return redirect()->route('borrowings.show', $borrowing)->with('submitted', true);
    }

    public function index(Request $request): View
    {
        return view('borrowings.index', [
            'borrowings' => $request->user('mahasiswa')->borrowings()
                ->with(['room', 'equipment'])->latest('id')->paginate(10),
        ]);
    }

    public function show(Request $request, int $borrowing): View
    {
        $entry = $this->ownedByStudent($request, $borrowing);

        return view('borrowings.show', ['borrowing' => $entry->load('room', 'equipment')]);
    }

    public function download(Request $request, int $borrowing, string $document): StreamedResponse
    {
        $entry = $this->ownedByStudent($request, $borrowing);
        $path = match ($document) {
            'permohonan' => $entry->attachment_path,
            'sarpras' => $entry->sarpras_letter_path,
            default => null,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $entry->number().'-'.$document.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ownedByStudent(Request $request, int $id): Borrowing
    {
        return $request->user('mahasiswa')->borrowings()->findOrFail($id);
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
