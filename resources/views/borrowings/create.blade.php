@extends('layouts.app')

@section('title', 'Peminjaman ruangan dan sarana | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/ulbi/borrowing.css') }}">
@endpush

@section('content')
    <div class="container-xl room-directory room-detail-page booking-page is-room-enter">
        @include('rooms.partials.background')
        @include('partials.page-back', ['fallback' => 'home', 'sources' => ['home', 'rooms.index', 'rooms.show', 'equipment.index', 'equipment.show', 'availability', 'borrowings.index']])
        <header class="directory-heading directory-heading-row">
            <div>
                <h1>Peminjaman ruangan dan sarana</h1>
                <p>Gabungkan ruangan pilihan dan sarana tambahan dalam satu pengajuan dengan jadwal penggunaan yang sama.</p>
            </div>
            @auth('mahasiswa')
                <a class="directory-heading-link" href="{{ route('borrowings.index') }}">Pengajuan saya</a>
            @endauth
        </header>

        @if ($resumed)
            <p class="auth-status" role="status">Isianmu sudah dipulihkan. Periksa data dan lampirkan surat yang diperlukan sebelum mengirim.</p>
        @endif
        @if ($errors->any())
            <div class="search-errors mb-3" role="alert">
                <strong>Pengajuan belum terkirim.</strong>
                <ul>
                    @foreach (array_unique($errors->all()) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                @auth('mahasiswa')
                    <p class="mb-0 mt-2">Jika ada lampiran, pilih ulang file PDF sebelum mengirim.</p>
                @endauth
            </div>
        @endif
        <div class="booking-layout">
            <div>
                <form id="borrowing-form" class="availability-panel booking-form" method="post"
                    action="{{ route(auth('mahasiswa')->check() ? 'borrowings.store' : 'borrowings.resume') }}"
                    data-pdf-limit="{{ $pdfLimit }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
                    <p class="search-errors" id="booking-errors" role="alert" hidden>Periksa kembali isian yang ditandai.</p>
                    <fieldset class="booking-section" id="aset-peminjaman" tabindex="-1">
                        <legend>Ruangan</legend>
                        <label class="form-label" for="ruangan">Pilihan ruangan</label>
                        <select class="form-select" id="ruangan" name="ruangan" aria-describedby="room-info error-ruangan">
                            <option value="">Tanpa ruangan</option>
                            @foreach ($rooms as $room)
                                <option value="{{ $room['slug'] }}" @selected(($initial['ruangan'] ?? '') === $room['slug'])
                                    data-manager="{{ $room['manager'] ?? '' }}" data-capacity="{{ $room['capacity'] }}" data-schedule-known="{{ ($room['scheduleKnown'] ?? true) ? 'true' : 'false' }}"
                                    data-facilities="{{ implode(' · ', array_map(fn ($code) => $facilityLabels[$code], $room['facilities'])) }}"
                                    data-details="{{ route('rooms.show', $room['slug']) }}">
                                    {{ $room['name'] }}
                                    @isset($room['code'])
                                        — {{ $room['building'] }} ({{ $room['code'] }})
                                    @endisset
                                    – {{ $room['capacity'] }} orang
                                </option>
                            @endforeach
                        </select>
                        <p class="asset-detail" id="room-info"></p>
                        <span class="auth-error" id="error-ruangan"></span>
                        <a class="back-link" id="room-details" hidden>Lihat fasilitas ruangan</a>
                    </fieldset>

                    <fieldset class="booking-section">
                        <legend>Sarana tambahan</legend>
                        <p class="asset-detail mb-2">Tambahkan perlengkapan untuk kegiatan Anda. Semua sarana akan digabungkan dalam pengajuan ini. Jumlah berdasarkan stok tercatat, bukan jaminan tersedia pada tanggal penggunaan.</p>
                        <div class="equipment-quantities" role="region" aria-label="Daftar sarana dan jumlah yang dipinjam" tabindex="0">
                            @forelse ($equipment as $item)
                                <div class="equipment-quantity">
                                    <div>
                                        <label class="form-label" for="sarana-{{ $item['slug'] }}">{{ $item['name'] }}</label>
                                        <p class="asset-detail">{{ $item['available'] }} {{ $item['unit'] }} siap pinjam (tercatat)</p>
                                        @if ($item['contents'])
                                            <p class="asset-detail">Per set: {{ implode(', ', $item['contents']) }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        <input class="form-control" id="sarana-{{ $item['slug'] }}" name="sarana[{{ $item['slug'] }}]"
                                            type="number" inputmode="numeric" min="0" max="{{ $item['available'] }}" step="1"
                                            data-equipment data-label="{{ $item['name'] }}" data-unit="{{ $item['unit'] }}"
                                            aria-describedby="error-sarana-{{ $item['slug'] }}"
                                            value="{{ $quantities[$item['slug']] ?? (($initial['sarana'] ?? '') === $item['slug'] && $item['available'] > 0 ? min($item['available'], max(1, (int) ($initial['jumlah_sarana'] ?? 1))) : 0) }}"
                                            @disabled($item['available'] === 0)>
                                        <span class="auth-error" id="error-sarana-{{ $item['slug'] }}"></span>
                                    </div>
                                </div>
                            @empty
                                <p class="asset-detail">Data sarana belum tersedia.</p>
                            @endforelse
                        </div>
                    </fieldset>

                    <fieldset class="booking-section">
                        <legend>Penanggung jawab</legend>
                        <div class="booking-fields">
                            <div>
                                <label class="form-label" for="borrower_name">Nama lengkap</label>
                                <input class="form-control" id="borrower_name" name="borrower_name" value="{{ $initial['borrower_name'] ?? '' }}" autocomplete="name" required aria-describedby="error-borrower_name">
                                <span class="auth-error" id="error-borrower_name"></span>
                            </div>
                            <div>
                                <label class="form-label" for="unit">Program studi / unit / organisasi</label>
                                <input class="form-control" id="unit" name="unit" value="{{ $initial['unit'] ?? '' }}" required aria-describedby="error-unit">
                                <span class="auth-error" id="error-unit"></span>
                            </div>
                            <div>
                                <label class="form-label" for="email">Email aktif</label>
                                <input class="form-control" id="email" name="email" value="{{ $initial['email'] ?? '' }}" type="email" autocomplete="email" required aria-describedby="error-email">
                                <span class="auth-error" id="error-email"></span>
                            </div>
                            <div>
                                <label class="form-label" for="phone">Nomor telepon</label>
                                <input class="form-control" id="phone" name="phone" value="{{ $initial['phone'] ?? '' }}" type="tel" autocomplete="tel" required aria-describedby="error-phone">
                                <span class="auth-error" id="error-phone"></span>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="booking-section">
                        <legend>Kegiatan dan waktu</legend>
                        <div class="mb-3">
                            <label class="form-label" for="event_name">Nama kegiatan</label>
                            <input class="form-control" id="event_name" name="event_name" value="{{ $initial['event_name'] ?? '' }}" required aria-describedby="error-event_name">
                            <span class="auth-error" id="error-event_name"></span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="purpose">Tujuan penggunaan</label>
                            <textarea class="form-control" id="purpose" name="purpose" rows="3" required aria-describedby="error-purpose">{{ $initial['purpose'] ?? '' }}</textarea>
                            <span class="auth-error" id="error-purpose"></span>
                        </div>
                        <div class="booking-fields">
                            <div>
                                <label class="form-label" for="tanggal">Tanggal penggunaan</label>
                                <input class="form-control" id="tanggal" name="tanggal" type="date" required
                                    value="{{ $initial['tanggal'] ?? '' }}" aria-describedby="error-tanggal">
                                <span class="auth-error" id="error-tanggal"></span>
                            </div>
                            <div id="participant-field">
                                <label class="form-label" for="jumlah_peserta">Jumlah peserta</label>
                                <input class="form-control" id="jumlah_peserta" name="jumlah_peserta" type="number"
                                    min="1" step="1" value="{{ $initial['jumlah_peserta'] ?? '' }}" aria-describedby="error-jumlah_peserta">
                                <span class="auth-error" id="error-jumlah_peserta"></span>
                            </div>
                            <div>
                                <label class="form-label" for="jam_mulai">Jam mulai (WIB)</label>
                                <input class="form-control" id="jam_mulai" name="jam_mulai" type="time" required min="08:00" max="17:00"
                                    value="{{ $initial['jam_mulai'] ?? '' }}" aria-describedby="error-jam_mulai">
                                <span class="auth-error" id="error-jam_mulai"></span>
                            </div>
                            <div>
                                <label class="form-label" for="jam_selesai">Jam selesai (WIB)</label>
                                <input class="form-control" id="jam_selesai" name="jam_selesai" type="time" required min="08:00" max="17:00"
                                    value="{{ $initial['jam_selesai'] ?? '' }}" aria-describedby="error-jam_selesai">
                                <span class="auth-error" id="error-jam_selesai"></span>
                            </div>
                        </div>
                        <p class="auth-caption">Cantumkan waktu persiapan dan pemberesan. Penggunaan tersedia pukul 08.00-17.00 WIB.</p>
                    </fieldset>

                    <fieldset class="booking-section">
                        <legend>Dokumen dan catatan</legend>
                        @auth('mahasiswa')
                            <label class="form-label" for="attachment">Surat permohonan atau izin kegiatan (opsional)</label>
                            <input class="form-control" id="attachment" name="attachment" type="file" accept=".pdf,application/pdf"
                                aria-describedby="attachment-help error-attachment">
                            <span class="auth-error" id="error-attachment"></span>
                            <div id="sarpras-field" class="mt-3" hidden>
                                <label class="form-label" for="sarpras_letter">Surat peminjaman sarana untuk Sarpras (wajib)</label>
                                <p class="asset-detail mb-2">Ruangan dikelola BAAK. Lampirkan surat tambahan untuk sarana yang kamu pilih.</p>
                                <input class="form-control" id="sarpras_letter" name="sarpras_letter" type="file" accept=".pdf,application/pdf"
                                    aria-describedby="attachment-help error-sarpras_letter" disabled>
                                <span class="auth-error" id="error-sarpras_letter"></span>
                            </div>
                            <p class="auth-caption" id="attachment-help">Gunakan PDF, maksimal {{ round($pdfLimit / 1048576, 1) }} MB per file.</p>
                        @else
                            <p class="asset-detail">Lampiran dapat ditambahkan setelah masuk. Isianmu akan disimpan sementara selama proses masuk.</p>
                            <p id="guest-letter-note" class="asset-detail" hidden>Siapkan surat tambahan untuk Sarpras karena ruangannya dikelola BAAK.</p>
                        @endauth
                        <label class="form-label mt-3" for="notes">Catatan tambahan (opsional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3">{{ $initial['notes'] ?? '' }}</textarea>
                    </fieldset>

                    <button class="btn btn-primary booking-button" type="submit" disabled>Periksa pengajuan</button>
                    <noscript><p class="search-errors">Aktifkan JavaScript agar formulir dapat diperiksa.</p></noscript>
                </form>

                <section class="availability-panel booking-form" id="booking-review" aria-labelledby="review-title" tabindex="-1" hidden>
                    <h2 id="review-title">Ringkasan pengajuan</h2>
                    <p class="asset-detail">Ruangan dan seluruh sarana di bawah ini tercakup dalam satu pengajuan dengan jadwal yang sama.</p>
                    <dl class="review-values" id="review-values"></dl>
                    <p class="booking-review-notice">
                        @auth('mahasiswa')
                            Pengelola akan memeriksa pengajuanmu. Ruangan dan sarana baru dialokasikan setelah disetujui.
                        @else
                            Masuk untuk menambahkan lampiran dan mengirim pengajuan. Semua isian akan ditampilkan kembali.
                        @endauth
                    </p>
                    <div class="booking-actions">
                        <button class="btn btn-outline-primary booking-button" type="button" id="edit-booking">Ubah isian</button>
                        <button class="btn btn-primary booking-button" type="submit" form="borrowing-form" id="send-booking">
                            {{ auth('mahasiswa')->check() ? 'Kirim pengajuan' : 'Masuk untuk melanjutkan' }}
                        </button>
                    </div>
                </section>
            </div>

            <aside class="booking-help" aria-label="Informasi peminjaman">
                <h2>Sebelum mengajukan</h2>
                <ul>
                    <li>Sesuaikan kapasitas ruang dengan jumlah peserta.</li>
                    <li>Fasilitas bawaan mengikuti ruangan yang dipilih.</li>
                    <li>Tambahkan sarana sesuai jumlah yang diperlukan.</li>
                    <li>Pengajuan diperiksa oleh BAAK, Sarpras, atau keduanya sesuai aset yang dipilih.</li>
                </ul>
                <div class="booking-links">
                    <a href="{{ route('availability') }}">Jadwal &amp; stok <span aria-hidden="true">→</span></a>
                    <a href="{{ route('rooms.index') }}">Lihat katalog ruangan <span aria-hidden="true">→</span></a>
                    <a href="{{ route('equipment.index') }}">Lihat katalog sarana <span aria-hidden="true">→</span></a>
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script id="borrowing-data" type="application/json">@json($availability)</script>
    <script src="{{ asset('assets/ulbi/borrowing.js') }}" defer></script>
@endpush
