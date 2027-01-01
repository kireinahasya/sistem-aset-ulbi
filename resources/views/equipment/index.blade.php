@extends('layouts.app')

@section('title', 'Katalog sarana tambahan | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/ulbi/equipment.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/ulbi/rooms.js') }}" defer></script>
    <script src="{{ asset('assets/ulbi/equipment.js') }}" defer></script>
@endpush

@section('content')
    <div class="container-xl room-directory equipment-directory room-catalog is-room-enter">
        @include('rooms.partials.background')
        @include('partials.page-back', ['fallback' => 'home', 'backSymbol' => '<'])

        <header class="directory-heading directory-heading-row">
            <div>
                <h1>Katalog sarana</h1>
                <p>Temukan perlengkapan kegiatan yang dikelola Sarpras. Pilih sarana untuk dipinjam bersama ruangan atau secara terpisah.</p>
            </div>
            <a class="directory-heading-link" href="{{ route('availability') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
                <span>Jadwal &amp; stok</span>
            </a>
        </header>

        <form class="directory-filters" method="get" action="{{ route('equipment.index') }}" role="search" aria-label="Filter katalog sarana">
            <div class="directory-search">
                <label for="equipment-search">Cari sarana</label>
                <input class="form-control" id="equipment-search" name="q" value="{{ $filters['q'] }}" maxlength="120"
                    placeholder="Nama atau kode sarana">
            </div>
            <div class="directory-filter-building">
                <label for="equipment-category">Kategori</label>
                <select class="form-select" id="equipment-category" name="kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $code => $label)
                        <option value="{{ $code }}" @selected($filters['kategori'] === $code)>{{ $label }}</option>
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
                        <label for="equipment-status">Status stok</label>
                        <select class="form-select" id="equipment-status" name="status">
                            <option value="">Semua status</option>
                            <option value="tersedia" @selected($filters['status'] === 'tersedia')>Ada stok</option>
                            <option value="habis" @selected($filters['status'] === 'habis')>Stok habis</option>
                        </select>
                    </div>
                    <div>
                        <label for="equipment-quantity">Stok siap pinjam minimal</label>
                        <input class="form-control" id="equipment-quantity" name="jumlah" type="number" min="1" max="100000"
                            value="{{ $filters['jumlah'] }}" placeholder="Contoh: 10">
                    </div>
                </div>
            </details>

            <div class="directory-filter-actions">
                <p class="directory-filter-note">
                    @if ($activeFilters)
                        <span class="directory-filter-note-dot" aria-hidden="true"></span>
                        {{ count($activeFilters) }} filter aktif
                    @else
                        Pilih filter lalu tekan Cari sarana.
                    @endif
                </p>
                <div class="directory-filter-buttons">
                    <button class="btn btn-primary directory-filter-submit" type="submit">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                        <span>Cari sarana</span>
                    </button>
                    <a class="directory-filter-reset" href="{{ route('equipment.index') }}">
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
                <a class="directory-clear-filters" href="{{ route('equipment.index') }}">Hapus semua filter</a>
            </section>
        @endif

        <div class="directory-results">
            <h2>{{ $equipment->total() }} sarana ditemukan</h2>
            @if ($equipment->total())
                <span>Menampilkan {{ $equipment->firstItem() }}–{{ $equipment->lastItem() }} dari {{ $equipment->total() }}</span>
            @endif
        </div>
        @if ($hasEquipment)
            <p class="directory-data-note">Jumlah siap pinjam mengikuti data inventaris yang tercatat, bukan jaminan ketersediaan pada tanggal kegiatan. Konfirmasi kepada Sarpras.</p>
        @endif

        @if ($equipment->isEmpty())
            <section class="directory-empty">
                <span class="directory-empty-icon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8.5 11h5"/>
                    </svg>
                </span>
                <h3>{{ $hasEquipment ? 'Tidak ada sarana yang cocok.' : 'Data sarana belum tersedia.' }}</h3>
                @if ($hasEquipment)
                    <p>Belum ada sarana yang sesuai dengan semua filter yang dipilih. Coba longgarkan filter berikut:</p>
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
                    <a href="{{ route('equipment.index') }}" class="btn btn-primary directory-empty-reset">Lihat semua sarana</a>
                @else
                    <p>Hubungi pengelola untuk informasi sarana terbaru.</p>
                @endif
            </section>
        @else
            <ul class="directory-grid list-unstyled">
                @foreach ($equipment as $item)
                    <li>
                        <article @class([
                            'directory-card',
                            'is-restricted' => $item['available'] <= 0,
                            'has-photo' => (bool) $item['photo'],
                        ])>
                            @include('equipment.partials.photo', ['item' => $item, 'card' => true])
                            <div class="directory-card-body">
                                <div class="directory-card-top">
                                    <span class="directory-code">{{ $item['code'] }}</span>
                                    <span class="directory-status {{ $item['available'] > 0 ? 'is-allowed' : 'is-restricted' }}">{{ $item['available'] > 0 ? 'Ada stok' : 'Stok habis' }}</span>
                                </div>
                                <h3>
                                    <a class="directory-card-link" href="{{ route('equipment.show', $item['slug']) }}"
                                        aria-label="Lihat detail {{ $item['name'] }} {{ $item['code'] }}">{{ $item['name'] }}</a>
                                </h3>
                                <p class="directory-location">{{ $item['category'] }} · {{ $item['manager'] ?: 'Pengelola belum tercatat' }}</p>
                                <div class="directory-card-facts">
                                    <dl class="directory-card-meta equipment-card-stock">
                                        <div><dt>Siap pinjam</dt><dd>{{ number_format($item['available'], 0, ',', '.') }} {{ $item['unit'] }}</dd></div>
                                        <div><dt>Total inventaris</dt><dd>{{ number_format($item['stock'], 0, ',', '.') }} {{ $item['unit'] }}</dd></div>
                                    </dl>
                                    @if ($item['contents'])
                                        <div class="directory-card-facilities">
                                            <span class="directory-card-facilities-label">Isi set</span>
                                            <ul class="directory-tags list-unstyled" aria-label="Komponen setiap set">
                                                @foreach (array_slice($item['contents'], 0, 3) as $content)
                                                    <li>{{ $content }}</li>
                                                @endforeach
                                                @if (count($item['contents']) > 3)
                                                    <li>+{{ count($item['contents']) - 3 }}</li>
                                                @endif
                                            </ul>
                                        </div>
                                    @endif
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

            {{ $equipment->onEachSide(1)->links('equipment.partials.pagination') }}
        @endif
    </div>
@endsection
