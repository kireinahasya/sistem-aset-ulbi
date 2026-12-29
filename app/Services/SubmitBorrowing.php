<?php

namespace App\Services;

use App\Models\Borrowing;
use App\Models\Equipment;
use App\Models\Mahasiswa;
use App\Models\Room;
use App\Models\RoomSchedule;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final class SubmitBorrowing
{
    public function __construct(
        private RoomTimetable $timetable,
        private EquipmentCatalog $catalog,
    ) {}

    public function handle(Mahasiswa $owner, array $data): Borrowing
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($owner, $data, &$stored): Borrowing {
                Mahasiswa::whereKey($owner->id)->lockForUpdate()->firstOrFail();
                $existing = $owner->borrowings()->where('submission_key', $data['submission_key'])->first();
                if ($existing !== null) {
                    return $existing;
                }

                $room = $this->checkRoom($data);
                $items = $this->checkEquipment($data);
                $needsLetter = $room?->pengelola === 'BAAK' && $items !== [];
                if ($needsLetter && empty($data['sarpras_letter'])) {
                    throw ValidationException::withMessages([
                        'sarpras_letter' => 'Lampirkan surat peminjaman sarana untuk Sarpras karena ruangan dikelola BAAK.',
                    ]);
                }

                foreach (['attachment', 'sarpras_letter'] as $field) {
                    if (! isset($data[$field]) || ($field === 'sarpras_letter' && ! $needsLetter)) {
                        continue;
                    }
                    $path = $data[$field]->store('pengajuan', 'local');
                    if ($path === false) {
                        throw ValidationException::withMessages([$field => 'Dokumen belum tersimpan. Coba unggah kembali.']);
                    }
                    $stored[$field.'_path'] = $path;
                }

                $borrowing = $owner->borrowings()->create(Arr::only($data, [
                    'submission_key', 'borrower_name', 'unit', 'email', 'phone', 'event_name',
                    'purpose', 'tanggal', 'jam_mulai', 'jam_selesai', 'notes',
                ]) + [
                    'room_id' => $room?->id,
                    'room_manager' => $room?->pengelola,
                    'jumlah_peserta' => $room ? $data['jumlah_peserta'] : null,
                ] + $stored);
                $borrowing->equipment()->attach($items);

                return $borrowing;
            });
        } catch (Throwable $error) {
            if ($stored !== []) {
                Storage::disk('local')->delete(array_values($stored));
            }

            throw $error;
        }
    }

    private function checkRoom(array $data): ?Room
    {
        if (! isset($data['ruangan'])) {
            return null;
        }

        $room = Room::query()->borrowable()->where('slug', $data['ruangan'])->lockForUpdate()->first();
        if ($room === null) {
            throw ValidationException::withMessages(['ruangan' => 'Ruangan tidak dapat dipinjam. Pilih ruangan lain.']);
        }
        if ($room->kapasitas_orang < $data['jumlah_peserta']) {
            throw ValidationException::withMessages(['jumlah_peserta' => 'Jumlah peserta melebihi kapasitas ruangan.']);
        }

        RoomSchedule::where('room_id', $room->id)->where('tanggal', $data['tanggal'])->lockForUpdate()->first();
        $day = $this->timetable->on($data['tanggal'], $room->id);
        $status = $this->timetable->status($day, $room->slug, $data['jam_mulai'], $data['jam_selesai']);
        if ($status !== 'available') {
            throw ValidationException::withMessages(['ruangan' => $status === 'conflict'
                ? 'Jadwal ruangan bentrok. Pilih waktu atau ruangan lain.'
                : 'Jadwal ruangan belum tercatat. Konfirmasikan kepada pengelola.']);
        }

        return $room;
    }

    /** @return array<int, array{jumlah: int}> */
    private function checkEquipment(array $data): array
    {
        $amounts = array_filter($data['sarana'] ?? [], fn ($amount) => (int) $amount > 0);
        if ($amounts === []) {
            return [];
        }

        $stock = Equipment::whereIn('slug', array_keys($amounts))->orderBy('id')->lockForUpdate()->get()->keyBy('slug');
        $reserved = $this->catalog->reservedDuring($stock->pluck('id')->all(), $data['tanggal'], $data['jam_mulai'], $data['jam_selesai']);
        $items = [];
        foreach ($amounts as $slug => $quantity) {
            $item = $stock->get($slug);
            if ($item === null) {
                throw ValidationException::withMessages(['sarana' => 'Sarana yang dipilih tidak ditemukan. Periksa kembali pilihanmu.']);
            }
            $remaining = max(0, $this->catalog->available($item) - ($reserved[$item->id] ?? 0));
            if ($quantity > $remaining) {
                throw ValidationException::withMessages([
                    'sarana.'.$slug => "Stok {$item->nama_logistik} tidak cukup. Tersedia {$remaining} {$item->satuan} pada jam tersebut.",
                ]);
            }
            $items[$item->id] = ['jumlah' => (int) $quantity];
        }

        return $items;
    }
}
