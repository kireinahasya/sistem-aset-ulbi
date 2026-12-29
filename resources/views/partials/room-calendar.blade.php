<section class="availability-panel finder-panel home-calendar-panel" aria-labelledby="ketersediaan">
    <h3 id="ketersediaan" tabindex="-1">{{ $useCatalog ? 'Pilih tanggal kegiatan' : 'Kalender ketersediaan' }}</h3>

    <div class="calendar-nav">
        <a class="calendar-arrow" href="{{ route('home', ['tanggal' => $calendar['previousMonth']] + $calendarFilters) }}#ketersediaan"
            aria-label="Bulan sebelumnya">&lsaquo;</a>
        <span>{{ $calendar['month'] }}</span>
        <a class="calendar-arrow" href="{{ route('home', ['tanggal' => $calendar['nextMonth']] + $calendarFilters) }}#ketersediaan"
            aria-label="Bulan berikutnya">&rsaquo;</a>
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
                                <a class="calendar-day @if ($day['selected']) is-selected @endif @if ($day['today']) is-today @endif"
                                    href="{{ route('home', ['tanggal' => $day['date']] + $calendarFilters) }}#ketersediaan"
                                    aria-label="{{ $day['label'] }}{{ $day['today'] ? ', hari ini' : '' }}{{ $day['roomCount'] === null ? '' : ', '.$day['roomCount'].' ruang dengan slot kosong' }}"
                                    @if ($day['selected']) aria-current="date" @endif>
                                    <span>{{ $day['number'] }}</span>
                                    @if ($day['roomCount'] !== null)
                                        <small>{{ $day['roomCount'] }}<span class="calendar-room-label"> ruang</span></small>
                                    @endif
                                </a>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($useCatalog)
        <p class="calendar-caption" id="keterangan-kalender">
            Tanggal yang kamu pilih akan terisi di formulir pencarian. Jadwal ruangan belum tercatat.
        </p>
    @else
        <p class="calendar-caption" id="keterangan-kalender">Angka di bawah tanggal menunjukkan jumlah ruang dengan slot kosong.</p>

        <h4 class="day-heading">{{ $selectedDate->translatedFormat('l, j F Y') }}</h4>

        <ul class="day-rooms">
            @forelse ($availableRooms as $room)
                <li>
                    <div>
                        <a class="room-detail-link" href="{{ route('rooms.show', $room['slug']) }}">{{ $room['name'] }}</a>
                        <span class="asset-detail">{{ $room['capacity'] }} orang</span>
                    </div>
                    <ul class="room-slots" aria-label="Slot kosong {{ $room['name'] }}">
                        @foreach ($room['slots'] as $slot)
                            <li>{{ str_replace(':', '.', $slot['start']) }}–{{ str_replace(':', '.', $slot['end']) }} WIB</li>
                        @endforeach
                    </ul>
                </li>
            @empty
                <li class="empty-state">Tidak ada slot kosong pada tanggal ini.</li>
            @endforelse
        </ul>
    @endif
</section>
