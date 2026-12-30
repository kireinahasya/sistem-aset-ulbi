@extends('layouts.app')

@section('title', $room['name'].' | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/ulbi/rooms.js') }}" defer></script>
@endpush

@section('content')
    <div class="container-xl room-directory room-detail-page is-room-enter">
        @include('rooms.partials.background')

        <nav class="directory-breadcrumb" aria-label="Navigasi halaman">
            <a href="{{ route('rooms.index') }}">Katalog ruangan</a><span aria-hidden="true">/</span>
            <span aria-current="page">{{ $room['name'] }}</span>
        </nav>

        <header class="directory-detail-heading">
            <div>
                @if ($room['code'])<p class="directory-code">{{ $room['code'] }} · {{ $room['type'] }}</p>@endif
                <h1>{{ $room['name'] }}</h1>
                @if ($room['building'] || $room['floor'])
                    <p>{{ $room['building'] }}@if ($room['floor']) · Lantai {{ $room['floor'] }}@endif</p>
                @endif
            </div>
            <span class="directory-status {{ $room['canRequest'] ? 'is-allowed' : 'is-restricted' }}">{{ $room['status'] }}</span>
        </header>

        <div class="directory-detail-layout">
            <div class="directory-detail-main">
                <section class="directory-gallery" aria-label="Foto ruangan">
                    @include('rooms.partials.photo', ['room' => $room, 'eager' => true])
                    @if (count($room['photos']) > 1)
                        <div class="directory-thumbnails">
                            @foreach ($room['photos'] as $photo)
                                <a href="{{ $photo }}" target="_blank" rel="noopener" aria-label="Buka foto {{ $loop->iteration }} {{ $room['name'] }}">
                                    <img src="{{ $photo }}" alt="Foto {{ $loop->iteration }} {{ $room['name'] }}" loading="lazy" decoding="async">
                                </a>
                            @endforeach
                        </div>
                    @elseif (count($room['photos']) === 1)
                        <a class="directory-full-photo" href="{{ $room['photos'][0] }}" target="_blank" rel="noopener">Buka foto ukuran penuh <span aria-hidden="true">↗</span></a>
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
                    @if ($room['unverified'])
                        <p class="directory-note">Kapasitas, fasilitas, dan status peminjaman perlu dikonfirmasi kepada pengelola.</p>
                    @endif
                </section>

                <section class="directory-panel" aria-labelledby="room-schedule-heading">
                    <h2 id="room-schedule-heading">Jadwal penggunaan</h2>
                    @isset($date)
                        <form class="mb-3" method="get" action="{{ route('rooms.show', $room['slug']) }}#room-schedule-heading">
                            <label for="tanggal" class="form-label">Tanggal penggunaan</label>
                            <div class="d-flex flex-wrap gap-2">
                                <input class="form-control w-auto" id="tanggal" name="tanggal" type="date" value="{{ $date }}" required>
                                <button class="btn btn-primary">Cek jadwal</button>
                            </div>
                            @foreach (Arr::except($bookingFields, ['tanggal']) as $name => $value)
                                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                            @endforeach
                        </form>
                    @endisset
                    @if (! $room['canRequest'])
                        <p class="directory-muted">Ruangan ini tidak dapat dipinjam.</p>
                    @elseif (isset($slots))
                        @if ($slots !== [])
                            <p class="directory-muted">Jam kosong pada tanggal pilihanmu</p>
                        @endif
                        @include('partials.room-slots')
                    @elseif ($room['scheduleKnown'])
                        <p class="directory-muted">Lihat jadwal melalui kalender ketersediaan.</p>
                        <a class="directory-reset" href="{{ route('home') }}#ketersediaan">Lihat kalender ketersediaan</a>
                    @else
                        <p class="directory-muted">Jadwal ruangan ini belum tercatat. Ketersediaan pada tanggal dan jam kegiatan perlu dikonfirmasi kepada {{ $room['manager'] ?: 'pengelola' }}.</p>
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
                    <dl class="directory-detail-meta">
                        <div><dt>Kapasitas</dt><dd>{{ $room['capacity'] > 0 ? number_format($room['capacity'], 0, ',', '.').' orang' : 'Belum tercatat' }}</dd></div>
                        <div><dt>Pengelola</dt><dd>{{ $room['manager'] ?: 'Belum tercatat' }}</dd></div>
                        @if ($room['location'])<div><dt>Lokasi</dt><dd>{{ $room['location'] }}</dd></div>@endif
                        @if ($room['operational'])<div><dt>Status operasional</dt><dd>{{ $room['operational'] }}</dd></div>@endif
                    </dl>

                    @if ($room['restriction'])
                        <div class="directory-restriction"><strong>Alasan tidak dapat dipinjam</strong><p>{{ $room['restriction'] }}</p></div>
                    @endif

                    @if ($room['canRequest'])
                        <p class="directory-muted">Sarana tambahan dapat dipilih bersama ruangan dalam satu formulir.</p>
                        @if (! $room['scheduleKnown'])
                            <p class="directory-note">Jadwal harus diperiksa sebelum pengajuan dapat diproses.</p>
                        @endif
                        @php
                            $borrowParameters = ['ruangan' => $room['slug']] + $bookingFields;
                            if (isset($date)) {
                                $borrowParameters += ['tanggal' => $date];
                            }
                        @endphp
                        <a class="btn btn-primary directory-borrow-btn" href="{{ route('borrowings.create', $borrowParameters) }}#aset-peminjaman">Pinjam ruangan dan sarana</a>
                    @else
                        <p class="directory-muted mb-0">Ruangan ini tidak dapat dipilih untuk peminjaman.</p>
                    @endif
                </section>
                <a href="{{ route('rooms.index') }}" class="directory-reset"><span aria-hidden="true">←</span> Kembali ke katalog</a>
            </aside>
        </div>
    </div>
@endsection
