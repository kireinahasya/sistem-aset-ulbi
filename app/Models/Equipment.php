<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode_logistik',
    'slug',
    'nama_logistik',
    'kategori',
    'satuan',
    'isi_set',
    'pengelola',
    'lokasi_simpan',
    'total',
    'layak_pakai',
    'rusak',
    'dalam_perbaikan',
    'minimum_contoh',
    'sedang_dipinjam',
    'siap_pinjam',
    'tanggal_update',
    'status_data',
])]
class Equipment extends Model
{
    protected $table = 'equipment';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'layak_pakai' => 'integer',
            'rusak' => 'integer',
            'dalam_perbaikan' => 'integer',
            'minimum_contoh' => 'integer',
            'sedang_dipinjam' => 'integer',
            'siap_pinjam' => 'integer',
            'tanggal_update' => 'date',
        ];
    }
}
