<?php

namespace App\Support;

final class ProgramStudi
{
    /**
     * Daftar program studi beserta kode prodi yang dipakai pada NPM.
     *
     * @var array<string, string>
     */
    public const KODE = [
        'D3 Administrasi Logistik' => '611',
        'D3 Manajemen Pemasaran' => '612',
        'D3 Teknik Informatika' => '613',
        'D4 Logistik Bisnis' => '714',
        'D4 Akuntansi Keuangan' => '715',
        'D4 Manajemen Perusahaan' => '716',
        'D4 Teknik Informatika' => '713',
        'S1 Manajemen Logistik' => '811',
        'S1 Manajemen Rekayasa' => '812',
        'S1 Manajemen Transportasi' => '813',
        'S1 Bisnis Digital' => '817',
        'S1 Sains Data' => '816',
        'S2 Manajemen Logistik' => '911',
    ];

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::KODE);
    }

    public static function kode(string $nama): ?string
    {
        return self::KODE[$nama] ?? null;
    }
}
