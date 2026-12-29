@extends('layouts.app')

@section('title', 'Pengajuan '.$borrowing->number().' | Sistem Aset ULBI')

@section('content')
    <div class="container-xl availability-page requests-page">
        <a href="{{ route('borrowings.index') }}" class="back-link">← Pengajuan saya</a>
        @if (session('submitted'))
            <p class="request-confirmation" role="status">Pengajuan berhasil dikirim. Simpan nomor {{ $borrowing->number() }} untuk memantau statusnya.</p>
        @endif
        <header class="request-header">
            <span class="request-reference">Pengajuan {{ $borrowing->number() }}</span>
            <h1>{{ $borrowing->event_name }}</h1>
            <p class="mb-0">
                {{ $borrowing->tanggal->locale('id')->translatedFormat('l, j F Y') }} ·
                {{ substr($borrowing->jam_mulai, 0, 5) }}–{{ substr($borrowing->jam_selesai, 0, 5) }} WIB
            </p>
        </header>

        <div class="request-layout">
            <section class="availability-panel booking-form request-assets" aria-labelledby="request-assets">
                <h2 id="request-assets">Ruangan dan sarana</h2>
                @if ($borrowing->room)
                    <div class="request-room">
                        <strong>{{ $borrowing->room->nama_ruangan }}</strong>
                        <p class="asset-detail">{{ $borrowing->room->gedung }} · {{ $borrowing->room->kode_ruangan }}</p>
                        <p class="asset-detail">{{ $borrowing->jumlah_peserta }} peserta</p>
                    </div>
                @else
                    <p class="asset-detail mb-3">Peminjaman sarana tanpa ruangan</p>
                @endif
                @if ($borrowing->equipment->isNotEmpty())
                    <ul class="list-unstyled mb-0" aria-label="Daftar sarana">
                        @foreach ($borrowing->equipment as $item)
                            <li class="request-item">
                                <span>{{ $item->nama_logistik }}</span>
                                <strong>{{ $item->pivot->jumlah }} {{ $item->satuan }}</strong>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="asset-detail">Tanpa sarana tambahan</p>
                @endif
                <dl class="review-values mb-0">
                    <dt>Tujuan penggunaan</dt>
                    <dd>{{ $borrowing->purpose }}</dd>
                    @if ($borrowing->notes)
                        <dt>Catatan</dt>
                        <dd>{{ $borrowing->notes }}</dd>
                    @endif
                    <dt>Penanggung jawab</dt>
                    <dd>{{ $borrowing->borrower_name }} · {{ $borrowing->unit }}</dd>
                    <dd>{{ $borrowing->email }} · {{ $borrowing->phone }}</dd>
                </dl>
            </section>

            <aside class="request-side">
                <section class="availability-panel booking-form request-summary" aria-labelledby="request-status">
                    <h2 id="request-status">Status pengajuan</h2>
                    <span class="asset-status status-low">{{ $borrowing->statusLabel() }}</span>
                    <dl class="review-values my-3">
                        <dt>Pengelola</dt>
                        <dd>{{ $borrowing->reviewers() }}</dd>
                        <dt>Dikirim pada</dt>
                        <dd>{{ $borrowing->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB</dd>
                    </dl>
                    @if ($borrowing->status === 'menunggu')
                        <p class="asset-detail">Tunggu persetujuan pengelola sebelum menggunakan aset.</p>
                    @endif
                </section>
                <section class="availability-panel booking-form" aria-labelledby="request-documents">
                    <h2 id="request-documents">Dokumen</h2>
                    @if ($borrowing->attachment_path)
                        <a class="back-link" href="{{ route('borrowings.download', [$borrowing, 'permohonan']) }}">Unduh surat permohonan (PDF)</a>
                    @endif
                    @if ($borrowing->sarpras_letter_path)
                        <a class="back-link" href="{{ route('borrowings.download', [$borrowing, 'sarpras']) }}">Unduh surat Sarpras (PDF)</a>
                    @endif
                    @if (! $borrowing->attachment_path && ! $borrowing->sarpras_letter_path)
                        <p class="asset-detail">Tidak ada lampiran.</p>
                    @endif
                </section>
            </aside>
        </div>
    </div>
@endsection
