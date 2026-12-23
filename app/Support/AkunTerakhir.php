<?php

namespace App\Support;

use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Mengingat akun mahasiswa terakhir yang masuk atau mendaftar di perangkat ini
 * agar formulir masuk dan lupa kata sandi bisa terisi otomatis.
 */
final class AkunTerakhir
{
    public const COOKIE = 'ulbi_akun_terakhir';

    private const UMUR_MENIT = 60 * 24 * 365;

    public static function simpan(string $npm): void
    {
        Cookie::queue(cookie(
            self::COOKIE,
            $npm,
            self::UMUR_MENIT,
            '/',
            null,
            null,
            true,
            false,
            'lax',
        ));
    }

    public static function npm(?Request $request = null): ?string
    {
        $npm = ($request ?? request())->cookie(self::COOKIE);

        return is_string($npm) && preg_match('/^\d{9}$/', $npm) === 1 ? $npm : null;
    }

    public static function mahasiswa(?Request $request = null): ?Mahasiswa
    {
        $npm = self::npm($request);

        return $npm === null ? null : Mahasiswa::where('npm', $npm)->first();
    }
}
