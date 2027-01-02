@extends('layouts.app')

@section('title', 'Katalog ruangan | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/ulbi/rooms.js') }}" defer></script>
@endpush

@section('content')
    <div class="container-xl room-directory room-catalog is-room-enter">
        @include('rooms.partials.background')
        @include('partials.page-back', ['fallback' => 'home', 'backSymbol' => '<'])

        <header class="directory-heading directory-heading-row">
            <div>
                <h1>Katalog ruangan</h1>
                <p>Temukan ruang kegiatan dan ruang perkuliahan berdasarkan lokasi, kapasitas, serta fasilitas bawaan. Status peminjaman berbeda dari ketersediaan jadwal.</p>
            </div>
            <a class="directory-heading-link" href="{{ route('availability') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
                <span>Jadwal &amp; stok</span>
            </a>
        </header>

        <form class="directory-filters" method="get" action="{{ route('rooms.index') }}" role="search" aria-label="Filter katalog ruangan">
            <div class="directory-search">
                <label for="room-search">Cari ruangan</label>
                <input class="form-control" id="room-search" name="q" value="{{ $filters['q'] }}" maxlength="150"
                    placeholder="Nama, kode, atau gedung">
            </div>
            <div class="directory-filter-building">
                <label for="room-building">Gedung</label>
                <select class="form-select" id="room-building" name="gedung">
                    <option value="">Semua gedung</option>
                    @foreach ($buildings as $building)
                        <option value="{{ $building }}" @selected($filters['gedung'] === $building)>{{ $building }}</option>
                    @endforeach
                </select>
            </div>

            <details class="directory-more-filters" data-room-more-filters
                data-has-active="{{ $secondaryFilterCount > 0 ? 'true' : 'false' }}" @if ($secondaryFilterCount > 0) open @endif>
                <summary class="directory-more-toggle">
                    <span class="directory-more-toggle-label">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>
                        </svg>
                        <span>Filter lainnya</span>
                    </span>
                    @if ($secondaryFilterCount > 0)
                        <span class="directory-more-count">{{ $secondaryFilterCount }} aktif</span>
                    @endif
                    <span class="directory-more-chevron" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </span>
                </summary>
                <div class="directory-more-fields">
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
                </div>
            </details>

            <div class="directory-filter-actions">
                <p class="directory-filter-note">
                    @if ($activeFilters)
                        <span class="directory-filter-note-dot" aria-hidden="true"></span>
                        {{ count($activeFilters) }} filter aktif
                    @else
                        Pilih filter lalu tekan Cari ruangan.
                    @endif
                </p>
                <div class="directory-filter-buttons">
                    <button class="btn btn-primary directory-filter-submit" type="submit">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                        <span>Cari ruangan</span>
                    </button>
                    <a class="directory-filter-reset" href="{{ route('rooms.index') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>
                        </svg>
                        <span>Reset</span>
                    </a>
                </div>
            </div>
        </form>

        @if ($activeFilters)
            <section class="directory-active-filters" aria-label="Filter aktif">
                <span class="directory-active-label">
                    <span class="directory-active-dot" aria-hidden="true"></span>
                    Filter aktif
                </span>
                <ul class="directory-filter-chips list-unstyled">
                    @foreach ($activeFilters as $filter)
                        <li>
                            <span class="directory-filter-chip">
                                <span class="directory-filter-chip-text"><span class="directory-filter-chip-key">{{ $filter['label'] }}:</span> {{ $filter['value'] }}</span>
                                <a class="directory-filter-chip-remove" href="{{ $filter['removeUrl'] }}"
                                    aria-label="Hapus filter {{ $filter['label'] }} {{ $filter['value'] }}"><span aria-hidden="true">&times;</span></a>
                            </span>
                        </li>
                    @endforeach
                </ul>
                <a class="directory-clear-filters" href="{{ route('rooms.index') }}">Hapus semua filter</a>
            </section>
        @endif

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
                <span class="directory-empty-icon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8.5 11h5"/>
                    </svg>
                </span>
                <h3>{{ $hasRooms ? 'Tidak ada ruangan yang cocok.' : 'Data ruangan belum tersedia.' }}</h3>
                @if ($hasRooms)
                    <p>Belum ada ruangan yang sesuai dengan semua filter yang dipilih. Coba longgarkan filter berikut:</p>
                    @if ($emptySuggestions)
                        <ul class="directory-empty-suggestions list-unstyled" aria-label="Saran untuk melonggarkan filter">
                            @foreach ($emptySuggestions as $suggestion)
                                <li>
                                    <a class="directory-empty-suggestion" href="{{ $suggestion['url'] }}">
                                        <span class="directory-empty-suggestion-icon" aria-hidden="true">&times;</span>
                                        <span>{{ $suggestion['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <a href="{{ route('rooms.index') }}" class="btn btn-primary directory-empty-reset">Hapus semua filter</a>
                @else
                    <p>Hubungi pengelola untuk informasi ruangan terbaru.</p>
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
                                    <span class="directory-status {{ ($room['legacy'] ?? false) ? 'is-neutral' : ($room['canRequest'] ? 'is-allowed' : 'is-restricted') }}">{{ $room['status'] }}</span>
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
                        <span class="directory-page-nav directory-page-prev directory-page-disabled" aria-disabled="true">
                            <span aria-hidden="true">←</span><span class="directory-page-nav-label">Sebelumnya</span>
                        </span>
                    @else
                        <a class="directory-page-nav directory-page-prev" href="{{ $rooms->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                            <span aria-hidden="true">←</span><span class="directory-page-nav-label">Sebelumnya</span>
                        </a>
                    @endif
                    <span class="directory-page-summary">Halaman {{ $rooms->currentPage() }} dari {{ $rooms->lastPage() }}</span>
                    <ol class="directory-page-list list-unstyled">
                        @foreach ($pageItems as $item)
                            <li>
                                @if ($item === null)
                                    <span class="directory-page-gap" aria-hidden="true">…</span>
                                @elseif ($item === $rooms->currentPage())
                                    <span class="directory-page-number is-current" aria-current="page">{{ $item }}</span>
                                @else
                                    <a class="directory-page-number" href="{{ $rooms->url($item) }}" aria-label="Halaman {{ $item }}">{{ $item }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                    @if ($rooms->hasMorePages())
                        <a class="directory-page-nav directory-page-next" href="{{ $rooms->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                            <span class="directory-page-nav-label">Berikutnya</span><span aria-hidden="true">→</span>
                        </a>
                    @else
                        <span class="directory-page-nav directory-page-next directory-page-disabled" aria-disabled="true">
                            <span class="directory-page-nav-label">Berikutnya</span><span aria-hidden="true">→</span>
                        </span>
                    @endif
                </nav>
            @endif
        @endif
    </div>
@endsection
