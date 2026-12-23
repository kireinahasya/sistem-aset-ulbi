<?php

namespace App\Console\Commands;

use App\Services\DatasetImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportDatasetCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'dataset:import
        {--path= : Folder atau file CSV dataset (default: storage/app/private/datasets)}
        {--only= : Hanya impor satu jenis: ruangan, logistik, atau mahasiswa}';

    /**
     * @var string
     */
    protected $description = 'Impor dataset ruangan, logistik, dan mahasiswa ke database';

    public function handle(DatasetImporter $importer): int
    {
        $path = $this->option('path') ?: storage_path('app/private/datasets');
        $only = $this->option('only') ?: null;

        if ($only !== null && ! in_array($only, DatasetImporter::KINDS, true)) {
            $this->error("Pilihan --only tidak dikenal: {$only}. Gunakan: ".implode(', ', DatasetImporter::KINDS));

            return self::FAILURE;
        }

        try {
            if (is_file($path)) {
                $detected = $importer->detectKind($path);

                if ($detected === null) {
                    $this->error('Header dataset tidak dikenali: '.basename($path));

                    return self::FAILURE;
                }

                if ($only !== null && $detected !== $only) {
                    $this->error('File '.basename($path)." terdeteksi sebagai dataset {$detected}, bukan {$only}.");

                    return self::FAILURE;
                }

                $entries = [[
                    'kind' => $detected,
                    'file' => basename($path),
                    'stats' => $importer->importFile($detected, $path),
                ]];
            } elseif (is_dir($path)) {
                $entries = $importer->importDirectory($path, $only);
            } else {
                $this->error("Folder atau file dataset tidak ditemukan: {$path}");

                return self::FAILURE;
            }
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($entries === []) {
            $this->error('Tidak ada file CSV dataset yang bisa diimpor di: '.$path);

            return self::FAILURE;
        }

        $hasErrors = false;
        $imported = 0;

        foreach ($entries as $entry) {
            if ($entry['stats'] === null) {
                $this->warn("Lewati {$entry['file']}: header dataset tidak dikenali.");

                continue;
            }

            $imported++;
            $stats = $entry['stats'];
            $hasErrors = $hasErrors || $stats['skipped'] > 0;

            $this->info("Dataset {$entry['kind']} ({$entry['file']})");
            $this->line("  total baris : {$stats['total']}");
            $this->line("  dibuat      : {$stats['created']}");
            $this->line("  diperbarui  : {$stats['updated']}");
            $this->line("  dilewati    : {$stats['skipped']}");

            foreach ($stats['errors'] as $error) {
                $this->line("    - {$error}");
            }
        }

        if ($imported === 0) {
            $this->error('Tidak ada file CSV dataset yang bisa diimpor di: '.$path);

            return self::FAILURE;
        }

        if ($hasErrors) {
            $this->error('Impor selesai, tetapi ada baris yang dilewati. Periksa daftar di atas.');

            return self::FAILURE;
        }

        $this->info('Impor dataset selesai tanpa baris bermasalah.');

        return self::SUCCESS;
    }
}
