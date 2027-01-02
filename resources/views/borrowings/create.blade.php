@extends('layouts.app')

@section('title', 'Peminjaman ruangan dan sarana | Sistem Aset ULBI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/ulbi/rooms.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/ulbi/borrowing.css') }}">
@endpush

@section('content')
    <div class="container-xl room-directory room-detail-page booking-page is-room-enter">
        @include('rooms.partials.background')
        @include('partials.page-back', ['fallback' => 'home', 'backSymbol' => '<', 'backLabel' => 'Kembali', 'sources' => ['home', 'rooms.index', 'rooms.show', 'equipment.index', 'equipment.show', 'availability', 'borrowings.index']])
        <header class="directory-heading directory-heading-row">
            <div>
                <h1>Peminjaman ruangan dan sarana</h1>
                <p>Gabungkan ruangan pilihan dan sarana tambahan dalam satu pengajuan dengan jadwal penggunaan yang sama.</p>
            </div>
            @auth('mahasiswa')
                <a class="directory-heading-link" href="{{ route('borrowings.index') }}">Pengajuan saya</a>
            @endauth
        </header>

        @guest('mahasiswa')
            <p class="auth-status auth-status-warning booking-guest-notice" id="booking-guest-notice">
                Kamu belum masuk. Kamu bisa mengisi formulir dan memeriksa ringkasan sekarang. Saat menekan Masuk untuk melanjutkan, isian disimpan sementara lalu ditampilkan kembali setelah kamu masuk. Lampiran ditambahkan setelah masuk.
            </p>
        @endguest

        @if ($resumed)
            <p class="auth-status" role="status">Isianmu sudah dipulihkan. Periksa data dan lampirkan surat yang diperlukan sebelum mengirim.</p>
        @endif
        @if ($errors->any())
            <div class="search-errors mb-3" id="booking-server-errors" role="alert">
                <strong>Pengajuan belum terkirim.</strong>
                <ul>
                    @foreach ($errors->getBag('default')->messages() as $field => $messages)
                        @php
                            $target = in_array($field, ['ruangan', 'borrower_name', 'unit', 'email', 'phone', 'event_name', 'purpose', 'tanggal', 'jumlah_peserta', 'jam_mulai', 'jam_selesai', 'attachment', 'sarpras_letter', 'notes'], true)
                                ? $field
                                : (str_starts_with($field, 'sarana.') ? 'sarana-'.substr($field, 7) : null);
                        @endphp
                        @foreach (array_unique($messages) as $message)
                            <li>
                                @if ($target)
                                    <a href="#{{ $target }}">{{ $message }}</a>
                                @else
                                    {{ $message }}
                                @endif
                            </li>
                        @endforeach
                    @endforeach
                </ul>
                @auth('mahasiswa')
                    <p class="mb-0 mt-2">Jika ada lampiran, pilih ulang file PDF sebelum mengirim.</p>
                @endauth
            </div>
        @endif
        <div class="booking-layout">
            <aside class="booking-help" aria-label="Informasi peminjaman">
                <details class="booking-help-details" data-booking-help open>
                    <summary>
                        <h2>Sebelum mengajukan</h2>
                    </summary>
                    <div class="booking-help-content">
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
                    </div>
                </details>
            </aside>

            <div class="booking-main">
                <form id="borrowing-form" class="availability-panel booking-form" method="post"
                    action="{{ route(auth('mahasiswa')->check() ? 'borrowings.store' : 'borrowings.resume') }}"
                    data-pdf-limit="{{ $pdfLimit }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
                    <p class="search-errors" id="booking-errors" role="alert" hidden>Periksa kembali isian yang ditandai.</p>
                    <fieldset class="booking-section" id="aset-peminjaman" tabindex="-1">
                        <legend>Ruangan</legend>
                        <label class="form-label" for="ruangan">Pilihan ruangan</label>
                        <select @class(['form-select', 'is-invalid' => $errors->has('ruangan')]) id="ruangan" name="ruangan" aria-describedby="room-info error-ruangan" @if ($errors->has('ruangan')) aria-invalid="true" @endif>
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
                        <span class="auth-error" id="error-ruangan">@error('ruangan'){{ $message }}@enderror</span>
                        <a class="back-link" id="room-details" hidden>Lihat fasilitas ruangan</a>
                    </fieldset>

                    <fieldset class="booking-section">
                        <legend>Sarana tambahan</legend>
                        <p class="asset-detail mb-2">Tambahkan perlengkapan untuk kegiatan Anda. Semua sarana akan digabungkan dalam pengajuan ini. Jumlah berdasarkan stok tercatat; ketersediaan akan dicek ulang saat kamu memeriksa pengajuan.</p>
                        @if ($equipment)
                            <div class="equipment-tools">
                                <div class="equipment-search">
                                    <label class="form-label" for="equipment-search">Cari sarana</label>
                                    <input class="form-control" id="equipment-search" type="search" maxlength="120" placeholder="Nama atau isi set" autocomplete="off" aria-controls="equipment-list">
                                </div>
                                <p class="auth-caption equipment-search-status" id="equipment-search-status" role="status" aria-live="polite"></p>
                                <p class="equipment-selection-summary" id="equipment-selection-summary">Belum ada sarana dipilih.</p>
                            </div>
                        @endif
                        <div class="equipment-quantities" id="equipment-list" role="region" aria-label="Daftar sarana dan jumlah yang dipinjam" tabindex="0">
                            @forelse ($equipment as $item)
                                @php($saranaError = 'sarana.'.$item['slug'])
                                <div class="equipment-quantity" data-equipment-row data-search="{{ trim($item['name'].' '.implode(' ', $item['contents'])) }}">
                                    <div>
                                        <label class="form-label" for="sarana-{{ $item['slug'] }}">{{ $item['name'] }}</label>
                                        <p class="asset-detail">{{ $item['available'] }} {{ $item['unit'] }} siap pinjam (tercatat)</p>
                                        @if ($item['contents'])
                                            <p class="asset-detail">Per set: {{ implode(', ', $item['contents']) }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        <input @class(['form-control', 'is-invalid' => $errors->has($saranaError)]) id="sarana-{{ $item['slug'] }}" name="sarana[{{ $item['slug'] }}]"
                                            type="number" inputmode="numeric" min="0" max="{{ $item['available'] }}" step="1"
                                            data-equipment data-slug="{{ $item['slug'] }}" data-label="{{ $item['name'] }}" data-unit="{{ $item['unit'] }}"
                                            aria-describedby="error-sarana-{{ $item['slug'] }}"
                                            @if ($errors->has($saranaError)) aria-invalid="true" @endif
                                            value="{{ $quantities[$item['slug']] ?? (($initial['sarana'] ?? '') === $item['slug'] && $item['available'] > 0 ? min($item['available'], max(1, (int) ($initial['jumlah_sarana'] ?? 1))) : 0) }}"
                                            @disabled($item['available'] === 0)>
                                        <span class="auth-error" id="error-sarana-{{ $item['slug'] }}">@error($saranaError){{ $message }}@enderror</span>
                                    </div>
                                </div>
                            @empty
                                <p class="asset-detail">Data sarana belum tersedia.</p>
                            @endforelse
                            @if ($equipment)
                                <p class="asset-detail equipment-search-empty" id="equipment-search-empty" hidden>Belum ada sarana yang cocok dengan pencarian.</p>
                            @endif
                        </div>
                    </fieldset>

                    <fieldset class="booking-section">
                        <legend>Penanggung jawab</legend>
                        <div class="booking-fields">
                            <div>
                                <label class="form-label" for="borrower_name">Nama lengkap</label>
                                <input @class(['form-control', 'is-invalid' => $errors->has('borrower_name')]) id="borrower_name" name="borrower_name" value="{{ $initial['borrower_name'] ?? '' }}" autocomplete="name" maxlength="255" required aria-describedby="error-borrower_name" @if ($errors->has('borrower_name')) aria-invalid="true" @endif>
                                <span class="auth-error" id="error-borrower_name">@error('borrower_name'){{ $message }}@enderror</span>
                            </div>
                            <div>
                                <label class="form-label" for="unit">Program studi / unit / organisasi</label>
                                <input @class(['form-control', 'is-invalid' => $errors->has('unit')]) id="unit" name="unit" value="{{ $initial['unit'] ?? '' }}" maxlength="255" required aria-describedby="error-unit" @if ($errors->has('unit')) aria-invalid="true" @endif>
                                <span class="auth-error" id="error-unit">@error('unit'){{ $message }}@enderror</span>
                            </div>
                            <div>
                                <label class="form-label" for="email">Email aktif</label>
                                <input @class(['form-control', 'is-invalid' => $errors->has('email')]) id="email" name="email" value="{{ $initial['email'] ?? '' }}" type="email" autocomplete="email" maxlength="255" required aria-describedby="error-email" @if ($errors->has('email')) aria-invalid="true" @endif>
                                <span class="auth-error" id="error-email">@error('email'){{ $message }}@enderror</span>
                            </div>
                            <div>
                                <label class="form-label" for="phone">Nomor telepon</label>
                                <input @class(['form-control', 'is-invalid' => $errors->has('phone')]) id="phone" name="phone" value="{{ $initial['phone'] ?? '' }}" type="tel" autocomplete="tel" maxlength="30" placeholder="0812-3456-7890" required aria-describedby="phone-help error-phone" @if ($errors->has('phone')) aria-invalid="true" @endif>
                                <p class="auth-caption" id="phone-help">Gunakan angka; boleh spasi, tanda hubung, tanda kurung, atau awalan +.</p>
                                <span class="auth-error" id="error-phone">@error('phone'){{ $message }}@enderror</span>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="booking-section">
                        <legend>Kegiatan dan waktu</legend>
                        <div class="mb-3">
                            <label class="form-label" for="event_name">Nama kegiatan</label>
                            <input @class(['form-control', 'is-invalid' => $errors->has('event_name')]) id="event_name" name="event_name" value="{{ $initial['event_name'] ?? '' }}" maxlength="255" required aria-describedby="error-event_name" @if ($errors->has('event_name')) aria-invalid="true" @endif>
                            <span class="auth-error" id="error-event_name">@error('event_name'){{ $message }}@enderror</span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="purpose">Tujuan penggunaan</label>
                            <textarea @class(['form-control', 'is-invalid' => $errors->has('purpose')]) id="purpose" name="purpose" rows="3" maxlength="5000" required aria-describedby="error-purpose" @if ($errors->has('purpose')) aria-invalid="true" @endif>{{ $initial['purpose'] ?? '' }}</textarea>
                            <span class="auth-error" id="error-purpose">@error('purpose'){{ $message }}@enderror</span>
                        </div>
                        <div class="booking-fields">
                            <div>
                                <label class="form-label" for="tanggal">Tanggal penggunaan</label>
                                <input @class(['form-control', 'is-invalid' => $errors->has('tanggal')]) id="tanggal" name="tanggal" type="date" required min="{{ $today }}"
                                    value="{{ $initial['tanggal'] ?? '' }}" aria-describedby="error-tanggal" @if ($errors->has('tanggal')) aria-invalid="true" @endif>
                                <span class="auth-error" id="error-tanggal">@error('tanggal'){{ $message }}@enderror</span>
                            </div>
                            <div id="participant-field">
                                <label class="form-label" for="jumlah_peserta">Jumlah peserta</label>
                                <input @class(['form-control', 'is-invalid' => $errors->has('jumlah_peserta')]) id="jumlah_peserta" name="jumlah_peserta" type="number"
                                    min="1" step="1" max="65535" value="{{ $initial['jumlah_peserta'] ?? '' }}" aria-describedby="error-jumlah_peserta" @if ($errors->has('jumlah_peserta')) aria-invalid="true" @endif>
                                <span class="auth-error" id="error-jumlah_peserta">@error('jumlah_peserta'){{ $message }}@enderror</span>
                            </div>
                            <div>
                                <label class="form-label" for="jam_mulai">Jam mulai (WIB)</label>
                                <input @class(['form-control', 'is-invalid' => $errors->has('jam_mulai')]) id="jam_mulai" name="jam_mulai" type="time" required min="08:00" max="17:00"
                                    value="{{ $initial['jam_mulai'] ?? '' }}" aria-describedby="error-jam_mulai" @if ($errors->has('jam_mulai')) aria-invalid="true" @endif>
                                <span class="auth-error" id="error-jam_mulai">@error('jam_mulai'){{ $message }}@enderror</span>
                            </div>
                            <div>
                                <label class="form-label" for="jam_selesai">Jam selesai (WIB)</label>
                                <input @class(['form-control', 'is-invalid' => $errors->has('jam_selesai')]) id="jam_selesai" name="jam_selesai" type="time" required min="08:00" max="17:00"
                                    value="{{ $initial['jam_selesai'] ?? '' }}" aria-describedby="error-jam_selesai" @if ($errors->has('jam_selesai')) aria-invalid="true" @endif>
                                <span class="auth-error" id="error-jam_selesai">@error('jam_selesai'){{ $message }}@enderror</span>
                            </div>
                        </div>
                        <p class="auth-caption">Cantumkan waktu persiapan dan pemberesan. Penggunaan tersedia pukul 08.00-17.00 WIB.</p>
                    </fieldset>

                    <fieldset class="booking-section">
                        <legend>Dokumen dan catatan</legend>
                        @auth('mahasiswa')
                            <label class="form-label" for="attachment">Surat permohonan atau izin kegiatan (opsional)</label>
                            <input @class(['form-control', 'is-invalid' => $errors->has('attachment')]) id="attachment" name="attachment" type="file" accept=".pdf,application/pdf"
                                aria-describedby="attachment-help error-attachment" @if ($errors->has('attachment')) aria-invalid="true" @endif>
                            <span class="auth-error" id="error-attachment">@error('attachment'){{ $message }}@enderror</span>
                            <div id="sarpras-field" class="mt-3" hidden>
                                <label class="form-label" for="sarpras_letter">Surat peminjaman sarana untuk Sarpras (wajib)</label>
                                <p class="asset-detail mb-2">Ruangan dikelola BAAK. Lampirkan surat tambahan untuk sarana yang kamu pilih.</p>
                                <input @class(['form-control', 'is-invalid' => $errors->has('sarpras_letter')]) id="sarpras_letter" name="sarpras_letter" type="file" accept=".pdf,application/pdf"
                                    aria-describedby="attachment-help error-sarpras_letter" disabled @if ($errors->has('sarpras_letter')) aria-invalid="true" @endif>
                                <span class="auth-error" id="error-sarpras_letter">@error('sarpras_letter'){{ $message }}@enderror</span>
                            </div>
                            <p class="auth-caption" id="attachment-help">Gunakan PDF, maksimal {{ round($pdfLimit / 1048576, 1) }} MB per file.</p>
                        @else
                            <p class="asset-detail">Lampiran dapat ditambahkan setelah masuk. Isianmu akan disimpan sementara selama proses masuk.</p>
                            <p id="guest-letter-note" class="asset-detail" hidden>Siapkan surat tambahan untuk Sarpras karena ruangannya dikelola BAAK. Surat dilampirkan setelah masuk.</p>
                        @endauth
                        <label class="form-label mt-3" for="notes">Catatan tambahan (opsional)</label>
                        <textarea @class(['form-control', 'is-invalid' => $errors->has('notes')]) id="notes" name="notes" rows="3" maxlength="2000" aria-describedby="error-notes" @if ($errors->has('notes')) aria-invalid="true" @endif>{{ $initial['notes'] ?? '' }}</textarea>
                        <span class="auth-error" id="error-notes">@error('notes'){{ $message }}@enderror</span>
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
        </div>
    </div>
@endsection

@push('scripts')
    <script id="borrowing-data" type="application/json">@json($availability)</script>
    <script src="{{ asset('assets/ulbi/borrowing.js') }}" defer></script>
@endpush
