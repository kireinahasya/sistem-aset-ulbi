@php($eager = $eager ?? false)
<div class="directory-photo">
    @if ($room['photos'])
        <img src="{{ $room['photos'][0] }}" alt="Foto {{ $room['name'] }}"
            loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager) fetchpriority="high" @endif decoding="async">
    @elseif ($room['buildingPhoto'])
        @php($buildingPhoto = $room['buildingPhoto'])
        <img src="{{ $buildingPhoto['src'] }}" srcset="{{ $buildingPhoto['srcset'] }}"
            sizes="(min-width: 992px) 720px, 100vw"
            width="{{ $buildingPhoto['width'] }}" height="{{ $buildingPhoto['height'] }}"
            alt="Foto gedung {{ $room['building'] }}, bukan interior ruangan"
            loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager) fetchpriority="high" @endif decoding="async">
        <span class="directory-photo-caption">Foto gedung · Foto ruang belum tersedia</span>
    @else
        <div class="directory-photo-placeholder">
            <span class="directory-placeholder-icon" aria-hidden="true">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="3"/><path d="m3 16 5-5 4 4 3-3 6 6"/><circle cx="15.5" cy="8.5" r="1.5"/>
                </svg>
            </span>
            <span>Foto ruangan belum tersedia</span>
        </div>
    @endif
</div>
