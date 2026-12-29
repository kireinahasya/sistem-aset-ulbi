<?php

namespace App\Http\Controllers;

use App\Services\DemoRoomSchedule;
use App\Services\RoomCatalog;
use App\Services\RoomTimetable;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class HomeController extends Controller
{
    public function __invoke(Request $request, DemoRoomSchedule $schedule, RoomCatalog $catalog, RoomTimetable $timetable): View
    {
        $useCatalog = $catalog->isInstalled();
        $facilityLabels = $useCatalog ? RoomCatalog::FACILITIES : DemoRoomSchedule::FACILITIES;
        $buildings = $useCatalog ? $catalog->buildings() : [];
        $isSearch = $request->boolean('cari');
        $input = $request->only(['tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta', 'fasilitas', 'gedung']);
        $rules = ['tanggal' => [$isSearch ? 'required' : 'nullable', 'date_format:Y-m-d']];
        $messages = [
            'tanggal.required' => 'Pilih tanggal penggunaan.',
            'tanggal.date_format' => 'Pilih tanggal yang valid.',
        ];

        if ($isSearch) {
            $rules += [
                'jam_mulai' => ['bail', 'required', 'date_format:H:i', 'after_or_equal:'.RoomTimetable::OPENS_AT],
                'jam_selesai' => ['bail', 'required', 'date_format:H:i', 'before_or_equal:'.RoomTimetable::CLOSES_AT],
                'jumlah_peserta' => ['required', 'integer', 'min:1'],
                'gedung' => ['nullable', 'string', Rule::in($buildings)],
                'fasilitas' => ['sometimes', 'array', 'list'],
                'fasilitas.*' => ['string', Rule::in(array_keys($facilityLabels))],
            ];
            $messages += [
                'jam_mulai.required' => 'Isi jam mulai.',
                'jam_mulai.date_format' => 'Masukkan jam mulai yang valid.',
                'jam_mulai.after_or_equal' => 'Jam mulai paling awal 08.00 WIB.',
                'jam_selesai.required' => 'Isi jam selesai.',
                'jam_selesai.date_format' => 'Masukkan jam selesai yang valid.',
                'jam_selesai.before_or_equal' => 'Jam selesai paling akhir 17.00 WIB.',
                'jumlah_peserta.required' => 'Isi jumlah peserta.',
                'jumlah_peserta.integer' => 'Masukkan jumlah peserta dalam bilangan bulat.',
                'jumlah_peserta.min' => 'Jumlah peserta minimal 1 orang.',
                'gedung.*' => 'Pilih gedung dari daftar.',
                'fasilitas.list' => 'Pilih fasilitas dari daftar.',
                'fasilitas.array' => 'Pilih fasilitas dari daftar.',
                'fasilitas.*.string' => 'Pilih fasilitas dari daftar.',
                'fasilitas.*.in' => 'Pilih fasilitas dari daftar.',
            ];
        }

        $now = CarbonImmutable::now('Asia/Jakarta');
        $validator = Validator::make($input, $rules, $messages);

        if ($isSearch) {
            $validator->after(function ($validator) use ($input, $now): void {
                if ($validator->errors()->hasAny(['jam_mulai', 'jam_selesai'])) {
                    return;
                }

                if ($input['jam_selesai'] <= $input['jam_mulai']) {
                    $validator->errors()->add('jam_selesai', 'Jam selesai harus setelah jam mulai.');

                    return;
                }

                if ($validator->errors()->has('tanggal')) {
                    return;
                }

                if ($now->format('Y-m-d H:i') >= $input['tanggal'].' '.$input['jam_mulai']) {
                    if ($input['tanggal'] < $now->toDateString()) {
                        $validator->errors()->add('tanggal', 'Pilih tanggal hari ini atau setelahnya.');
                    } else {
                        $validator->errors()->add('jam_mulai', 'Jam mulai sudah lewat. Pilih waktu setelah '.$now->format('H.i').' WIB.');
                    }
                }
            });
        }

        $errors = $validator->errors();
        $today = $now->startOfDay();
        $firstErrorField = null;
        foreach (['tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta', 'gedung'] as $field) {
            if ($errors->has($field)) {
                $firstErrorField = $field;
                break;
            }
        }
        if ($firstErrorField === null && ($errors->has('fasilitas') || $errors->has('fasilitas.*'))) {
            $firstErrorField = 'fasilitas';
        }
        $selectedDate = isset($input['tanggal']) && ! $errors->has('tanggal')
            ? CarbonImmutable::createFromFormat('!Y-m-d', $input['tanggal'], 'Asia/Jakarta')
            : $today;
        $selectedDate = $selectedDate->locale('id');
        $month = $useCatalog
            ? $timetable->between($selectedDate->startOfMonth()->toDateString(), $selectedDate->endOfMonth()->toDateString())
            : [];
        $rooms = $useCatalog ? ($month[$selectedDate->toDateString()] ?? []) : $schedule->roomsOn($selectedDate);
        $totalRooms = $useCatalog ? $catalog->roomCount() : count($schedule->rooms());
        $form = array_filter($input, 'is_string') + [
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'jumlah_peserta' => '',
        ];
        $facilities = is_array($input['fasilitas'] ?? null) ? array_filter($input['fasilitas'], 'is_string') : [];
        $recommendations = null;
        $recommendationTotal = 0;
        if ($isSearch && $errors->isEmpty()) {
            $participants = (int) $input['jumlah_peserta'];
            if ($useCatalog) {
                $result = $timetable->recommendWithTotal($catalog->choices($participants, $facilities, $input['gedung'] ?? null), $rooms, $input['jam_mulai'], $input['jam_selesai']);
                $recommendations = $result['rooms'];
                $recommendationTotal = $result['total'];
            } else {
                $recommendations = $schedule->recommendations($rooms, $input['jam_mulai'], $input['jam_selesai'], $participants, $facilities);
                $recommendationTotal = count($recommendations);
            }
        }
        $catalogSearchFilters = array_filter([
            'gedung' => $form['gedung'] ?? null,
            'kapasitas' => $form['jumlah_peserta'],
            'fasilitas' => $facilities[0] ?? null,
            'status' => 'boleh',
        ], fn ($value): bool => is_string($value) && $value !== '');
        $latestBorrowing = $request->user('mahasiswa')?->borrowings()
            ->with('room:id,nama_ruangan,kode_ruangan')
            ->latest('id')
            ->first();

        return view('home', [
            'useCatalog' => $useCatalog,
            'calendar' => $this->calendar($selectedDate, $today, $useCatalog ? null : $schedule, $month),
            'scheduledCount' => count($rooms),
            'totalRooms' => $totalRooms,
            'calendarFilters' => $recommendations === null ? [] : ['cari' => 1] + $validator->validated(),
            'buildings' => $buildings,
            'bookingFields' => $recommendations === null ? [] : $validator->safe()->only(['tanggal', 'jam_mulai', 'jam_selesai', 'jumlah_peserta']),
            'selectedDate' => $selectedDate,
            'minimumDate' => $today->toDateString(),
            'firstErrorField' => $firstErrorField,
            'availableRooms' => array_filter($rooms, fn (array $room): bool => $room['slots'] !== []),
            'facilityLabels' => $facilityLabels,
            'form' => $form,
            'selectedFacilities' => $facilities,
            'formErrors' => $errors,
            'recommendations' => $recommendations,
            'recommendationTotal' => $recommendationTotal,
            'catalogSearchFilters' => $catalogSearchFilters,
            'latestBorrowing' => $latestBorrowing,
        ]);
    }

    private function calendar(CarbonImmutable $selectedDate, CarbonImmutable $today, ?DemoRoomSchedule $schedule, array $month): array
    {
        $firstDay = $selectedDate->startOfMonth();
        $days = array_fill(0, $firstDay->dayOfWeekIso - 1, null);

        for ($day = $firstDay; $day->isSameMonth($firstDay); $day = $day->addDay()) {
            $entries = $schedule?->roomsOn($day) ?? $month[$day->toDateString()] ?? [];
            $days[] = [
                'date' => $day->toDateString(),
                'label' => $day->translatedFormat('l, j F Y'),
                'number' => $day->day,
                'roomCount' => $entries === [] ? null : count(array_filter($entries, fn (array $room): bool => $room['slots'] !== [])),
                'scheduledCount' => $entries === [] ? null : count($entries),
                'selected' => $day->isSameDay($selectedDate),
                'today' => $day->isSameDay($today),
            ];
        }

        $days = array_pad($days, (int) ceil(count($days) / 7) * 7, null);

        return [
            'month' => $firstDay->translatedFormat('F Y'),
            'previousMonth' => $firstDay->subMonth()->toDateString(),
            'nextMonth' => $firstDay->addMonth()->toDateString(),
            'weeks' => array_chunk($days, 7),
        ];
    }
}
