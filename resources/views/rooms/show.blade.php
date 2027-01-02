@extends('layouts.app')

@section('title', $room['name'].' | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/ulbi/rooms.js') }}" defer></script>
@endpush

@section('content')
    <div class="container-xl room-directory room-detail-page room-detail is-room-enter">
        @include('rooms.partials.background')
        @include('partials.page-back', [
            'fallback' => 'rooms.index',
            'sources' => ['home', 'rooms.index', 'availability'],
            'backLabel' => 'Kembali',
            'backSymbol' => '<',
        ])

        <header class="directory-detail-heading">
            <div>
                @if ($room['code'])<p class="directory-code">{{ $room['code'] }} · {{ $room['type'] }}</p>@endif
                <h1>{{ $room['name'] }}</h1>
                @if ($room['building'] || $room['floor'])
                    <p>{{ $room['building'] }}@if ($room['floor']) · Lantai {{ $room['floor'] }}@endif</p>
                @endif
            </div>
            <span class="directory-status {{ $room['legacy'] ? 'is-neutral' : ($room['canRequest'] ? 'is-allowed' : 'is-restricted') }}">{{ $room['status'] }}</span>
        </header>

        @php
            $borrowParameters = ['ruangan' => $room['slug']] + $bookingFields;
            if (isset($date)) {
                $borrowParameters += ['tanggal' => $date];
            }
            $borrowUrl = route('borrowings.create', $borrowParameters).'#aset-peminjaman';
            $selectedDate = isset($date)
                ? \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Jakarta')->locale('id')
                : null;
        @endphp

        <div class="directory-detail-layout">
            <div class="directory-detail-main">
                <section class="directory-gallery {{ $room['photos'] ? 'has-room-photo' : 'is-temporary-photo' }}" data-room-gallery aria-label="Foto ruangan">
                    @include('rooms.partials.photo', ['room' => $room, 'eager' => true])
                    @if (count($room['photos']) > 1)
                        <div class="directory-thumbnails" role="group" aria-label="Pilih foto {{ $room['name'] }}">
                            @foreach ($room['photos'] as $photo)
                                <button type="button" class="directory-thumbnail {{ $loop->first ? 'is-active' : '' }}"
                                    data-room-gallery-thumb data-photo-src="{{ $photo }}"
                                    aria-label="Tampilkan foto {{ $loop->iteration }} dari {{ count($room['photos']) }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                    <img src="{{ $photo }}" alt="" loading="lazy" decoding="async">
                                </button>
                            @endforeach
                        </div>
                    @elseif (count($room['photos']) === 1)
                        <a class="directory-full-photo" href="{{ $room['photos'][0] }}" target="_blank" rel="noopener noreferrer">Buka foto ukuran penuh <span aria-hidden="true">↗</span><span class="visually-hidden"> (tab baru)</span></a>
                    @endif
                </section>

                <section class="directory-panel" aria-labelledby="room-facilities-heading">
                    <h2 id="room-facilities-heading">Fasilitas bawaan</h2>
                    @if ($room['facilities'])
                        <ul class="directory-facility-grid list-unstyled mb-0">
                            @foreach ($room['facilities'] as $facility)
                                <li><span aria-hidden="true">✓</span>{{ $facility }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="directory-muted mb-0">Informasi fasilitas belum tercatat.</p>
                    @endif
                </section>

                <section class="directory-panel" aria-labelledby="room-schedule-heading">
                    <h2 id="room-schedule-heading" tabindex="-1">Jadwal penggunaan</h2>
                    @if (! $room['canRequest'])
                        <p class="directory-muted">Ruangan ini tidak dapat dipinjam.</p>
                    @else
                        @isset($date)
                            <form class="directory-schedule-form mb-3" method="get" action="{{ route('rooms.show', $room['slug']) }}#room-schedule-heading">
                                <label for="tanggal" class="form-label">Tanggal penggunaan</label>
                                <div class="d-flex flex-wrap gap-2">
                                    <input class="form-control w-auto" id="tanggal" name="tanggal" type="date" value="{{ $date }}" required>
                                    <button class="btn btn-primary" type="submit">Cek jadwal</button>
                                </div>
                                @foreach (Arr::except($bookingFields, ['tanggal']) as $name => $value)
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endforeach
                            </form>
                        @endisset
                        @if ($selectedDate)
                            <p class="directory-schedule-date">Tanggal dipilih: <strong>{{ $selectedDate->translatedFormat('l, j F Y') }}</strong></p>
                        @endif
                        @if (isset($slots))
                            @if ($slots !== [])
                                <p class="directory-muted">Jam kosong pada tanggal ini:</p>
                            @endif
                            @include('partials.room-slots')
                        @elseif (! $room['scheduleKnown'])
                            <p class="directory-muted">Belum ada jadwal untuk tanggal ini. Ketersediaan pada tanggal dan jam kegiatan perlu dikonfirmasi kepada {{ $room['manager'] ?: 'pengelola' }}.</p>
                        @endif
                    @endif
                    <div class="directory-schedule-links">
                        <a class="directory-panel-link" href="{{ route('availability', isset($date) ? ['tanggal' => $date] : []) }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>
                            </svg>
                            <span>Jadwal &amp; stok</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </section>
            </div>

            <aside class="directory-detail-side">
                <section class="directory-panel directory-booking-panel" aria-labelledby="room-info-heading">
                    <h2 id="room-info-heading">Informasi ruangan</h2>
                    @php
                        $locationKey = static fn (?string $value): string => trim(preg_replace('/[^a-z0-9]+/i', ' ', strtolower((string) $value)));
                        $headerLocation = ($room['building'] ?? '').($room['floor'] ? ' / Lantai '.$room['floor'] : '');
                        $showLocation = $room['location'] && $locationKey($room['location']) !== $locationKey($headerLocation);
                        $showOperational = $room['operational'] && $room['operational'] !== 'Aktif';
                    @endphp
                    <dl class="directory-detail-meta">
                        <div><dt>Kapasitas</dt><dd>{{ $room['capacity'] > 0 ? number_format($room['capacity'], 0, ',', '.').' orang' : 'Belum tercatat' }}</dd></div>
                        <div><dt>Pengelola</dt><dd>{{ $room['manager'] ?: 'Belum tercatat' }}</dd></div>
                        @if ($showLocation)<div><dt>Lokasi</dt><dd>{{ $room['location'] }}</dd></div>@endif
                        @if ($showOperational)<div><dt>Status operasional</dt><dd>{{ $room['operational'] }}</dd></div>@endif
                    </dl>

                    @if ($room['restriction'])
                        <div class="directory-restriction"><strong>Alasan tidak dapat dipinjam</strong><p>{{ $room['restriction'] }}</p></div>
                    @endif

                    @if ($room['unverified'])
                        <p class="directory-note">Data belum diverifikasi. Kapasitas, fasilitas, dan status peminjaman perlu dikonfirmasi kepada pengelola.</p>
                    @endif

                    @if ($room['canRequest'])
                        <p class="directory-muted">Sarana tambahan dapat dipilih bersama ruangan dalam satu formulir.</p>
                        <a class="btn btn-primary directory-borrow-btn" href="{{ $borrowUrl }}">Pinjam ruangan dan sarana</a>
                    @elseif (! $room['restriction'])
                        <p class="directory-muted mb-0">Ruangan ini tidak dapat dipilih untuk peminjaman.</p>
                    @endif
                </section>
            </aside>
        </div>

        @if ($room['canRequest'])
            <div class="room-detail-sticky-cta">
                <a class="btn btn-primary directory-borrow-btn" href="{{ $borrowUrl }}">Pinjam ruangan dan sarana</a>
            </div>
        @endif
    </div>
@endsection
