@extends('layouts.app')

@section('title', 'Katalog ruangan | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
@endpush

@section('content')
    <div class="container-xl room-directory room-catalog">
        <header class="directory-heading">
            <h1>Katalog ruangan</h1>
            <p>Temukan ruang kegiatan dan ruang perkuliahan berdasarkan lokasi, kapasitas, serta fasilitas bawaan. Status peminjaman berbeda dari ketersediaan jadwal.</p>
        </header>

        <form class="directory-filters" method="get" action="{{ route('rooms.index') }}" role="search" aria-label="Filter katalog ruangan">
            <div class="directory-search">
                <label for="room-search">Cari ruangan</label>
                <input class="form-control" id="room-search" name="q" value="{{ $filters['q'] }}" maxlength="150"
                    placeholder="Nama, kode, atau gedung">
            </div>
            <div>
                <label for="room-building">Gedung</label>
                <select class="form-select" id="room-building" name="gedung">
                    <option value="">Semua gedung</option>
                    @foreach ($buildings as $building)
                        <option value="{{ $building }}" @selected($filters['gedung'] === $building)>{{ $building }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="room-floor">Lantai</label>
                <select class="form-select" id="room-floor" name="lantai">
                    <option value="">Semua lantai</option>
                    @foreach ($floors as $floor)
                        <option value="{{ $floor }}" @selected($filters['lantai'] === $floor)>Lantai {{ $floor }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="room-manager">Pengelola</label>
                <select class="form-select" id="room-manager" name="pengelola">
                    <option value="">Semua pengelola</option>
                    @foreach ($managers as $manager)
                        <option value="{{ $manager }}" @selected($filters['pengelola'] === $manager)>{{ $manager }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="room-capacity">Kapasitas minimal</label>
                <input class="form-control" id="room-capacity" type="number" min="1" max="65535" name="kapasitas"
                    value="{{ $filters['kapasitas'] }}" placeholder="Contoh: 35">
            </div>
            <div>
                <label for="room-facility">Fasilitas</label>
                <select class="form-select" id="room-facility" name="fasilitas">
                    <option value="">Semua fasilitas</option>
                    @foreach ($facilityLabels as $code => $label)
                        <option value="{{ $code }}" @selected($filters['fasilitas'] === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="room-status">Status peminjaman</label>
                <select class="form-select" id="room-status" name="status">
                    <option value="">Semua status</option>
                    <option value="boleh" @selected($filters['status'] === 'boleh')>Boleh dipinjam</option>
                    <option value="tidak" @selected($filters['status'] === 'tidak')>Tidak dapat dipinjam</option>
                </select>
            </div>
            <div class="directory-filter-actions">
                <button class="btn btn-primary" type="submit">Cari ruangan</button>
                <a class="directory-reset" href="{{ route('rooms.index') }}">Reset</a>
            </div>
        </form>

        <div class="directory-results">
            <h2>{{ $rooms->total() }} ruangan ditemukan</h2>
            @if ($rooms->total() > 0)
                <span>Menampilkan {{ $rooms->firstItem() }}–{{ $rooms->lastItem() }} dari {{ $rooms->total() }}</span>
            @endif
        </div>
        @if ($hasRooms)
            <p class="directory-data-note">Status peminjaman dan fasilitas mengikuti data yang tercatat dan perlu dikonfirmasi kepada pengelola.</p>
        @endif

        @if ($rooms->isEmpty())
            <section class="directory-empty">
                <h3>{{ $hasRooms ? 'Tidak ada ruangan yang cocok.' : 'Data ruangan belum tersedia.' }}</h3>
                <p>{{ $hasRooms ? 'Ubah kata pencarian atau pilihan filter untuk melihat ruangan lain.' : 'Hubungi pengelola untuk informasi ruangan terbaru.' }}</p>
                @if ($hasRooms)
                    <a href="{{ route('rooms.index') }}" class="btn btn-outline-primary">Lihat semua ruangan</a>
                @endif
            </section>
        @else
            <ul class="directory-grid list-unstyled">
                @foreach ($rooms as $room)
                    <li>
                        @php($hasPhoto = ! empty($room['photos']))
                        <article @class([
                            'directory-card',
                            'is-restricted' => ! $room['canRequest'],
                            'has-photo' => $hasPhoto,
                        ])>
                            <div class="directory-card-photo">
                                @if ($hasPhoto)
                                    <img src="{{ $room['photos'][0] }}" alt="Foto {{ $room['name'] }}"
                                        width="800" height="450" loading="lazy" decoding="async">
                                @else
                                    {{-- Sementara: foto contoh untuk preview kartu selama menunggu foto ruangan asli --}}
                                    <img src="{{ asset('assets/ulbi/auditorium-800.webp') }}"
                                        srcset="{{ asset('assets/ulbi/auditorium-800.webp') }} 800w, {{ asset('assets/ulbi/auditorium-1600.webp') }} 1600w"
                                        sizes="(min-width: 992px) 33vw, (min-width: 576px) 50vw, 100vw"
                                        width="800" height="450" alt="" loading="lazy" decoding="async">
                                @endif
                            </div>
                            <div class="directory-card-body">
                                <div class="directory-card-top">
                                    <span class="directory-code">{{ $room['code'] }}</span>
                                    <span class="directory-status {{ $room['canRequest'] ? 'is-allowed' : 'is-restricted' }}">{{ $room['status'] }}</span>
                                </div>
                                <h3>
                                    <a class="directory-card-link" href="{{ route('rooms.show', $room['slug']) }}"
                                        aria-label="Lihat detail {{ $room['name'] }} {{ $room['code'] }}">{{ $room['name'] }}</a>
                                </h3>
                                <p class="directory-location">{{ $room['type'] }} · {{ $room['building'] ?: 'Lokasi belum tercatat' }}@if ($room['floor']) · Lantai {{ $room['floor'] }}@endif</p>
                                <div class="directory-card-facts">
                                    <dl class="directory-card-meta">
                                        <div>
                                            <dt>Kapasitas</dt>
                                            <dd>{{ $room['capacity'] > 0 ? number_format($room['capacity'], 0, ',', '.').' orang' : 'Belum tercatat' }}</dd>
                                        </div>
                                        <div>
                                            <dt>Pengelola</dt>
                                            <dd>{{ $room['manager'] ?: 'Belum tercatat' }}</dd>
                                        </div>
                                    </dl>
                                    <div class="directory-card-facilities">
                                        <span class="directory-card-facilities-label">Fasilitas</span>
                                        @if ($room['highlights'])
                                            <ul class="directory-tags list-unstyled" aria-label="Fasilitas utama">
                                                @foreach (array_slice($room['highlights'], 0, 3) as $facility)
                                                    <li>{{ $facility }}</li>
                                                @endforeach
                                                @if (count($room['highlights']) > 3)
                                                    <li>+{{ count($room['highlights']) - 3 }}</li>
                                                @endif
                                            </ul>
                                        @else
                                            <p class="directory-card-facility-empty">Fasilitas belum tercatat</p>
                                        @endif
                                    </div>
                                </div>
                                <span class="directory-card-action" aria-hidden="true">
                                    <span>Lihat detail</span>
                                    <span class="directory-card-action-icon">→</span>
                                </span>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            @if ($rooms->hasPages())
                <nav class="directory-pagination" aria-label="Halaman katalog">
                    @if ($rooms->onFirstPage())
                        <span class="directory-page-disabled">Sebelumnya</span>
                    @else
                        <a href="{{ $rooms->previousPageUrl() }}"><span aria-hidden="true">←</span> Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $rooms->currentPage() }} dari {{ $rooms->lastPage() }}</span>
                    @if ($rooms->hasMorePages())
                        <a href="{{ $rooms->nextPageUrl() }}">Berikutnya <span aria-hidden="true">→</span></a>
                    @else
                        <span class="directory-page-disabled">Berikutnya</span>
                    @endif
                </nav>
            @endif
        @endif
    </div>
@endsection
