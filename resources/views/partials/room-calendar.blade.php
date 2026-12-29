@php
    $previousMonthFilters = $calendar['previousMonth'] < $minimumDate ? [] : $calendarFilters;
    $nextMonthFilters = $calendar['nextMonth'] < $minimumDate ? [] : $calendarFilters;
    $todayUrl = route('home', ['tanggal' => $minimumDate] + $calendarFilters).'#ketersediaan';
@endphp

<section class="availability-panel finder-panel home-calendar-panel" aria-labelledby="ketersediaan">
    <h3 id="ketersediaan" tabindex="-1">Kalender ketersediaan</h3>

    <div class="calendar-toolbar">
        <div class="calendar-nav">
            <a class="calendar-arrow" href="{{ route('home', ['tanggal' => $calendar['previousMonth']] + $previousMonthFilters) }}#ketersediaan"
                aria-label="Bulan sebelumnya">&lsaquo;</a>
            <span>{{ $calendar['month'] }}</span>
            <a class="calendar-arrow" href="{{ route('home', ['tanggal' => $calendar['nextMonth']] + $nextMonthFilters) }}#ketersediaan"
                aria-label="Bulan berikutnya">&rsaquo;</a>
        </div>
        <a @class(['calendar-today', 'is-current' => $selectedDate->toDateString() === $minimumDate])
            href="{{ $todayUrl }}" @if ($selectedDate->toDateString() === $minimumDate) aria-current="date" @endif>Hari ini</a>
    </div>

    <table class="room-calendar" aria-labelledby="ketersediaan" aria-describedby="keterangan-kalender">
        <caption class="visually-hidden">{{ $useCatalog ? 'Tanggal penggunaan ruangan' : 'Jumlah ruang dengan slot kosong per tanggal' }}</caption>
        <thead>
            <tr>
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                    <th scope="col">{{ $weekday }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($calendar['weeks'] as $week)
                <tr>
                    @foreach ($week as $day)
                        <td>
                            @if ($day)
                                @php($dayFilters = $day['date'] < $minimumDate ? [] : $calendarFilters)
                                @php($dayStatus = $day['roomCount'] === null ? 'is-unrecorded' : ($day['roomCount'] > 0 ? 'has-openings' : 'is-full'))
                                <a class="calendar-day {{ $dayStatus }} @if ($day['selected']) is-selected @endif @if ($day['today']) is-today @endif"
                                    href="{{ route('home', ['tanggal' => $day['date']] + $dayFilters) }}#ketersediaan"
                                    aria-label="{{ $day['label'] }}{{ $day['today'] ? ', hari ini' : '' }}{{ $day['roomCount'] === null ? ', jadwal belum tercatat' : ', '.$day['roomCount'].' ruangan dengan jam kosong dari '.$day['scheduledCount'].' ruangan terjadwal' }}"
                                    @if ($day['selected']) aria-current="date" @endif>
                                    <span>{{ $day['number'] }}</span>
                                    @if ($day['roomCount'] !== null)
                                        <small>{{ $day['roomCount'] }}<span class="calendar-room-label"> ruang</span></small>
                                    @else
                                        <small aria-hidden="true">–</small>
                                    @endif
                                </a>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <ul class="calendar-legend" aria-label="Legenda kalender">
        <li><span class="legend-swatch legend-open" aria-hidden="true"></span>Ada jam kosong</li>
        <li><span class="legend-swatch legend-full" aria-hidden="true"></span>Penuh</li>
        @if ($useCatalog)
            <li><span class="legend-swatch legend-unrecorded" aria-hidden="true"></span>Belum tercatat</li>
        @endif
        <li><span class="legend-swatch legend-today" aria-hidden="true"></span>Hari ini</li>
    </ul>

    <p class="calendar-caption" id="keterangan-kalender">
        Angka di bawah tanggal menunjukkan jumlah ruangan yang punya jam kosong.
        @if ($useCatalog)
            Tanda (–) berarti jadwal belum tercatat. Hanya ruangan dengan jadwal yang sudah masuk yang dihitung.
        @endif
    </p>

    <div class="day-summary">
        <h4 class="day-heading">{{ $selectedDate->translatedFormat('l, j F Y') }}</h4>
        <p class="calendar-coverage">
            <span>{{ $scheduledCount }} dari {{ $totalRooms }} ruangan terjadwal</span>
            @if ($totalRooms > $scheduledCount)
                <span class="coverage-missing">{{ $totalRooms - $scheduledCount }} ruangan belum berjadwal</span>
            @endif
        </p>
    </div>

    @if ($scheduledCount === 0)
        <p class="asset-detail">Jadwal tanggal ini belum tercatat. Kamu tetap bisa mencari ruangan berdasarkan kapasitas dan fasilitas.</p>
    @elseif ($availableRooms === [])
        <p class="asset-detail">Semua ruangan dengan jadwal tercatat sudah penuh pada tanggal ini.</p>
    @else
        <p class="asset-detail">{{ count($availableRooms) }} dari {{ $scheduledCount }} ruangan dengan jadwal tercatat punya jam kosong.</p>
        <ul class="day-rooms @if (count($availableRooms) > 5) scheduled-rooms @endif" aria-label="Ruangan dengan jam kosong" @if (count($availableRooms) > 5) tabindex="0" @endif>
            @foreach ($availableRooms as $room)
                <li>
                    <div>
                        <a class="room-detail-link" href="{{ route('rooms.show', ['room' => $room['slug'], 'tanggal' => $selectedDate->toDateString()]) }}">{{ $room['name'] }}</a>
                        <span class="asset-detail">{{ $room['capacity'] }} orang</span>
                        @if ($useCatalog)
                            <div class="asset-detail ms-0">{{ $room['building'] }} · {{ $room['code'] }}</div>
                        @endif
                    </div>
                    @include('partials.room-slots', ['slots' => $room['slots']])
                </li>
            @endforeach
        </ul>
    @endif
</section>
