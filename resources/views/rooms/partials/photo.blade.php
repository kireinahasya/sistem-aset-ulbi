@php($eager = $eager ?? false)
<div class="directory-photo">
    @if ($room['photos'])
        <a class="directory-photo-link" href="{{ $room['photos'][0] }}" target="_blank" rel="noopener noreferrer"
            data-room-gallery-main-link aria-label="Buka foto ukuran penuh {{ $room['name'] }} (tab baru)">
            <img src="{{ $room['photos'][0] }}" alt="Foto {{ $room['name'] }}" data-room-gallery-main
                loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager) fetchpriority="high" @endif decoding="async">
        </a>
        @if (count($room['photos']) > 1)
            <span class="directory-photo-counter" data-room-gallery-counter aria-hidden="true">1 / {{ count($room['photos']) }}</span>
        @endif
    @else
        {{-- Sementara: foto contoh untuk preview selama menunggu foto ruangan asli, sama seperti kartu katalog. --}}
        <img src="{{ asset('assets/ulbi/auditorium-800.webp') }}"
            srcset="{{ asset('assets/ulbi/auditorium-800.webp') }} 800w, {{ asset('assets/ulbi/auditorium-1600.webp') }} 1600w"
            sizes="(min-width: 992px) 720px, 100vw"
            width="800" height="450" alt=""
            loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager) fetchpriority="high" @endif decoding="async">
    @endif
</div>
