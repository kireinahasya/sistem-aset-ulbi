<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Mahasiswa;
use App\Models\Room;
use App\Services\DatasetImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DatasetImporterTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(string $relative): string
    {
        return base_path('tests/Fixtures/datasets/'.$relative);
    }

    public function test_command_imports_all_datasets_with_mapping_and_casts(): void
    {
        $this->artisan('dataset:import', ['--path' => $this->fixture('')])
            ->expectsOutputToContain('Dataset ruangan')
            ->expectsOutputToContain('Dataset logistik')
            ->expectsOutputToContain('Dataset mahasiswa')
            ->expectsOutputToContain('Impor dataset selesai tanpa baris bermasalah.')
            ->assertSuccessful();

        $this->assertDatabaseCount('rooms', 3);
        $this->assertDatabaseCount('equipment', 2);
        $this->assertDatabaseCount('mahasiswa', 2);

        $room = Room::where('kode_ruangan', 'R-TEST-101')->firstOrFail();

        $this->assertSame('r-test-101', $room->slug);
        $this->assertSame('Ruangan Uji 101', $room->nama_ruangan);
        $this->assertSame(30, $room->kapasitas_orang);
        $this->assertSame(['ac', 'proyektor', 'papan-tulis'], $room->fasilitas);
        $this->assertSame('aktif', $room->status_operasional);
        $this->assertSame('boleh_dipinjam', $room->status_peminjaman);
        $this->assertNull($room->alasan_blacklist);

        // Nama ruang boleh sama selama kode berbeda.
        $duplicateName = Room::where('kode_ruangan', 'R-TEST-102')->firstOrFail();
        $this->assertSame('Ruangan Uji 101', $duplicateName->nama_ruangan);
        $this->assertSame('Gedung Lain', $duplicateName->gedung);
        $this->assertSame(1000, $duplicateName->kapasitas_orang);
        $this->assertSame(['ac', 'tv'], $duplicateName->fasilitas);

        $blacklisted = Room::where('kode_ruangan', 'R-TEST-201')->firstOrFail();
        $this->assertSame('diblacklist', $blacklisted->status_peminjaman);
        $this->assertSame('CONTOH BLACKLIST: gudang', $blacklisted->alasan_blacklist);
        $this->assertSame([], $blacklisted->fasilitas);

        $microphone = Equipment::where('kode_logistik', 'L-TEST-001')->firstOrFail();
        $this->assertSame('l-test-001', $microphone->slug);
        $this->assertSame(12, $microphone->total);
        $this->assertSame(6, $microphone->siap_pinjam);
        $this->assertSame(4, $microphone->minimum_contoh);
        $this->assertSame('2026-12-07', $microphone->tanggal_update->toDateString());

        // Nilai berisi ; di dalam kutip ganda tidak boleh memecah kolom.
        $flagSet = Equipment::where('kode_logistik', 'L-TEST-002')->firstOrFail();
        $this->assertSame('1 tiang; 1 tatakan', $flagSet->isi_set);
        $this->assertSame('set', $flagSet->satuan);

        $student = Mahasiswa::where('npm', '613239001')->firstOrFail();
        $this->assertSame('Alya Uji', $student->nama_mahasiswa);
        $this->assertSame(2023, $student->angkatan);
        $this->assertSame(0, $student->jumlah_organisasi);
        $this->assertNull($student->organisasi);
        $this->assertNull($student->password);

        $secondStudent = Mahasiswa::where('npm', '613249002')->firstOrFail();
        $this->assertSame('HIMATIF', $secondStudent->organisasi);
        $this->assertSame(2, $secondStudent->jumlah_organisasi);
        $this->assertSame('713', $secondStudent->kode_prodi);
    }

    public function test_reimport_is_idempotent_and_keeps_auth_columns(): void
    {
        $importer = app(DatasetImporter::class);
        $directory = $this->fixture('');

        $first = $importer->importDirectory($directory);
        $counts = [];

        foreach ($first as $entry) {
            $counts[$entry['kind']] = $entry['stats'];
        }

        $this->assertSame(3, $counts['ruangan']['created']);
        $this->assertSame(2, $counts['logistik']['created']);
        $this->assertSame(2, $counts['mahasiswa']['created']);
        $this->assertSame(0, $counts['ruangan']['updated']);

        $student = Mahasiswa::where('npm', '613239001')->firstOrFail();
        $student->forceFill([
            'password' => Hash::make('rahasia123'),
            'email' => 'akun.aktif@example.com',
        ])->save();

        $belumAktif = Mahasiswa::where('npm', '613249002')->firstOrFail();
        $belumAktif->forceFill(['email' => 'email.lama@example.com'])->save();

        $second = $importer->importDirectory($directory);
        $secondCounts = [];

        foreach ($second as $entry) {
            $secondCounts[$entry['kind']] = $entry['stats'];
        }

        $this->assertSame(0, $secondCounts['ruangan']['created']);
        $this->assertSame(3, $secondCounts['ruangan']['updated']);
        $this->assertSame(0, $secondCounts['logistik']['created']);
        $this->assertSame(2, $secondCounts['logistik']['updated']);
        $this->assertSame(0, $secondCounts['mahasiswa']['created']);
        $this->assertSame(2, $secondCounts['mahasiswa']['updated']);

        $this->assertDatabaseCount('rooms', 3);
        $this->assertDatabaseCount('equipment', 2);
        $this->assertDatabaseCount('mahasiswa', 2);

        $reloaded = Mahasiswa::where('npm', '613239001')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $reloaded->password));
        $this->assertSame('akun.aktif@example.com', $reloaded->email);

        // Akun yang belum diaktifkan tetap mengikuti email dari dataset.
        $reloadedBelumAktif = Mahasiswa::where('npm', '613249002')->firstOrFail();
        $this->assertNull($reloadedBelumAktif->password);
        $this->assertSame('rizky.uji@example.invalid', $reloadedBelumAktif->email);
    }

    public function test_default_dataset_location_is_used_by_import_command(): void
    {
        $this->artisan('dataset:import')
            ->expectsOutputToContain('Dataset ruangan (ruangan.csv)')
            ->expectsOutputToContain('Dataset logistik (logistik.csv)')
            ->expectsOutputToContain('Dataset mahasiswa (mahasiswa.csv)')
            ->expectsOutputToContain('Impor dataset selesai tanpa baris bermasalah.')
            ->assertSuccessful();

        $this->assertDatabaseCount('rooms', 107);
        $this->assertDatabaseCount('equipment', 35);
        $this->assertDatabaseCount('mahasiswa', 66);

        $this->assertDatabaseHas('mahasiswa', [
            'npm' => '613239001',
            'nama_mahasiswa' => 'Alya Putri Ramadhani',
            'status_data' => 'SINTETIS',
        ]);
        $this->assertDatabaseHas('mahasiswa', [
            'npm' => '613230036',
            'status_data' => 'SINTETIS',
        ]);
        $this->assertDatabaseMissing('mahasiswa', ['status_data' => 'DATA_PRIBADI']);
    }

    public function test_database_seeder_imports_public_datasets(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('rooms', 107);
        $this->assertDatabaseCount('equipment', 35);
        $this->assertDatabaseCount('mahasiswa', 66);
    }

    public function test_invalid_rows_are_skipped_and_reported_without_losing_valid_rows(): void
    {
        $importer = app(DatasetImporter::class);
        $path = $this->fixture('invalid/mahasiswa.csv');

        $stats = $importer->importStudents($path);

        $this->assertSame(3, $stats['total']);
        $this->assertSame(1, $stats['created']);
        $this->assertSame(0, $stats['updated']);
        $this->assertSame(2, $stats['skipped']);

        $errors = implode("\n", $stats['errors']);
        $this->assertStringContainsString('baris 3: npm harus 9 digit angka (12345)', $errors);
        $this->assertStringContainsString('baris 4: email tidak valid untuk 613249003', $errors);

        $this->assertDatabaseHas('mahasiswa', ['npm' => '613239001']);
        $this->assertDatabaseMissing('mahasiswa', ['npm' => '12345']);
        $this->assertDatabaseMissing('mahasiswa', ['npm' => '613249003']);

        $this->artisan('dataset:import', ['--path' => $path])
            ->expectsOutputToContain('dilewati    : 2')
            ->expectsOutputToContain('npm harus 9 digit angka')
            ->expectsOutputToContain('ada baris yang dilewati')
            ->assertFailed();
    }

    public function test_only_option_imports_a_single_dataset(): void
    {
        $this->artisan('dataset:import', ['--path' => $this->fixture(''), '--only' => 'mahasiswa'])
            ->assertSuccessful();

        $this->assertDatabaseCount('mahasiswa', 2);
        $this->assertDatabaseCount('rooms', 0);
        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_missing_required_header_throws_clear_error(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dataset_header_'.uniqid().'.csv';
        file_put_contents($path, "kode_ruangan;nama_ruangan\nR-X;Ruangan X\n");

        try {
            app(DatasetImporter::class)->importRooms($path);

            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Header dataset tidak ditemukan', $e->getMessage());
            $this->assertStringContainsString('kapasitas_orang', $e->getMessage());
        } finally {
            @unlink($path);
        }
    }

    public function test_command_fails_when_file_header_is_not_recognized(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dataset_unknown_'.uniqid().'.csv';
        file_put_contents($path, "foo;bar\n1;2\n");

        try {
            $this->artisan('dataset:import', ['--path' => $path])
                ->expectsOutputToContain('Header dataset tidak dikenali')
                ->assertFailed();
        } finally {
            @unlink($path);
        }
    }

    public function test_comma_delimited_csv_with_bom_is_supported(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dataset_comma_'.uniqid().'.csv';
        file_put_contents(
            $path,
            "\xEF\xBB\xBFnpm,nama_mahasiswa,email,program_studi,angkatan\n613239009,Budi Uji,budi.uji@example.invalid,S1 Sains Data,2025\n"
        );

        try {
            $stats = app(DatasetImporter::class)->importStudents($path);

            $this->assertSame(1, $stats['created']);
            $this->assertSame(0, $stats['skipped']);

            $student = Mahasiswa::where('npm', '613239009')->firstOrFail();
            $this->assertSame('Budi Uji', $student->nama_mahasiswa);
            $this->assertSame(2025, $student->angkatan);
            $this->assertSame(0, $student->jumlah_organisasi);
            $this->assertSame('aktif', $student->status_mahasiswa);
        } finally {
            @unlink($path);
        }
    }
}
