@extends('layouts.app')

@section('title', 'Katalog sarana tambahan | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/ulbi/equipment.css') }}">
@endpush

@section('content')
    <div class="container-xl room-directory equipment-directory room-catalog is-room-enter">
        @include('rooms.partials.background')
        @include('partials.page-back', ['fallback' => 'home', 'backSymbol' => '<'])

        <header class="directory-heading directory-heading-row">
            <div>
                <h1>Katalog sarana</h1>
                <p>Cari perlengkapan kegiatan yang dikelola Sarpras, lalu tambahkan bersama ruangan atau pinjam secara terpisah.</p>
            </div>
            <a class="directory-heading-link" href="{{ route('availability') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>
                </svg>
                <span>Jadwal &amp; stok</span>
            </a>
        </header>

        <form class="directory-filters" method="get" action="{{ route('equipment.index') }}" role="search" aria-label="Filter katalog sarana">
            <div>
                <label for="equipment-search">Cari sarana</label>
                <input class="form-control" id="equipment-search" name="q" maxlength="120" value="{{ $filters['q'] }}" placeholder="Nama atau kode sarana">
            </div>
            <div>
                <label for="equipment-category">Kategori</label>
                <select class="form-select" id="equipment-category" name="kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $code => $label)
                        <option value="{{ $code }}" @selected($filters['kategori'] === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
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
                <input class="form-control" id="equipment-quantity" name="jumlah" type="number" min="1" max="100000" value="{{ $filters['jumlah'] }}" placeholder="Contoh: 10">
            </div>
            @php($activeEquipmentFilters = array_filter($filters, fn ($value) => $value !== ''))
            <div class="directory-filter-actions">
                <p class="directory-filter-note">
                    @if ($activeEquipmentFilters)
                        <span class="directory-filter-note-dot" aria-hidden="true"></span>
                        {{ count($activeEquipmentFilters) }} filter aktif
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
                <p>{{ $hasEquipment ? 'Ubah kata pencarian atau pilihan filter untuk melihat sarana lain.' : 'Hubungi pengelola untuk informasi sarana terbaru.' }}</p>
                @if ($hasEquipment)
                    <a href="{{ route('equipment.index') }}" class="btn btn-outline-primary">Lihat semua sarana</a>
                @endif
            </section>
        @else
            <ul class="directory-grid list-unstyled">
                @foreach ($equipment as $item)
                    <li>
                        <article @class(['directory-card', 'is-restricted' => $item['available'] <= 0])>
                            @include('equipment.partials.photo', ['item' => $item])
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
                                        <p class="equipment-set-note">Per set: {{ implode(' · ', $item['contents']) }}</p>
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
            @if ($equipment->hasPages())
                <nav class="directory-pagination" aria-label="Halaman katalog sarana">
                    @if ($equipment->onFirstPage())
                        <span class="directory-page-disabled">Sebelumnya</span>
                    @else
                        <a href="{{ $equipment->previousPageUrl() }}"><span aria-hidden="true">←</span> Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $equipment->currentPage() }} dari {{ $equipment->lastPage() }}</span>
                    @if ($equipment->hasMorePages())
                        <a href="{{ $equipment->nextPageUrl() }}">Berikutnya <span aria-hidden="true">→</span></a>
                    @else
                        <span class="directory-page-disabled">Berikutnya</span>
                    @endif
                </nav>
            @endif
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/ulbi/rooms.js') }}" defer></script>
    <script src="{{ asset('assets/ulbi/equipment.js') }}" defer></script>
@endpush
