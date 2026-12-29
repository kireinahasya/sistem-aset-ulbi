<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode_ruangan',
    'slug',
    'nama_ruangan',
    'pengelola',
    'gedung',
    'lantai',
    'jenis_tempat',
    'lokasi',
    'kapasitas_orang',
    'fasilitas_bawaan',
    'fasilitas',
    'perangkat_presentasi',
    'status_operasional',
    'status_peminjaman',
    'alasan_blacklist',
    'status_data',
    'status_data_fasilitas',
    'foto_ruangan',
])]
class Room extends Model
{
    #[Scope]
    protected function borrowable(Builder $query): void
    {
        $query->where('status_operasional', 'aktif')
            ->where('status_peminjaman', 'boleh_dipinjam')
            ->where('kapasitas_orang', '>', 0);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kapasitas_orang' => 'integer',
            'fasilitas' => 'array',
        ];
    }
}
