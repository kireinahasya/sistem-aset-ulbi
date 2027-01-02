<?php

namespace Tests\Feature;

use App\Models\Borrowing;
use App\Models\Equipment;
use App\Models\Mahasiswa;
use App\Models\Room;
use App\Models\RoomSchedule;
use App\Services\DatasetImporter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BorrowingSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function student(string $npm = '613239001'): Mahasiswa
    {
        return Mahasiswa::create([
            'npm' => $npm,
            'nama_mahasiswa' => 'Mahasiswa Uji',
            'email' => $npm.'@example.invalid',
            'program_studi' => 'D3 Teknik Informatika',
            'password' => 'sandi-uji-123',
        ]);
    }

    private function prepareCatalog(): Room
    {
        $this->travelTo(CarbonImmutable::parse('2027-02-08 11:30', 'Asia/Jakarta'));
        $importer = app(DatasetImporter::class);
        $importer->importRooms(base_path('tests/Fixtures/datasets/ruangan.csv'));
        $importer->importEquipment(base_path('tests/Fixtures/datasets/logistik.csv'));
        $room = Room::where('slug', 'r-test-101')->firstOrFail();
        RoomSchedule::create([
            'room_id' => $room->id, 'tanggal' => '2027-02-09', 'jam_terpakai' => [['11:00', '13:00']],
        ]);

        return $room;
    }

    private function payload(array $changes = []): array
    {
        return $changes + [
            'submission_key' => (string) Str::uuid(),
            'ruangan' => 'r-test-101', 'jumlah_peserta' => '25',
            'borrower_name' => 'Mahasiswa Uji', 'email' => 'mahasiswa@example.invalid',
            'unit' => 'HIMATIF', 'phone' => '08000000000',
            'event_name' => 'Pelatihan desain', 'purpose' => 'Latihan membuat antarmuka',
            'tanggal' => '2027-02-09', 'jam_mulai' => '09:00', 'jam_selesai' => '11:00',
        ];
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
    }

    public function test_guest_signs_in_and_recovers_the_form_without_submitting(): void
    {
        $this->prepareCatalog();
        $student = $this->student();
        $data = $this->payload(['sarana' => ['l-test-001' => '2']]);

        $this->post('/peminjaman', $data)->assertRedirect(route('login'));
        $this->get('/peminjaman/saya')->assertRedirect(route('login'));
        $this->post('/peminjaman/lanjut', $data)->assertRedirect(route('login'));
        $this->post('/masuk', ['npm' => $student->npm, 'password' => 'sandi-uji-123'])
            ->assertRedirect(route('borrowings.create', ['lanjut' => 1]));

        $this->get('/peminjaman/baru?lanjut=1')->assertOk()
            ->assertSeeText('Isianmu sudah dipulihkan')
            ->assertSee('value="r-test-101" selected', false)
            ->assertSee('value="Pelatihan desain"', false)
            ->assertSee('value="2"', false)
            ->assertSee('value="2027-02-09"', false)
            ->assertSeeText('Kirim pengajuan');
        $this->assertDatabaseCount('borrowings', 0);
    }

    public function test_combined_submission_is_owned_by_the_signed_in_student_and_cannot_be_duplicated(): void
    {
        Storage::fake('local');
        $room = $this->prepareCatalog();
        $owner = $this->student();
        $other = $this->student('613239002');
        $data = $this->payload([
            'sarana' => ['l-test-001' => '2', 'l-test-002' => '1'],
            'attachment' => $this->pdf(), 'sarpras_letter' => $this->pdf(),
            'mahasiswa_id' => $other->id, 'status' => 'disetujui', 'room_manager' => 'Sarpras',
        ]);

        $response = $this->actingAs($owner, 'mahasiswa')->post('/peminjaman', $data)->assertSessionHasNoErrors();
        $entry = Borrowing::sole();
        $response->assertRedirect(route('borrowings.show', $entry));
        $this->assertSame($owner->id, $entry->mahasiswa_id);
        $this->assertSame('menunggu', $entry->status);
        $this->assertSame($room->id, $entry->room_id);
        $this->assertSame('BAAK dan Sarpras', $entry->reviewers());
        $this->assertSame(25, $entry->jumlah_peserta);
        $this->assertDatabaseHas('borrowings', ['id' => $entry->id, 'tanggal' => '2027-02-09']);
        $this->assertDatabaseHas('borrowing_equipment', ['borrowing_id' => $entry->id, 'equipment_id' => Equipment::where('slug', 'l-test-001')->first()->id, 'jumlah' => 2]);
        $this->assertDatabaseHas('equipment', ['slug' => 'l-test-001', 'siap_pinjam' => 6]);
        $this->assertNotSame($entry->attachment_path, $entry->sarpras_letter_path);
        Storage::disk('local')->assertExists([$entry->attachment_path, $entry->sarpras_letter_path]);
        $this->get(route('borrowings.show', $entry))->assertOk()
            ->assertSeeText('Menunggu persetujuan')->assertSeeText('BAAK dan Sarpras')
            ->assertSeeText('2 unit')->assertSeeText('1 set')->assertSeeText($entry->number());
        $this->get('/peminjaman/saya')->assertOk()->assertSeeText('Pelatihan desain');
        $document = route('borrowings.download', [$entry, 'sarpras']);
        $this->get($document)->assertDownload($entry->number().'-sarpras.pdf');
        $this->post('/peminjaman', $data)->assertRedirect(route('borrowings.show', $entry));
        $this->assertDatabaseCount('borrowings', 1);
        $this->assertDatabaseCount('borrowing_equipment', 2);
        $this->assertCount(2, Storage::disk('local')->allFiles());

        $this->actingAs($other, 'mahasiswa')->get('/peminjaman/saya')->assertDontSeeText('Pelatihan desain');
        $this->get(route('borrowings.show', $entry))->assertNotFound();
        $this->get($document)->assertNotFound();
        $this->get(route('borrowings.download', [$entry, 'permohonan']))->assertNotFound();
    }

    public function test_only_baak_with_equipment_requires_a_separate_sarpras_letter(): void
    {
        $room = $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        $data = $this->payload(['sarana' => ['l-test-001' => 1]]);
        $this->post('/peminjaman', $data)->assertSessionHasErrors('sarpras_letter');
        $this->assertDatabaseCount('borrowings', 0);

        $room->update(['pengelola' => 'Sarpras']);
        $this->post('/peminjaman', $data)->assertSessionHasNoErrors();
        $this->assertSame('Sarpras', Borrowing::sole()->reviewers());
    }

    public function test_no_room_or_no_equipment_is_allowed_but_not_both_empty(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        $this->post('/peminjaman', $this->payload(['ruangan' => '', 'sarana' => ['l-test-001' => '0']]))
            ->assertSessionHasErrors('ruangan');
        $this->post('/peminjaman', $this->payload(['sarana' => ['l-test-001' => '0']]))->assertSessionHasNoErrors();
        $this->assertSame('BAAK', Borrowing::sole()->reviewers());
        $this->post('/peminjaman', $this->payload(['ruangan' => '', 'sarana' => ['l-test-002' => 3]]))->assertSessionHasNoErrors();
        $equipmentOnly = Borrowing::whereNull('room_id')->sole();
        $this->assertNull($equipmentOnly->jumlah_peserta);
        $this->assertSame('Sarpras', $equipmentOnly->reviewers());
        $this->get(route('borrowings.show', $equipmentOnly))->assertSeeText('3 set');
        $this->get(route('borrowings.download', [$equipmentOnly, 'permohonan']))->assertNotFound();
    }

    public function test_invalid_requests_and_outdated_room_or_equipment_data_leave_no_records_or_files(): void
    {
        Storage::fake('local');
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        foreach ([
            [['ruangan' => 'r-test-201'], 'ruangan'],
            [['ruangan' => 'r-test-102'], 'ruangan'],
            [['jam_selesai' => '11:01'], 'ruangan'],
            [['jam_selesai' => '09:00'], 'jam_selesai'],
            [['tanggal' => '2027-02-08'], 'tanggal'],
            [['jumlah_peserta' => 31], 'jumlah_peserta'],
            [['jumlah_peserta' => ''], 'jumlah_peserta'],
            [['sarana' => ['l-test-002' => -1]], 'sarana.l-test-002'],
            [['sarana' => ['l-test-001' => 7]], 'sarana.l-test-001'],
            [['sarana' => ['other' => 2]], 'sarana'],
            [['attachment' => new UploadedFile(base_path('tests/Fixtures/jadwal-uji.csv'), 'surat.pdf', 'application/pdf', UPLOAD_ERR_OK, true)], 'attachment'],
            [['attachment' => UploadedFile::fake()->create('surat.pdf', 5121, 'application/pdf')], 'attachment'],
            [['sarpras_letter' => UploadedFile::fake()->create('surat.exe', 1, 'application/pdf')], 'sarpras_letter'],
        ] as [$values, $key]) {
            $this->from('/peminjaman/baru')->post('/peminjaman', $this->payload($values + ['attachment' => $this->pdf()]))
                ->assertSessionHasErrors($key);
        }
        $this->assertDatabaseCount('borrowings', 0);
        $this->assertDatabaseCount('borrowing_equipment', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_approved_room_requests_block_the_same_time_and_calendar(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        $this->post('/peminjaman', $this->payload())->assertSessionHasNoErrors();
        $first = Borrowing::sole();
        $this->post('/peminjaman', $this->payload())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('borrowings', 2);

        $first->forceFill(['status' => 'disetujui'])->save();
        $this->post('/peminjaman', $this->payload())->assertSessionHasErrors('ruangan');
        $this->get('/?tanggal=2027-02-09')->assertSeeText('08.00–09.00 WIB')
            ->assertSeeText('13.00–17.00 WIB')->assertDontSeeText('08.00–11.00 WIB');
        $this->post('/peminjaman', $this->payload(['jam_mulai' => '08:00', 'jam_selesai' => '09:00']))
            ->assertSessionHasNoErrors();
    }

    public function test_stock_uses_peak_simultaneous_allocations_and_allows_adjacent_intervals(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        $equipment = ['ruangan' => '', 'sarana' => ['l-test-001' => 4]];
        foreach ([['09:00', '10:00'], ['10:00', '11:00']] as [$start, $end]) {
            $this->post('/peminjaman', $this->payload($equipment + ['jam_mulai' => $start, 'jam_selesai' => $end]))
                ->assertSessionHasNoErrors();
            Borrowing::latest('id')->first()->forceFill(['status' => 'disetujui'])->save();
        }

        $this->post('/peminjaman', $this->payload(['ruangan' => '', 'sarana' => ['l-test-001' => 2]]))
            ->assertSessionHasNoErrors();
        $this->post('/peminjaman', $this->payload(['ruangan' => '', 'sarana' => ['l-test-001' => 3]]))
            ->assertSessionHasErrors('sarana.l-test-001');
        $this->post('/peminjaman', $this->payload($equipment + ['jam_mulai' => '11:00', 'jam_selesai' => '12:00']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('borrowings', 4);
    }

    public function test_validation_keeps_the_selected_assets_and_event_but_requires_reattaching_files(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        $this->from('/peminjaman/baru')->post('/peminjaman', $this->payload([
            'sarana' => ['l-test-002' => '3'], 'attachment' => $this->pdf(),
        ]))->assertRedirect(route('borrowings.create'));

        $this->get('/peminjaman/baru')->assertOk()->assertSeeText('Pengajuan belum terkirim.')
            ->assertSee('value="Pelatihan desain"', false)->assertSee('value="r-test-101" selected', false)
            ->assertSee('value="3"', false)->assertSeeText('pilih ulang file PDF');
    }

    public function test_server_validation_errors_are_shown_inline_and_linked_from_the_summary(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        $this->from('/peminjaman/baru')->post('/peminjaman', $this->payload([
            'event_name' => '', 'email' => 'bukan-email',
        ]))->assertRedirect(route('borrowings.create'));

        $response = $this->get('/peminjaman/baru')->assertOk()
            ->assertSee('id="booking-server-errors"', false)
            ->assertSee('href="#event_name"', false)
            ->assertSee('href="#email"', false)
            ->assertSee('id="error-event_name">Isi nama kegiatan.</span>', false)
            ->assertSee('id="error-email">Masukkan alamat email yang valid.</span>', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*id="event_name"[^>]*aria-invalid="true"/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="email"[^>]*aria-invalid="true"/', $html);
    }

    public function test_equipment_stock_errors_are_shown_on_the_quantity_field(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        $this->from('/peminjaman/baru')->post('/peminjaman', $this->payload([
            'sarana' => ['l-test-001' => '7'],
        ]))->assertRedirect(route('borrowings.create'));

        $response = $this->get('/peminjaman/baru')->assertOk()
            ->assertSee('href="#sarana-l-test-001"', false)
            ->assertSee('id="error-sarana-l-test-001">Stok Mikrofon Uji tidak cukup. Tersedia 6 unit pada jam tersebut.</span>', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*id="sarana-l-test-001"[^>]*aria-invalid="true"/', $html);
    }

    public function test_booking_form_exposes_current_wib_date_and_input_constraints(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');

        $this->get('/peminjaman/baru')->assertOk()
            ->assertSee('min="2027-02-08"', false)
            ->assertSee('"now":"2027-02-08T11:30"', false)
            ->assertSee('id="phone-help"', false)
            ->assertSee('maxlength="5000"', false)
            ->assertSee('maxlength="2000"', false);
    }

    public function test_guest_form_explains_that_sign_in_is_needed_to_send(): void
    {
        $this->prepareCatalog();

        $this->get('/peminjaman/baru')->assertOk()
            ->assertSee('id="booking-guest-notice"', false)
            ->assertSeeText('Kamu belum masuk.')
            ->assertSeeText('Lampiran ditambahkan setelah masuk.');

        $this->actingAs($this->student(), 'mahasiswa');
        $this->get('/peminjaman/baru')->assertOk()
            ->assertDontSee('id="booking-guest-notice"', false);
    }

    public function test_equipment_list_has_search_and_selected_summary_hooks(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');

        $this->get('/peminjaman/baru')->assertOk()
            ->assertSee('id="equipment-search"', false)
            ->assertSee('aria-controls="equipment-list"', false)
            ->assertSee('id="equipment-list"', false)
            ->assertSee('data-equipment-row', false)
            ->assertSee('data-search="Mikrofon Uji"', false)
            ->assertSee('id="equipment-selection-summary"', false)
            ->assertSee('data-slug="l-test-001"', false)
            ->assertSeeText('Belum ada sarana dipilih.')
            ->assertSee('id="equipment-search-empty" hidden', false);
    }

    public function test_booking_help_is_collapsible_and_precedes_the_form_for_mobile_order(): void
    {
        $this->prepareCatalog();

        $response = $this->get('/peminjaman/baru')->assertOk()
            ->assertSee('data-booking-help open', false)
            ->assertSee('<summary>', false)
            ->assertSeeText('Sebelum mengajukan');
        $html = $response->getContent();
        $helpPosition = strpos($html, 'data-booking-help');
        $formPosition = strpos($html, 'id="borrowing-form"');

        $this->assertIsInt($helpPosition);
        $this->assertIsInt($formPosition);
        $this->assertLessThan($formPosition, $helpPosition);
    }

    public function test_booking_script_wires_equipment_search_mobile_help_and_edit_focus(): void
    {
        $script = file_get_contents(public_path('assets/ulbi/borrowing.js'));

        $this->assertStringContainsString("getElementById('equipment-search')", $script);
        $this->assertStringContainsString("getElementById('equipment-selection-summary')", $script);
        $this->assertStringContainsString("querySelector('[data-booking-help]')", $script);
        $this->assertStringContainsString("getElementById('aset-peminjaman')", $script);
        $this->assertStringNotContainsString('form.elements.borrower_name.focus()', $script);
        $this->assertStringContainsString('Memeriksa ketersediaan', $script);
        $this->assertStringContainsString('sarana[', $script);
    }

    public function test_availability_check_reports_room_status_and_equipment_stock_together(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');

        $this->getJson(route('borrowings.check', [
            'ruangan' => 'r-test-101',
            'tanggal' => '2027-02-09',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'jumlah_peserta' => 25,
            'sarana' => ['l-test-001' => 2],
        ]))->assertOk()->assertExactJson([
            'status' => 'available',
            'equipment' => ['l-test-001' => 6],
        ]);
    }

    public function test_availability_check_reports_remaining_equipment_stock_during_overlapping_bookings(): void
    {
        $this->prepareCatalog();
        $this->actingAs($this->student(), 'mahasiswa');
        $this->post('/peminjaman', $this->payload([
            'ruangan' => '', 'sarana' => ['l-test-001' => 4],
            'jam_mulai' => '09:00', 'jam_selesai' => '10:00',
        ]))->assertSessionHasNoErrors();
        Borrowing::sole()->forceFill(['status' => 'disetujui'])->save();

        $this->getJson(route('borrowings.check', [
            'tanggal' => '2027-02-09', 'jam_mulai' => '09:30', 'jam_selesai' => '10:30',
            'sarana' => ['l-test-001' => 3, 'l-test-002' => 1],
        ]))->assertOk()->assertExactJson([
            'equipment' => ['l-test-001' => 2, 'l-test-002' => 4],
        ]);

        $this->getJson(route('borrowings.check', [
            'tanggal' => '2027-02-09', 'jam_mulai' => '10:00', 'jam_selesai' => '11:00',
            'sarana' => ['l-test-001' => 6],
        ]))->assertOk()->assertExactJson(['equipment' => ['l-test-001' => 6]]);
    }

    public function test_availability_check_requires_a_room_only_when_equipment_is_not_provided(): void
    {
        $this->prepareCatalog();
        $params = ['tanggal' => '2027-02-09', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00'];

        $this->getJson(route('borrowings.check', $params))
            ->assertUnprocessable()->assertJsonValidationErrors('ruangan');
        $this->getJson(route('borrowings.check', $params + ['sarana' => ['l-test-001' => '1.5']]))
            ->assertUnprocessable()->assertJsonValidationErrors('sarana.l-test-001');
        $this->getJson(route('borrowings.check', $params + ['sarana' => ['l-test-999' => 2]]))
            ->assertOk()->assertExactJson(['equipment' => ['l-test-999' => 0]]);
    }
}
