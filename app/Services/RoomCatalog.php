<?php

namespace App\Services;

use App\Models\Room;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class RoomCatalog
{
    public const FACILITIES = [
        'ac' => 'AC',
        'proyektor' => 'Infocus / proyektor',
        'tv' => 'TV',
        'papan-tulis' => 'Papan tulis',
    ];

    public function isInstalled(): bool
    {
        return Schema::hasTable('rooms');
    }

    /** @return list<string> */
    public function buildings(): array
    {
        return Room::query()->whereNotNull('gedung')->where('gedung', '<>', '')
            ->distinct()->orderBy('gedung')->pluck('gedung')->all();
    }

    public function roomCount(): int
    {
        return Room::query()->borrowable()->count();
    }

    /**
     * Keep all candidates until the timetable has excluded conflicting rooms.
     *
     * @param  list<string>  $facilities
     * @return list<array<string, mixed>>
     */
    public function choices(?int $participants = null, array $facilities = [], ?string $building = null): array
    {
        $query = Room::query()->borrowable();

        if ($building !== null) {
            $query->where('gedung', $building);
        }

        foreach (array_unique($facilities) as $facility) {
            $query->whereJsonContains('fasilitas', $facility);
        }

        if ($participants !== null) {
            $query->where('kapasitas_orang', '>=', $participants)->orderBy('kapasitas_orang');
        }

        return $query->orderBy('gedung')->orderBy('kode_ruangan')
            ->get(['slug', 'kode_ruangan', 'nama_ruangan', 'gedung', 'pengelola', 'kapasitas_orang', 'fasilitas'])
            ->map(fn (Room $room): array => [
                'slug' => $room->slug,
                'name' => $room->nama_ruangan,
                'code' => $room->kode_ruangan,
                'building' => $room->gedung,
                'manager' => $room->pengelola,
                'capacity' => $room->kapasitas_orang,
                'spareSeats' => $participants === null ? null : $room->kapasitas_orang - $participants,
                'facilities' => array_values(array_intersect($room->fasilitas ?? [], array_keys(self::FACILITIES))),
                'scheduleKnown' => false,
            ])->all();
    }

    public function canRequest(Room $room): bool
    {
        return $room->status_operasional === 'aktif' && $room->status_peminjaman === 'boleh_dipinjam';
    }

    public function describe(Room $room): array
    {
        $facilities = array_values(array_filter(array_map(
            fn (string $facility): string => ucfirst(trim($facility)),
            explode(';', $room->fasilitas_bawaan ?? ''),
        )));
        $highlights = array_values(array_intersect_key(self::FACILITIES, array_flip($room->fasilitas ?? [])));
        $photos = $this->photos($room);

        return [
            'slug' => $room->slug,
            'name' => $room->nama_ruangan,
            'code' => $room->kode_ruangan,
            'building' => $room->gedung,
            'floor' => $room->lantai,
            'location' => $room->lokasi,
            'manager' => $room->pengelola,
            'capacity' => $room->kapasitas_orang,
            'type' => match ($room->jenis_tempat) {
                'ruang_kuliah' => 'Ruang kuliah',
                'lab_komputer' => 'Laboratorium komputer',
                'lab_bahasa' => 'Laboratorium bahasa',
                'ruang_prodi' => 'Ruang program studi',
                'gudang' => 'Gudang',
                'main_hall' => 'Main hall',
                'ruang_pameran' => 'Ruang pameran',
                'ruang_acara' => 'Ruang kegiatan',
                'teater' => 'Teater',
                default => $room->jenis_tempat ? ucfirst(str_replace('_', ' ', $room->jenis_tempat)) : 'Ruangan',
            },
            'facilityCodes' => $room->fasilitas ?? [],
            'facilities' => $facilities !== [] ? $facilities : $highlights,
            'highlights' => $highlights !== [] ? $highlights : array_slice($facilities, 0, 3),
            'status' => $this->canRequest($room) ? 'Boleh dipinjam' : 'Tidak dapat dipinjam',
            'canRequest' => $this->canRequest($room),
            'operational' => $room->status_operasional === 'aktif' ? 'Aktif' : ucfirst(str_replace('_', ' ', $room->status_operasional)),
            'restriction' => $this->restrictionReason($room->alasan_blacklist),
            'unverified' => $room->status_data_fasilitas === 'CONTOH_BELUM_DIVERIFIKASI',
            'photos' => $photos,
            'buildingPhoto' => $this->buildingPhoto($room->gedung),
            'scheduleKnown' => false,
        ];
    }

    private function restrictionReason(?string $reason): ?string
    {
        $reason = trim(preg_replace('/^\s*CONTOH BLACKLIST\s*:\s*/i', '', $reason ?? ''));

        return $reason === '' ? null : Str::ucfirst($reason);
    }

    public function legacy(array $room): array
    {
        $labels = array_map(fn (string $code): string => DemoRoomSchedule::FACILITIES[$code], $room['facilities']);

        return [
            'slug' => $room['slug'],
            'name' => $room['name'],
            'capacity' => $room['capacity'],
            'code' => null,
            'building' => null,
            'floor' => null,
            'location' => null,
            'manager' => null,
            'type' => 'Ruangan',
            'facilities' => $labels,
            'facilityCodes' => $room['facilities'],
            'highlights' => $labels,
            'status' => 'Informasi terbatas',
            'canRequest' => true,
            'operational' => null,
            'restriction' => null,
            'unverified' => true,
            'photos' => [],
            'buildingPhoto' => null,
            'scheduleKnown' => true,
        ];
    }

    /**
     * Building photos use 800w/1600w WebP variants instead of the multi-megabyte PNG originals.
     *
     * @return array{src: string, srcset: string, width: int, height: int}|null
     */
    private function buildingPhoto(?string $building): ?array
    {
        $files = match ($building) {
            'Gedung Pendidikan / Vokasi' => ['gedung-pendidikan-800.webp', 'gedung-pendidikan-1600.webp'],
            'Gedung Auditorium' => ['auditorium-800.webp', 'auditorium-1600.webp'],
            default => null,
        };

        if ($files === null) {
            return null;
        }

        return [
            'src' => asset('assets/ulbi/'.$files[0]),
            'srcset' => asset('assets/ulbi/'.$files[0]).' 800w, '.asset('assets/ulbi/'.$files[1]).' 1600w',
            'width' => 800,
            'height' => 450,
        ];
    }

    private function photos(Room $room): array
    {
        $photos = [];
        $path = $room->foto_ruangan;

        // Only allow relative image paths on the public disk, never remote URLs or traversal.
        if (is_string($path)
            && preg_match('~^(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+\.(?:jpe?g|png|webp)$~i', $path)
            && Storage::disk('public')->exists($path)) {
            $photos[] = Storage::disk('public')->url($path);
        }

        // Extra photos can be placed in a per-room folder, sorted by filename.
        if (preg_match('/^[a-z0-9-]+$/', $room->slug)) {
            $folder = 'assets/rooms/'.$room->slug;
            if (File::isDirectory(public_path($folder))) {
                $files = File::files(public_path($folder));
                usort($files, fn ($a, $b): int => strnatcasecmp($a->getFilename(), $b->getFilename()));

                foreach ($files as $file) {
                    if (! $file->isFile() || $file->isLink() || ! preg_match('/^[a-zA-Z0-9_.-]+\.(?:jpe?g|png|webp)$/i', $file->getFilename())) {
                        continue;
                    }

                    $photos[] = asset($folder.'/'.$file->getFilename());
                }
            }
        }

        return array_values(array_unique($photos));
    }
}
