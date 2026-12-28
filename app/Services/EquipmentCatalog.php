<?php

namespace App\Services;

use App\Models\Equipment;
use Illuminate\Support\Facades\Schema;

final class EquipmentCatalog
{
    public const CATEGORIES = [
        'audio' => 'Audio',
        'presentasi' => 'Presentasi',
        'perabot' => 'Perabot',
        'upacara' => 'Upacara',
        'kelistrikan' => 'Kelistrikan',
        'pencahayaan' => 'Pencahayaan',
        'dokumentasi' => 'Dokumentasi',
        'pendukung_acara' => 'Pendukung acara',
        'olahraga' => 'Olahraga',
    ];

    public function label(?string $category): string
    {
        if ($category === null || $category === '') {
            return 'Belum dikategorikan';
        }

        return self::CATEGORIES[$category] ?? ucfirst(str_replace('_', ' ', $category));
    }

    public function available(Equipment $equipment): int
    {
        return max(0, $equipment->siap_pinjam);
    }

    /** @return array<string, mixed> */
    public function describe(Equipment $equipment): array
    {
        return [
            'slug' => $equipment->slug,
            'code' => $equipment->kode_logistik,
            'name' => $equipment->nama_logistik,
            'category' => $this->label($equipment->kategori),
            'unit' => $equipment->satuan,
            'stock' => $equipment->total,
            'available' => $this->available($equipment),
            'usable' => $equipment->layak_pakai,
            'damaged' => $equipment->rusak,
            'repair' => $equipment->dalam_perbaikan,
            'borrowed' => $equipment->sedang_dipinjam,
            'manager' => $equipment->pengelola ?? 'Belum tercatat',
            'location' => $equipment->lokasi_simpan,
            'updated' => $equipment->tanggal_update?->format('d/m/Y'),
            'unverified' => strtoupper($equipment->status_data ?? '') === 'SINTETIS',
            'contents' => array_values(array_filter(array_map('trim', explode(';', $equipment->isi_set ?? '')))),
            'photo' => $this->photo($equipment),
        ];
    }

    /** @return array<string, string>|null */
    private function photo(Equipment $equipment): ?array
    {
        // Real inventory photos have priority over the bundled reference photos.
        if (! preg_match('/\A[a-z0-9-]+\z/', $equipment->slug)) {
            return null;
        }

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            $path = 'assets/equipment/'.$equipment->slug.'/01.'.$extension;
            if (is_file(public_path($path))) {
                return ['url' => asset($path), 'kind' => 'inventory'];
            }
        }

        $references = config('equipment-photos', []);
        $reference = $references[$equipment->kode_logistik] ?? null;

        if ($reference === null || ! is_file(public_path($reference['path']))) {
            return null;
        }

        return $reference + ['url' => asset($reference['path']), 'kind' => 'reference'];
    }

    /** @return array<int, array<string, mixed>> */
    public function items(): array
    {
        if (! Schema::hasTable('equipment')) {
            return [];
        }

        return Equipment::query()->orderBy('nama_logistik')->get()->map(fn (Equipment $equipment) => [
            'slug' => $equipment->slug,
            'name' => $equipment->nama_logistik,
            'unit' => $equipment->satuan,
            'available' => $this->available($equipment),
            'contents' => array_values(array_filter(array_map('trim', explode(';', $equipment->isi_set ?? '')))),
        ])->all();
    }
}
