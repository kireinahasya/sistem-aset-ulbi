<?php

namespace Database\Seeders;

use App\Services\DatasetImporter;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatasetSeeder extends Seeder
{
    /**
     * Impor dataset CSV dari storage/app/private/datasets bila tersedia.
     * File dataset tidak ikut di-commit, jadi seeder ini boleh dilewati.
     */
    public function run(DatasetImporter $importer): void
    {
        $directory = storage_path('app/private/datasets');

        try {
            $entries = $importer->importDirectory($directory);
        } catch (RuntimeException $e) {
            $this->command?->warn($e->getMessage());

            return;
        }

        $imported = array_filter($entries, fn (array $entry): bool => $entry['stats'] !== null);

        if ($imported === []) {
            $this->command?->warn('Dataset CSV tidak ditemukan; seeder dataset dilewati.');

            return;
        }

        foreach ($imported as $entry) {
            $stats = $entry['stats'];
            $this->command?->info(
                "Dataset {$entry['kind']}: {$stats['created']} dibuat, {$stats['updated']} diperbarui, {$stats['skipped']} dilewati."
            );
        }
    }
}
