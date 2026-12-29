@if ($slots === [])
    <span class="asset-status status-low">Penuh pada tanggal ini</span>
@else
    <ul class="room-slots" aria-label="Jam kosong {{ $room['name'] }}">
        @foreach ($slots as $slot)
            <li>{{ str_replace(':', '.', $slot['start']) }}–{{ str_replace(':', '.', $slot['end']) }} WIB</li>
        @endforeach
    </ul>
@endif
