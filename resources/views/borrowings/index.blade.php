@extends('layouts.app')

@section('title', 'Pengajuan saya | Sistem Aset ULBI')

@section('content')
    <div class="container-xl availability-page requests-page">
        @include('partials.page-back', ['fallback' => 'home'])
        <header class="availability-heading availability-page-heading">
            <h1>Pengajuan saya</h1>
            <a class="btn btn-primary" href="{{ route('borrowings.create') }}">Ajukan peminjaman</a>
        </header>
        <section class="availability-panel" aria-label="Daftar pengajuan">
            @forelse ($borrowings as $borrowing)
                <article class="request-row">
                    <div>
                        <span class="request-reference">{{ $borrowing->number() }}</span>
                        <h2 class="asset-name">
                            <a class="room-detail-link" href="{{ route('borrowings.show', $borrowing) }}">{{ $borrowing->event_name }}</a>
                        </h2>
                        <p class="asset-detail">
                            {{ $borrowing->tanggal->locale('id')->translatedFormat('j F Y') }} ·
                            {{ substr($borrowing->jam_mulai, 0, 5) }}–{{ substr($borrowing->jam_selesai, 0, 5) }} WIB
                        </p>
                        <p class="asset-detail">
                            {{ $borrowing->room?->nama_ruangan ?? 'Tanpa ruangan' }}
                            @if ($borrowing->equipment->isNotEmpty())
                                · {{ $borrowing->equipment->count() }} jenis sarana
                            @endif
                        </p>
                    </div>
                    <div class="request-state">
                        <span class="asset-status status-low">{{ $borrowing->statusLabel() }}</span>
                        <span class="asset-detail">{{ $borrowing->reviewers() }}</span>
                    </div>
                </article>
            @empty
                <div class="booking-form">
                    <h2>Belum ada pengajuan</h2>
                    <p class="mb-0">Pengajuan ruangan dan sarana yang kamu kirim akan muncul di sini.</p>
                </div>
            @endforelse
        </section>
        @if ($borrowings->hasPages())
            <nav aria-label="Halaman pengajuan" class="d-flex gap-4 align-items-center justify-content-center mt-3">
                @if ($borrowings->previousPageUrl())
                    <a class="back-link" href="{{ $borrowings->previousPageUrl() }}">Sebelumnya</a>
                @endif
                <span>{{ $borrowings->currentPage() }} / {{ $borrowings->lastPage() }}</span>
                @if ($borrowings->nextPageUrl())
                    <a class="back-link" href="{{ $borrowings->nextPageUrl() }}">Berikutnya</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
