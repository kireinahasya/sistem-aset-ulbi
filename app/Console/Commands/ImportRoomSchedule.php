<?php

namespace App\Console\Commands;

use App\Models\Room;
use App\Models\RoomSchedule;
use App\Services\RoomTimetable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use SplFileObject;

class ImportRoomSchedule extends Command
{
    protected $signature = 'jadwal:impor
        {file : CSV dengan kolom kode_ruangan, tanggal, jam_terpakai}
        {--ganti : Izinkan penggantian jadwal lengkap untuk ruangan dan tanggal yang sama}';

    protected $description = 'Impor satu baris per ruangan per tanggal (YYYY-MM-DD). Isi jam terpakai lengkap dalam WIB, misalnya 09:00-11:00|13:00-15:00, KOSONG, atau PENUH.';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_file($path) || ! is_readable($path)) {
            $this->error('File CSV tidak ditemukan atau tidak bisa dibaca.');

            return self::FAILURE;
        }

        try {
            $rows = $this->readRows(new SplFileObject($path));
            DB::transaction(function () use ($rows): void {
                foreach ($rows as $row) {
                    $schedule = RoomSchedule::firstOrNew([
                        'room_id' => $row['room_id'],
                        'tanggal' => $row['tanggal'],
                    ]);
                    if ($schedule->exists && $schedule->jam_terpakai !== $row['jam_terpakai'] && ! $this->option('ganti')) {
                        throw new InvalidArgumentException("Baris {$row['line']} berbeda dari jadwal tersimpan. Periksa ulang sebelum memakai --ganti.");
                    }
                    $schedule->jam_terpakai = $row['jam_terpakai'];
                    $schedule->save();
                }
            });
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage().' Tidak ada perubahan yang disimpan.');

            return self::FAILURE;
        }

        $this->info(count($rows).' jadwal berhasil diproses.');

        return self::SUCCESS;
    }

    private function readRows(SplFileObject $file): array
    {
        $header = trim($file->fgets(), "\xEF\xBB\xBF \r\n\t");
        $separator = str_contains($header, ';') ? ';' : ',';
        if (array_map('trim', str_getcsv($header, $separator, '"', '')) !== ['kode_ruangan', 'tanggal', 'jam_terpakai']) {
            throw new InvalidArgumentException('Kolom wajib berurutan kode_ruangan, tanggal, jam_terpakai.');
        }

        $rooms = Room::query()->borrowable()->pluck('id', 'kode_ruangan');
        $rows = [];
        $line = 1;
        while (! $file->eof()) {
            $line++;
            $fields = $file->fgetcsv($separator, '"', '');
            if ($fields === false || $fields === [null]) {
                continue;
            }
            if (count($fields) !== 3) {
                throw new InvalidArgumentException("Baris {$line} harus memiliki tiga kolom.");
            }
            [$code, $date, $hours] = array_map('trim', $fields);
            if (! $rooms->has($code)) {
                throw new InvalidArgumentException("Baris {$line} berisi ruangan yang tidak dikenal atau tidak dapat dipinjam.");
            }
            if (Validator::make(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->fails()) {
                throw new InvalidArgumentException("Tanggal pada baris {$line} harus valid dengan format YYYY-MM-DD.");
            }

            $key = $rooms[$code].'/'.$date;
            if (isset($rows[$key])) {
                throw new InvalidArgumentException("Baris {$line} mengulang ruangan dan tanggal. Gabungkan semua jam terpakai dengan tanda |.");
            }
            $rows[$key] = [
                'line' => $line,
                'room_id' => $rooms[$code],
                'tanggal' => $date,
                'jam_terpakai' => $this->parseHours($hours, $line),
            ];
        }

        if ($rows === []) {
            throw new InvalidArgumentException('File belum memuat jadwal.');
        }

        return $rows;
    }

    private function parseHours(string $hours, int $line): array
    {
        if (strtoupper($hours) === 'KOSONG') {
            return [];
        }
        if (strtoupper($hours) === 'PENUH') {
            return [[RoomTimetable::OPENS_AT, RoomTimetable::CLOSES_AT]];
        }

        $periods = [];
        foreach (explode('|', $hours) as $period) {
            if (! preg_match('/^(\d{2}:[0-5]\d)\s*-\s*(\d{2}:[0-5]\d)$/', trim($period), $match)
                || $match[1] < RoomTimetable::OPENS_AT || $match[2] > RoomTimetable::CLOSES_AT || $match[1] >= $match[2]) {
                throw new InvalidArgumentException("Jam terpakai pada baris {$line} harus berada dalam 08.00–17.00 WIB. Gunakan 09:00-11:00, KOSONG, atau PENUH.");
            }
            $periods[] = [$match[1], $match[2]];
        }

        sort($periods);

        return $periods;
    }
}
