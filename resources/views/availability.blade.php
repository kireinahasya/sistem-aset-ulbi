@extends('layouts.app')

@section('title', 'Jadwal dan stok | Sistem Aset ULBI')

@section('content')
    <div class="container-xl availability-page">
        <a class="back-link" href="{{ route('home') }}">Kembali ke beranda</a>

        <header class="availability-heading availability-page-heading">
            <h1>Jadwal dan stok</h1>
        </header>

        @isset($inventory)
            <div class="row g-4">
                <div class="col-lg-5">
                    <section class="availability-panel" aria-labelledby="judul-jadwal">
                        <h2 class="panel-heading" id="judul-jadwal">Jadwal ruangan</h2>
                        <div class="asset-entry">
                            <p>Jadwal ruangan belum tercatat. Konfirmasikan tanggal dan jam kegiatan kepada pengelola yang tertera di detail ruangan.</p>
                            <a class="back-link" href="{{ route('home') }}#cari-ruangan">Cari ruangan yang sesuai</a>
                        </div>
                    </section>
                </div>
                <div class="col-lg-7">
                    <section class="availability-panel" aria-labelledby="judul-stok">
                        <h2 class="panel-heading" id="judul-stok">Stok sarana siap pinjam</h2>
                        <p class="asset-entry asset-detail">Jumlah sesuai catatan inventaris. Ketersediaan pada hari kegiatan perlu dikonfirmasi ke Sarpras.</p>
                        @forelse ($inventory as $item)
                            <div class="asset-entry d-flex align-items-center justify-content-between gap-3">
                                <a class="room-detail-link" href="{{ route('equipment.show', $item['slug']) }}">{{ $item['name'] }}</a>
                                <strong class="text-nowrap">{{ $item['available'] }} {{ $item['unit'] }}</strong>
                            </div>
                        @empty
                            <p class="asset-entry">Data stok belum tersedia.</p>
                        @endforelse
                    </section>
                </div>
            </div>
        @else
            @include('partials.availability-panels', ['panelHeadingLevel' => 2])
        @endisset
    </div>
@endsection
