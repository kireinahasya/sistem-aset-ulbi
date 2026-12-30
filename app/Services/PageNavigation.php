<?php

namespace App\Services;

use Illuminate\Http\Request;

final class PageNavigation
{
    /**
     * @param  list<string>  $sources
     * @return array{url: string, label: string}
     */
    public function backLink(Request $request, string $fallback, array $sources = []): array
    {
        $default = ['url' => route($fallback), 'label' => $this->label($fallback)];

        if ($sources === []) {
            return $default;
        }

        $previous = parse_url($request->headers->get('referer', ''));
        $origin = parse_url($request->getSchemeAndHttpHost());

        if ($previous === false || isset($previous['user']) || isset($previous['pass'])
            || ($previous['scheme'] ?? null) !== $origin['scheme']
            || ($previous['host'] ?? null) !== $origin['host']
            || ($previous['port'] ?? null) !== ($origin['port'] ?? null)) {
            return $default;
        }

        $path = $previous['path'] ?? '/';
        $source = $this->source($path);

        if (! in_array($source, $sources, true)) {
            return $default;
        }

        $query = $previous['query'] ?? '';
        $url = $request->getSchemeAndHttpHost().$path.($query !== '' ? '?'.$query : '');
        $label = $this->label($source);

        if ($source === 'home') {
            parse_str($query, $filters);
            if (($filters['cari'] ?? null) === '1') {
                $url .= '#hasil-pencarian';
                $label = 'Kembali ke hasil pencarian';
            } elseif (is_string($filters['tanggal'] ?? null)) {
                $url .= '#ketersediaan';
                $label = 'Kembali ke kalender';
            }
        }

        return ['url' => $url, 'label' => $label];
    }

    private function source(string $path): ?string
    {
        foreach (['home', 'rooms.index', 'equipment.index', 'availability', 'borrowings.index'] as $route) {
            if ($path === route($route, [], false)) {
                return $route;
            }
        }

        foreach (['rooms.index' => 'rooms.show', 'equipment.index' => 'equipment.show'] as $index => $detail) {
            $prefix = preg_quote(rtrim(route($index, [], false), '/'), '~');
            if (preg_match('~^'.$prefix.'/[a-z0-9-]+$~D', $path)) {
                return $detail;
            }
        }

        return null;
    }

    private function label(string $route): string
    {
        return match ($route) {
            'rooms.index' => 'Kembali ke katalog ruangan',
            'rooms.show' => 'Kembali ke detail ruangan',
            'equipment.index' => 'Kembali ke katalog sarana',
            'equipment.show' => 'Kembali ke detail sarana',
            'availability' => 'Kembali ke jadwal dan stok',
            'borrowings.index' => 'Kembali ke pengajuan saya',
            default => 'Kembali ke beranda',
        };
    }
}
