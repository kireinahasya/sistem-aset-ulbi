@extends('layouts.app')

@section('title', $item['name'].' | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/ulbi/equipment.css') }}">
@endpush

@section('content')
    <div class="container-xl room-directory equipment-directory room-detail-page is-room-enter">
        @include('rooms.partials.background')
        @include('partials.page-back', ['fallback' => 'equipment.index', 'sources' => ['home', 'equipment.index', 'availability']])
        <nav class="directory-breadcrumb" aria-label="Navigasi katalog">
            <a href="{{ route('equipment.index') }}">Katalog sarana</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $item['name'] }}</span>
        </nav>
        <header class="directory-detail-heading">
            <div>
                <p class="directory-code">{{ $item['code'] }}</p>
                <h1>{{ $item['name'] }}</h1>
                <p>{{ $item['category'] }} · {{ $item['manager'] ? 'Dikelola '.$item['manager'] : 'Pengelola belum tercatat' }}</p>
            </div>
            <span class="directory-status {{ $item['available'] > 0 ? 'is-allowed' : 'is-restricted' }}">{{ $item['available'] > 0 ? 'Ada stok' : 'Stok habis' }}</span>
        </header>
        <div class="directory-detail-layout">
            <div class="directory-detail-main">
                <figure class="directory-gallery equipment-gallery m-0">
                    @include('equipment.partials.photo', ['item' => $item, 'eager' => true])
                    @if ($item['photo'] && $item['photo']['kind'] === 'reference')
                        <figcaption class="equipment-credit" data-equipment-credit>
                            Foto referensi, bukan dokumentasi inventaris ULBI.
                            <span><a href="{{ $item['photo']['source'] }}" target="_blank" rel="noopener noreferrer">{{ $item['photo']['title'] }}</a> · {{ $item['photo']['author'] === 'Raimond Spekking' ? '© ' : '' }}{{ $item['photo']['author'] }} · <a href="{{ $item['photo']['license_url'] }}" target="_blank" rel="noopener noreferrer">{{ $item['photo']['license'] }}</a> · Ukuran dan format disesuaikan.</span>
                        </figcaption>
                    @elseif ($item['photo'])
                        <figcaption class="equipment-credit" data-equipment-credit>Dokumentasi sarana ULBI</figcaption>
                    @endif
                </figure>
                <section class="directory-panel" aria-labelledby="equipment-inventory-heading">
                    <h2 id="equipment-inventory-heading">Rincian inventaris</h2>
                    <dl class="equipment-conditions">
                        <div><dt>Total inventaris</dt><dd>{{ number_format($item['stock'], 0, ',', '.') }} <small>{{ $item['unit'] }}</small></dd></div>
                        <div><dt>Layak pakai</dt><dd>{{ number_format($item['usable'], 0, ',', '.') }} <small>{{ $item['unit'] }}</small></dd></div>
                        <div><dt>Sedang dipinjam</dt><dd>{{ number_format($item['borrowed'], 0, ',', '.') }} <small>{{ $item['unit'] }}</small></dd></div>
                        <div><dt>Rusak</dt><dd>{{ number_format($item['damaged'], 0, ',', '.') }} <small>{{ $item['unit'] }}</small></dd></div>
                        <div><dt>Dalam perbaikan</dt><dd>{{ number_format($item['repair'], 0, ',', '.') }} <small>{{ $item['unit'] }}</small></dd></div>
                    </dl>
                    <p class="equipment-stock-hint">Unit yang sedang dipinjam termasuk dalam hitungan layak pakai; siap pinjam adalah unit layak pakai yang tersedia.</p>
                    @if ($item['contents'])
                        <h3 class="equipment-section-title">Isi setiap set</h3>
                        <ul class="directory-facility-grid list-unstyled mb-0">
                            @foreach ($item['contents'] as $content)
                                <li><span aria-hidden="true">✓</span>{{ $content }}</li>
                            @endforeach
                        </ul>
                        <p class="directory-muted mt-3 mb-0">Sarana ini dipinjam sebagai satu kesatuan, bukan per komponen.</p>
                    @endif
                    <div class="directory-schedule-links">
                        <a class="directory-panel-link" href="{{ route('availability') }}">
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
                <section class="directory-panel directory-booking-panel" aria-labelledby="equipment-info-heading">
                    <h2 id="equipment-info-heading">Informasi peminjaman</h2>
                    <dl class="directory-detail-meta">
                        <div><dt>Siap pinjam (tercatat)</dt><dd>{{ number_format($item['available'], 0, ',', '.') }} {{ $item['unit'] }}</dd></div>
                        <div><dt>Pengelola</dt><dd>{{ $item['manager'] ?: 'Belum tercatat' }}</dd></div>
                        <div><dt>Satuan peminjaman</dt><dd>{{ ucfirst($item['unit']) }}</dd></div>
                        <div><dt>Pembaruan stok</dt><dd>{{ $item['updated'] ?? 'Belum tercatat' }}</dd></div>
                    </dl>
                    <p class="directory-muted">@if ($item['unverified']) Data inventaris belum diverifikasi. @endif Stok pada tanggal penggunaan perlu dikonfirmasi kepada Sarpras.</p>
                    @if ($item['available'] > 0)
                        <form method="get" action="{{ route('borrowings.create') }}#aset-peminjaman">
                            <input type="hidden" name="sarana" value="{{ $item['slug'] }}">
                            <label class="form-label fw-semibold" for="quantity">Jumlah {{ $item['unit'] }} yang diperlukan</label>
                            <input id="quantity" class="form-control" name="jumlah_sarana" type="number" min="1" max="{{ $item['available'] }}" value="1" step="1" required>
                            <button type="submit" class="btn btn-primary directory-borrow-btn">Pilih sarana</button>
                        </form>
                        <p class="directory-muted mt-3 mb-0">Ruangan dan sarana lainnya dapat ditambahkan pada formulir yang sama.</p>
                    @else
                        <p class="directory-restriction mb-0">Sarana ini belum dapat dipilih karena stok siap pinjam tercatat habis.</p>
                    @endif
                </section>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/ulbi/rooms.js') }}" defer></script>
    <script src="{{ asset('assets/ulbi/equipment.js') }}" defer></script>
@endpush
