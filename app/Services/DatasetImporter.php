<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\Mahasiswa;
use App\Models\Room;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class DatasetImporter
{
    public const KINDS = ['ruangan', 'logistik', 'mahasiswa'];

    /** Key fasilitas yang dikenali filter pencarian ruangan. */
    public const FACILITY_KEYS = ['ac', 'proyektor', 'papan-tulis', 'tv'];

    private const REQUIRED_HEADERS = [
        'ruangan' => ['kode_ruangan', 'nama_ruangan', 'kapasitas_orang'],
        'logistik' => ['kode_logistik', 'nama_logistik', 'total'],
        'mahasiswa' => ['npm', 'nama_mahasiswa', 'email'],
    ];

    private const DELIMITERS = [';', ',', "\t"];

    /**
     * Impor semua CSV dalam folder. File yang headernya tidak dikenali dikembalikan dengan stats null.
     *
     * @return list<array{kind: string|null, file: string, stats: array<string, mixed>|null}>
     */
    public function importDirectory(string $directory, ?string $only = null): array
    {
        if (! is_dir($directory)) {
            throw new RuntimeException("Folder dataset tidak ditemukan: {$directory}");
        }

        if ($only !== null && ! in_array($only, self::KINDS, true)) {
            throw new InvalidArgumentException("Jenis dataset tidak dikenal: {$only}");
        }

        $files = glob(rtrim($directory, '\\/').DIRECTORY_SEPARATOR.'*.csv') ?: [];
        sort($files);

        $results = [];

        foreach ($files as $file) {
            $kind = $this->detectKind($file);

            if ($kind === null) {
                $results[] = ['kind' => null, 'file' => basename($file), 'stats' => null];

                continue;
            }

            if ($only !== null && $kind !== $only) {
                continue;
            }

            $results[] = [
                'kind' => $kind,
                'file' => basename($file),
                'stats' => $this->importFile($kind, $file),
            ];
        }

        return $results;
    }

    /**
     * @return array{total: int, created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function importFile(string $kind, string $path): array
    {
        return match ($kind) {
            'ruangan' => $this->importRooms($path),
            'logistik' => $this->importEquipment($path),
            'mahasiswa' => $this->importStudents($path),
            default => throw new InvalidArgumentException("Jenis dataset tidak dikenal: {$kind}"),
        };
    }

    /**
     * @return array{total: int, created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function importRooms(string $path): array
    {
        $table = $this->readTable($path, self::REQUIRED_HEADERS['ruangan']);
        $stats = $this->emptyStats();
        $stats['total'] = count($table['rows']);

        foreach ($table['rows'] as $row) {
            $data = $row['data'];
            $line = $row['line'];
            $kode = $this->text($data['kode_ruangan'] ?? '');
            $nama = $this->text($data['nama_ruangan'] ?? '');
            $kapasitas = $this->nonNegativeInt($data['kapasitas_orang'] ?? '');

            if ($kode === '') {
                $this->skip($stats, $line, 'kode_ruangan kosong');

                continue;
            }

            if ($nama === '') {
                $this->skip($stats, $line, "nama_ruangan kosong untuk {$kode}");

                continue;
            }

            if ($kapasitas === null) {
                $this->skip($stats, $line, "kapasitas_orang bukan bilangan bulat untuk {$kode}");

                continue;
            }

            $fasilitasRaw = $this->text($data['fasilitas_bawaan'] ?? '');
            $perangkat = $this->text($data['perangkat_presentasi'] ?? '');

            try {
                $room = Room::updateOrCreate(['kode_ruangan' => $kode], [
                    'slug' => Str::slug($kode),
                    'nama_ruangan' => $nama,
                    'pengelola' => $this->nullable($data['pengelola'] ?? ''),
                    'gedung' => $this->nullable($data['gedung'] ?? ''),
                    'lantai' => $this->nullable($data['lantai'] ?? ''),
                    'jenis_tempat' => $this->nullable($data['jenis_tempat'] ?? ''),
                    'lokasi' => $this->nullable($data['lokasi'] ?? ''),
                    'kapasitas_orang' => $kapasitas,
                    'fasilitas_bawaan' => $fasilitasRaw === '' ? null : $fasilitasRaw,
                    'fasilitas' => $this->mapFacilities($fasilitasRaw, $perangkat),
                    'perangkat_presentasi' => $this->nullable($perangkat),
                    'status_operasional' => $this->text($data['status_operasional'] ?? '') ?: 'aktif',
                    'status_peminjaman' => $this->text($data['status_peminjaman'] ?? '') ?: 'boleh_dipinjam',
                    'alasan_blacklist' => $this->nullable($data['alasan_blacklist'] ?? ''),
                    'status_data' => $this->nullable($data['status_data'] ?? ''),
                    'status_data_fasilitas' => $this->nullable($data['status_data_fasilitas'] ?? ''),
                    'foto_ruangan' => $this->nullable($data['foto_ruangan'] ?? ''),
                ]);
            } catch (Throwable $e) {
                $this->skip($stats, $line, "gagal menyimpan {$kode}: {$e->getMessage()}");

                continue;
            }

            $stats[$room->wasRecentlyCreated ? 'created' : 'updated']++;
        }

        return $stats;
    }

    /**
     * @return array{total: int, created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function importEquipment(string $path): array
    {
        $table = $this->readTable($path, self::REQUIRED_HEADERS['logistik']);
        $stats = $this->emptyStats();
        $stats['total'] = count($table['rows']);

        $numericFields = [
            'total',
            'layak_pakai',
            'rusak',
            'dalam_perbaikan',
            'minimum_contoh',
            'sedang_dipinjam',
            'siap_pinjam',
        ];

        foreach ($table['rows'] as $row) {
            $data = $row['data'];
            $line = $row['line'];
            $kode = $this->text($data['kode_logistik'] ?? '');
            $nama = $this->text($data['nama_logistik'] ?? '');

            if ($kode === '') {
                $this->skip($stats, $line, 'kode_logistik kosong');

                continue;
            }

            if ($nama === '') {
                $this->skip($stats, $line, "nama_logistik kosong untuk {$kode}");

                continue;
            }

            $numbers = [];
            $invalidField = null;

            foreach ($numericFields as $field) {
                if (array_key_exists($field, $data) && $this->text($data[$field]) === '') {
                    $numbers[$field] = 0;

                    continue;
                }

                $number = $this->nonNegativeInt($data[$field] ?? '');

                if ($number === null) {
                    $invalidField = $field;
                    break;
                }

                $numbers[$field] = $number;
            }

            if ($invalidField !== null) {
                $this->skip($stats, $line, "{$invalidField} bukan bilangan bulat untuk {$kode}");

                continue;
            }

            $tanggalRaw = $this->text($data['tanggal_update'] ?? '');
            $tanggal = null;

            if ($tanggalRaw !== '') {
                $tanggal = $this->parseDate($tanggalRaw);

                if ($tanggal === null) {
                    $this->skip($stats, $line, "tanggal_update tidak valid ({$tanggalRaw}) untuk {$kode}");

                    continue;
                }
            }

            try {
                $equipment = Equipment::updateOrCreate(['kode_logistik' => $kode], [
                    'slug' => Str::slug($kode),
                    'nama_logistik' => $nama,
                    'kategori' => $this->nullable($data['kategori'] ?? ''),
                    'satuan' => $this->text($data['satuan'] ?? '') ?: 'unit',
                    'isi_set' => $this->nullable($data['isi_set'] ?? ''),
                    'pengelola' => $this->nullable($data['pengelola'] ?? ''),
                    'lokasi_simpan' => $this->nullable($data['lokasi_simpan'] ?? ''),
                    'tanggal_update' => $tanggal,
                    'status_data' => $this->nullable($data['status_data'] ?? ''),
                ] + $numbers);
            } catch (Throwable $e) {
                $this->skip($stats, $line, "gagal menyimpan {$kode}: {$e->getMessage()}");

                continue;
            }

            $stats[$equipment->wasRecentlyCreated ? 'created' : 'updated']++;
        }

        return $stats;
    }

    /**
     * @return array{total: int, created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function importStudents(string $path): array
    {
        $table = $this->readTable($path, self::REQUIRED_HEADERS['mahasiswa']);
        $stats = $this->emptyStats();
        $stats['total'] = count($table['rows']);

        foreach ($table['rows'] as $row) {
            $data = $row['data'];
            $line = $row['line'];
            $npm = $this->text($data['npm'] ?? '');
            $nama = $this->text($data['nama_mahasiswa'] ?? '');
            $email = mb_strtolower($this->text($data['email'] ?? ''));

            if (! preg_match('/^\d{9}$/', $npm)) {
                $this->skip($stats, $line, 'npm harus 9 digit angka'.($npm !== '' ? " ({$npm})" : ''));

                continue;
            }

            if ($nama === '') {
                $this->skip($stats, $line, "nama_mahasiswa kosong untuk {$npm}");

                continue;
            }

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $this->skip($stats, $line, "email tidak valid untuk {$npm}");

                continue;
            }

            $angkatanRaw = $this->text($data['angkatan'] ?? '');
            $angkatan = $angkatanRaw === '' ? null : $this->nonNegativeInt($angkatanRaw);

            if ($angkatanRaw !== '' && ($angkatan === null || $angkatan < 1900 || $angkatan > 2100)) {
                $this->skip($stats, $line, "angkatan tidak valid ({$angkatanRaw}) untuk {$npm}");

                continue;
            }

            $jumlahRaw = $this->text($data['jumlah_organisasi'] ?? '');
            $jumlahOrganisasi = $jumlahRaw === '' ? 0 : $this->nonNegativeInt($jumlahRaw);

            if ($jumlahOrganisasi === null) {
                $this->skip($stats, $line, "jumlah_organisasi tidak valid untuk {$npm}");

                continue;
            }

            try {
                $existing = Mahasiswa::where('npm', $npm)->first();
                $attributes = [
                    'nama_mahasiswa' => $nama,
                    'email' => $email,
                    'program_studi' => $this->text($data['program_studi'] ?? ''),
                    'kode_prodi' => $this->nullable($data['kode_prodi_npm_contoh'] ?? ''),
                    'angkatan' => $angkatan,
                    'status_mahasiswa' => $this->text($data['status_mahasiswa'] ?? '') ?: 'aktif',
                    'organisasi' => $this->nullable($data['organisasi'] ?? ''),
                    'jumlah_organisasi' => $jumlahOrganisasi,
                    'kategori_keikutsertaan' => $this->nullable($data['kategori_keikutsertaan'] ?? ''),
                    'school' => $this->nullable($data['school'] ?? ''),
                    'status_data' => $this->nullable($data['status_data'] ?? ''),
                ];

                // Email akun yang sudah diaktifkan diisi oleh mahasiswa sendiri,
                // jadi jangan ditimpa ulang dengan email dummy dari dataset.
                if ($existing !== null && $existing->password !== null) {
                    unset($attributes['email']);
                }

                $student = Mahasiswa::updateOrCreate(['npm' => $npm], $attributes);
            } catch (Throwable $e) {
                $this->skip($stats, $line, "gagal menyimpan {$npm}: {$e->getMessage()}");

                continue;
            }

            $stats[$student->wasRecentlyCreated ? 'created' : 'updated']++;
        }

        return $stats;
    }

    /**
     * Deteksi jenis dataset dari nama header (tidak bergantung nama file atau posisi baris).
     */
    public function detectKind(string $path): ?string
    {
        $content = $this->readContent($path);

        foreach (self::REQUIRED_HEADERS as $kind => $requiredHeaders) {
            foreach (self::DELIMITERS as $delimiter) {
                if ($this->parseContent($content, $delimiter, $requiredHeaders) !== null) {
                    return $kind;
                }
            }
        }

        return null;
    }

    /**
     * Petakan fasilitas teks bebas ke key filter yang dipakai form pencarian.
     *
     * @return list<string>
     */
    public function mapFacilities(string $raw, string $perangkatPresentasi = ''): array
    {
        $tokens = array_filter(
            array_map(fn (string $token): string => mb_strtolower(trim($token)), explode(';', $raw)),
            fn (string $token): bool => $token !== '',
        );
        $device = mb_strtolower(trim($perangkatPresentasi));
        $has = fn (string $token): bool => in_array($token, $tokens, true);

        $mapped = [];

        if ($has('ac')) {
            $mapped[] = 'ac';
        }

        if ($has('infocus / proyektor') || $has('infocus/proyektor') || $device === 'infocus') {
            $mapped[] = 'proyektor';
        }

        if ($has('papan tulis')) {
            $mapped[] = 'papan-tulis';
        }

        if ($has('tv') || $device === 'tv') {
            $mapped[] = 'tv';
        }

        return $mapped;
    }

    /**
     * @param  list<string>  $requiredHeaders
     * @return array{headers: array<int, string>, rows: list<array{line: int, data: array<string, string>}>}
     */
    private function readTable(string $path, array $requiredHeaders): array
    {
        $content = $this->readContent($path);

        foreach (self::DELIMITERS as $delimiter) {
            $table = $this->parseContent($content, $delimiter, $requiredHeaders);

            if ($table !== null) {
                return $table;
            }
        }

        throw new RuntimeException(
            'Header dataset tidak ditemukan di '.basename($path).'. Kolom wajib: '.implode(', ', $requiredHeaders).'.'
        );
    }

    private function readContent(string $path): string
    {
        if (! is_file($path)) {
            throw new RuntimeException("File dataset tidak ditemukan: {$path}");
        }

        $content = file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException("File dataset tidak bisa dibaca: {$path}");
        }

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        return $content;
    }

    /**
     * @param  list<string>  $requiredHeaders
     * @return array{headers: array<int, string>, rows: list<array{line: int, data: array<string, string>}>}|null
     */
    private function parseContent(string $content, string $delimiter, array $requiredHeaders): ?array
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return null;
        }

        fwrite($handle, $content);
        rewind($handle);

        $header = null;
        $rows = [];
        $line = 0;

        while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;
            $cells = array_map(fn (mixed $cell): string => $this->text((string) $cell), $cells);

            if ($this->rowIsEmpty($cells)) {
                continue;
            }

            if ($header === null) {
                $normalized = array_map(fn (string $cell): string => mb_strtolower(trim($cell)), $cells);

                if (array_diff($requiredHeaders, $normalized) === []) {
                    $header = $normalized;
                }

                continue;
            }

            $data = [];

            foreach ($header as $index => $name) {
                if ($name === '') {
                    continue;
                }

                $data[$name] = $cells[$index] ?? '';
            }

            $rows[] = ['line' => $line, 'data' => $data];
        }

        fclose($handle);

        return $header === null ? null : ['headers' => $header, 'rows' => $rows];
    }

    /**
     * @param  list<string>  $cells
     */
    private function rowIsEmpty(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '') {
                return false;
            }
        }

        return true;
    }

    private function text(mixed $value): string
    {
        return trim(str_replace("\u{00A0}", ' ', (string) $value));
    }

    private function nullable(mixed $value): ?string
    {
        $text = $this->text($value);

        return $text === '' ? null : $text;
    }

    private function nonNegativeInt(mixed $value): ?int
    {
        $text = $this->text($value);

        // Ekspor Excel lokal bisa menulis pemisah ribuan, mis. "1.000" atau "1,000".
        if (preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $text)) {
            $text = str_replace(['.', ','], '', $text);
        }

        if (! preg_match('/^\d+$/', $text)) {
            return null;
        }

        return (int) $text;
    }

    private function parseDate(string $value): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? $value : null;
    }

    /**
     * @return array{total: int, created: int, updated: int, skipped: int, errors: list<string>}
     */
    private function emptyStats(): array
    {
        return ['total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    }

    /**
     * @param  array{total: int, created: int, updated: int, skipped: int, errors: list<string>}  $stats
     */
    private function skip(array &$stats, int $line, string $message): void
    {
        $stats['skipped']++;
        $stats['errors'][] = "baris {$line}: {$message}";
    }
}
