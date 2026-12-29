<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Services\EquipmentCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class EquipmentCatalogController extends Controller
{
    public function index(Request $request, EquipmentCatalog $catalog): View
    {
        $filters = [
            'q' => '',
            'kategori' => '',
            'status' => '',
            'jumlah' => '',
        ];

        foreach (array_keys($filters) as $key) {
            $value = $request->query($key);
            if (is_string($value)) {
                $filters[$key] = mb_substr(trim($value), 0, 120);
            }
        }

        $categories = Equipment::query()->select('kategori')->whereNotNull('kategori')->where('kategori', '<>', '')->distinct()->orderBy('kategori')->pluck('kategori')
            ->mapWithKeys(fn (string $category): array => [$category => $catalog->label($category)])->all();

        if (! array_key_exists($filters['kategori'], $categories)) {
            $filters['kategori'] = '';
        }
        if (! in_array($filters['status'], ['tersedia', 'habis'], true)) {
            $filters['status'] = '';
        }
        if (! ctype_digit($filters['jumlah']) || (int) $filters['jumlah'] < 1 || (int) $filters['jumlah'] > 100000) {
            $filters['jumlah'] = '';
        }

        $query = Equipment::query();
        if ($filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($query) => $query->where('nama_logistik', 'like', $term)
                ->orWhere('kode_logistik', 'like', $term));
        }
        if ($filters['kategori'] !== '') {
            $query->where('kategori', $filters['kategori']);
        }
        if ($filters['status'] === 'tersedia') {
            $query->where('siap_pinjam', '>', 0);
        } elseif ($filters['status'] === 'habis') {
            $query->where('siap_pinjam', '<=', 0);
        }
        if ($filters['jumlah'] !== '') {
            $query->where('siap_pinjam', '>=', (int) $filters['jumlah']);
        }

        $equipment = $query->orderBy('nama_logistik')->orderBy('kode_logistik')->paginate(12)->withQueryString()
            ->through(fn (Equipment $item): array => $catalog->describe($item));

        return view('equipment.index', [
            'equipment' => $equipment,
            'filters' => $filters,
            'categories' => $categories,
            'hasEquipment' => Equipment::query()->exists(),
        ]);
    }

    public function show(Equipment $equipment, EquipmentCatalog $catalog): View
    {
        return view('equipment.show', ['item' => $catalog->describe($equipment)]);
    }
}
