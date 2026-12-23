<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'npm',
    'nama_mahasiswa',
    'email',
    'program_studi',
    'kode_prodi',
    'angkatan',
    'status_mahasiswa',
    'organisasi',
    'jumlah_organisasi',
    'kategori_keikutsertaan',
    'school',
    'status_data',
    'password',
    'email_verified_at',
])]
#[Hidden(['password', 'remember_token'])]
class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'jumlah_organisasi' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
