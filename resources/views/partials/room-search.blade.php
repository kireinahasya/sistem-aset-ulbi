<section class="availability-panel finder-panel home-search-panel room-finder" aria-labelledby="cari-ruangan">
    <header class="room-finder-heading">
        <h3 id="cari-ruangan" tabindex="-1">Cari ruangan</h3>
        <p class="asset-detail search-hint">{{ $useCatalog ? 'Pilih gedung jika perlu, lalu centang fasilitas yang wajib ada. Sarana tambahan bisa dipilih di formulir peminjaman.' : 'Masukkan waktu dan jumlah peserta untuk mencari ruangan yang tersedia.' }}</p>
    </header>

    @if ($formErrors->isNotEmpty())
        <div class="search-errors" id="hasil-pencarian" tabindex="-1" role="alert">
            <ul>
                @foreach (array_unique($formErrors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('home') }}#hasil-pencarian" method="get" @class([
        'room-search home-room-search room-search-method',
        'has-building-field' => $buildings !== [],
    ])>
        <input type="hidden" name="cari" value="1">

        <div class="search-fields search-fields-primary">
            <div>
                <label class="form-label" for="tanggal">Tanggal penggunaan</label>
                <input class="form-control" id="tanggal" name="tanggal" type="date"
                    value="{{ $selectedDate->toDateString() }}" min="{{ $minimumDate }}" required
                    aria-describedby="tanggal-error" @if ($formErrors->has('tanggal')) aria-invalid="true" @endif
                    @if ($firstErrorField === 'tanggal') autofocus @endif>
                <span class="auth-error" id="tanggal-error" data-error-for="tanggal">{{ $formErrors->first('tanggal') }}</span>
            </div>
            <div>
                <label class="form-label" for="jam-mulai">Jam mulai (WIB)</label>
                <input class="form-control" id="jam-mulai" name="jam_mulai" type="time"
                    min="08:00" max="17:00" value="{{ $form['jam_mulai'] }}" required
                    aria-describedby="jam-mulai-error" @if ($formErrors->has('jam_mulai')) aria-invalid="true" @endif
                    @if ($firstErrorField === 'jam_mulai') autofocus @endif>
                <span class="auth-error" id="jam-mulai-error" data-error-for="jam_mulai">{{ $formErrors->first('jam_mulai') }}</span>
            </div>
            <div>
                <label class="form-label" for="jam-selesai">Jam selesai (WIB)</label>
                <input class="form-control" id="jam-selesai" name="jam_selesai" type="time"
                    min="08:00" max="17:00" value="{{ $form['jam_selesai'] }}" required
                    aria-describedby="jam-selesai-error" @if ($formErrors->has('jam_selesai')) aria-invalid="true" @endif
                    @if ($firstErrorField === 'jam_selesai') autofocus @endif>
                <span class="auth-error" id="jam-selesai-error" data-error-for="jam_selesai">{{ $formErrors->first('jam_selesai') }}</span>
            </div>
            <div>
                <label class="form-label" for="jumlah-peserta">Jumlah peserta</label>
                <input class="form-control" id="jumlah-peserta" name="jumlah_peserta" type="number"
                    min="1" step="1" inputmode="numeric" value="{{ $form['jumlah_peserta'] }}" required
                    aria-describedby="jumlah-peserta-error" @if ($formErrors->has('jumlah_peserta')) aria-invalid="true" @endif
                    @if ($firstErrorField === 'jumlah_peserta') autofocus @endif>
                <span class="auth-error" id="jumlah-peserta-error" data-error-for="jumlah_peserta">{{ $formErrors->first('jumlah_peserta') }}</span>
            </div>
            @if ($buildings !== [])
                <div>
                    <label class="form-label" for="gedung">Gedung <span class="auth-optional">(opsional)</span></label>
                    <select id="gedung" name="gedung" class="form-select" aria-describedby="gedung-error"
                        @if ($formErrors->has('gedung')) aria-invalid="true" @endif
                        @if ($firstErrorField === 'gedung') autofocus @endif>
                        <option value="">Semua gedung</option>
                        @foreach ($buildings as $building)
                            <option value="{{ $building }}" @selected(($form['gedung'] ?? '') === $building)>{{ $building }}</option>
                        @endforeach
                    </select>
                    <span class="auth-error" id="gedung-error" data-error-for="gedung">{{ $formErrors->first('gedung') }}</span>
                </div>
            @endif
        </div>

        <details class="facility-disclosure" @if ($selectedFacilities !== [] || $firstErrorField === 'fasilitas') open @endif>
            <summary>Fasilitas yang diperlukan <span class="auth-optional">(opsional)</span></summary>
            <fieldset class="facility-fieldset" aria-describedby="fasilitas-error">
                <legend class="visually-hidden">Fasilitas yang diperlukan</legend>
                <div class="facility-options">
                    @foreach ($facilityLabels as $code => $label)
                        <label>
                            <input class="form-check-input" type="checkbox" name="fasilitas[]" value="{{ $code }}"
                                @checked(in_array($code, $selectedFacilities, true))
                                @if ($firstErrorField === 'fasilitas' && $loop->first) autofocus @endif>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <span class="auth-error" id="fasilitas-error" data-error-for="fasilitas">{{ $formErrors->first('fasilitas') ?: $formErrors->first('fasilitas.*') }}</span>
        </details>

        <div class="method-note" aria-label="Metode pencarian">
            @if ($useCatalog)
                <span>Best-Fit</span>
                <span>Prioritas untuk jadwal yang tersedia</span>
            @else
                <span>Interval conflict detection</span>
                <span>Tidak bentrok</span>
                <span>Kapasitas cukup</span>
                <span>Best-Fit</span>
            @endif
        </div>

        <button class="btn btn-primary room-search-submit" type="submit">Cari rekomendasi</button>
    </form>

    @if ($recommendations !== null)
        <section class="recommendation-results room-recommendations" aria-labelledby="hasil-pencarian" aria-live="polite">
            <h4 id="hasil-pencarian" tabindex="-1">Rekomendasi ruangan</h4>
            @if ($recommendations === [])
                <p class="asset-detail empty-state">Tidak ada ruangan yang cocok.
                    @if (isset($calendarFilters['gedung']))
                        <a class="back-link" href="{{ route('home', Arr::except($calendarFilters, 'gedung')) }}#hasil-pencarian">Cari di semua gedung</a>
                    @else
                        {{ $useCatalog ? 'Coba ganti waktu, jumlah peserta, atau fasilitas.' : 'Coba ganti jam, jumlah peserta, atau fasilitas.' }}
                    @endif
                </p>
            @else
                <p class="recommendation-summary" role="status">
                    Menampilkan <strong>{{ count($recommendations) }}</strong> dari <strong>{{ $recommendationTotal }}</strong> ruangan cocok
                </p>
                <p class="asset-detail recommendation-explanation">
                    @if ($useCatalog)
                        {{ $selectedDate->translatedFormat('j F Y') }} · {{ $form['jam_mulai'] }}–{{ $form['jam_selesai'] }} WIB · {{ $form['jumlah_peserta'] }} peserta<br>
                        Ruangan dengan jadwal yang tersedia diprioritaskan, lalu diurutkan dari sisa kursi paling sedikit. Jadwal yang belum tercatat perlu dikonfirmasi.
                    @else
                        Ruangan tersedia pada jam pilihanmu, diurutkan dari sisa kursi paling sedikit.
                    @endif
                </p>
                <ol>
                    @foreach ($recommendations as $room)
                        <li @class(['recommendation-card', 'is-best-fit' => $loop->first])>
                            <div class="recommendation-title">
                                <strong><a class="room-detail-link" href="{{ route('rooms.show', ['room' => $room['slug'], 'tanggal' => $selectedDate->toDateString()] + $bookingFields) }}">{{ $room['name'] }}</a></strong>
                                @if ($loop->first)
                                    <span class="recommendation-rank"><span aria-hidden="true">★</span> Best-Fit</span>
                                @endif
                            </div>
                            @if ($useCatalog)
                                <p class="recommendation-meta">{{ $room['building'] }} · {{ $room['code'] }} · Pengelola {{ $room['manager'] ?: 'belum tercatat' }}</p>
                            @endif
                            <div class="recommendation-badges" aria-label="Status kecocokan">
                                @if ($useCatalog && ! $room['scheduleKnown'])
                                    <span class="asset-status status-low">Jadwal perlu dikonfirmasi ke {{ $room['manager'] ?: 'pengelola' }}</span>
                                @else
                                    <span class="asset-status status-available">Tersedia pada jam pilihanmu</span>
                                @endif
                            </div>
                            <div class="recommendation-facts">
                                <div class="recommendation-fact">
                                    <span class="recommendation-fact-label">Kapasitas</span>
                                    <strong>{{ $room['capacity'] }} orang</strong>
                                    <span class="recommendation-seat {{ $room['spareSeats'] === 0 ? 'is-exact' : '' }}">{{ $room['spareSeats'] === 0 ? 'Kapasitas pas' : 'Sisa '.$room['spareSeats'].' kursi' }}</span>
                                </div>
                                <div class="recommendation-fact">
                                    <span class="recommendation-fact-label">Fasilitas</span>
                                    <span class="recommendation-facility-text">{{ implode(' · ', array_map(fn ($code) => $facilityLabels[$code], $room['facilities'])) ?: 'Fasilitas belum tercatat' }}</span>
                                </div>
                            </div>
                            @if (! empty($room['slots']))
                                <div class="recommendation-slots">
                                    <span class="asset-detail">Jam kosong {{ $selectedDate->translatedFormat('j F Y') }}</span>
                                    @include('partials.room-slots', ['slots' => $room['slots']])
                                </div>
                            @endif
                            <a class="recommendation-card-action" href="{{ route('borrowings.create', ['ruangan' => $room['slug']] + $bookingFields) }}#aset-peminjaman"
                                aria-label="Pilih ruangan dan sarana {{ $room['name'] }}">
                                <span>Pilih ruangan dan sarana</span>
                                <span class="recommendation-card-action-icon" aria-hidden="true">→</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
                <div class="recommendation-more">
                    <a class="back-link" href="{{ route('rooms.index', $catalogSearchFilters) }}">Lihat semua di katalog ruangan</a>
                </div>
            @endif
        </section>
    @endif
</section>
