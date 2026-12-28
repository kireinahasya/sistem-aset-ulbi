<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Services\DatasetImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EquipmentCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function importEquipment(): void
    {
        app(DatasetImporter::class)->importEquipment(base_path('tests/Fixtures/datasets/logistik.csv'));
    }

    public function test_catalog_reads_database_and_filters_by_category_and_quantity(): void
    {
        $this->importEquipment();

        $this->get('/sarana')->assertOk()
            ->assertSeeText('2 sarana ditemukan')
            ->assertSeeText('Stok siap pinjam minimal')
            ->assertSeeText('Mikrofon Uji')
            ->assertSeeText('Tiang Uji');

        $this->get('/sarana?kategori=audio&jumlah=5')->assertOk()
            ->assertSeeText('Mikrofon Uji')
            ->assertDontSeeText('Tiang Uji');

        $this->get('/sarana?q=tiang&jumlah=5')->assertOk()
            ->assertSeeText('Tidak ada sarana yang cocok.')
            ->assertSeeText('Lihat semua sarana');
    }

    public function test_empty_catalog_explains_when_no_equipment_data_exists(): void
    {
        $this->get('/sarana')->assertOk()
            ->assertSeeText('Data sarana belum tersedia.')
            ->assertDontSeeText('Tidak ada sarana yang cocok.')
            ->assertDontSeeText('Lihat semua sarana')
            ->assertDontSeeText('Jumlah siap pinjam mengikuti data inventaris');
    }

    public function test_equipment_detail_marks_equipment_catalog_navigation_as_current(): void
    {
        $this->importEquipment();

        $html = $this->get('/sarana/l-test-001')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '~<a class="nav-link" href="'.preg_quote(route('equipment.index'), '~').'"\s+aria-current="page"\s*>Sarana tambahan</a>~',
            $html,
        );
    }

    public function test_details_preserve_set_components_and_recorded_stock(): void
    {
        $this->importEquipment();

        $this->get('/sarana/l-test-002')->assertOk()
            ->assertSeeText('Isi setiap set')
            ->assertSeeText('1 tiang')
            ->assertSeeText('1 tatakan')
            ->assertSeeText('4 set')
            ->assertSeeText('07/12/2026')
            ->assertSeeText('Unit yang sedang dipinjam termasuk dalam hitungan layak pakai')
            ->assertSeeText('Foto sarana belum tersedia')
            ->assertSee('<span aria-current="page">Tiang Uji</span>', false)
            ->assertSeeText('Pilih sarana');

        $this->get('/sarana/unknown')->assertNotFound();
    }

    public function test_missing_manager_uses_explicit_fallback_copy(): void
    {
        $this->importEquipment();
        Equipment::where('slug', 'l-test-001')->update(['pengelola' => null]);

        $this->get('/sarana')->assertOk()
            ->assertSeeText('Audio · Pengelola belum tercatat')
            ->assertDontSeeText('Audio · Belum tercatat');

        $this->get('/sarana/l-test-001')->assertOk()
            ->assertSeeText('Audio · Pengelola belum tercatat')
            ->assertDontSeeText('Dikelola Belum tercatat');
    }

    public function test_unavailable_items_cannot_be_selected(): void
    {
        $this->importEquipment();
        Equipment::where('slug', 'l-test-001')->update(['siap_pinjam' => 0]);

        $this->get('/sarana?status=habis')->assertOk()
            ->assertSeeText('Mikrofon Uji')
            ->assertDontSeeText('Tiang Uji');

        $this->get('/sarana/l-test-001')->assertOk()
            ->assertSeeText('Stok habis')
            ->assertDontSeeText('Pilih sarana');
    }

    public function test_selected_equipment_and_quantity_are_carried_to_borrowing_form(): void
    {
        $this->importEquipment();

        $this->get('/peminjaman/baru?sarana=l-test-002&jumlah_sarana=3')->assertOk()
            ->assertViewHas('equipment', fn (array $items): bool => collect($items)->contains(
                fn (array $item): bool => $item['slug'] === 'l-test-002' && $item['available'] === 4
            ))
            ->assertSee('id="sarana-l-test-002"', false)
            ->assertSee('value="3"', false)
            ->assertSeeText('1 tiang, 1 tatakan');

        $this->get('/sarana/l-test-002')->assertOk()
            ->assertSee('action="'.route('borrowings.create').'#aset-peminjaman"', false);

        $this->get('/peminjaman/baru?sarana=l-test-002&jumlah_sarana=99')->assertOk()
            ->assertSee('value="4"', false);
    }

    public function test_reference_photo_is_local_and_attributed(): void
    {
        app(DatasetImporter::class)->importEquipment(base_path('database/seeders/data/logistik.csv'));

        $this->get('/sarana/l-sar-004')->assertOk()
            ->assertSeeText('Foto referensi, bukan dokumentasi inventaris ULBI.')
            ->assertSeeText('Morningfrost')
            ->assertSee('assets/equipment/references/l-sar-004.webp', false)
            ->assertSee('data-equipment-credit', false)
            ->assertSee('loading="eager"', false);
    }

    public function test_every_reference_photo_mapping_has_a_file_and_matching_provenance_metadata(): void
    {
        $photos = config('equipment-photos');

        $this->assertIsArray($photos);
        $this->assertNotEmpty($photos);

        foreach ($photos as $code => $photo) {
            $this->assertMatchesRegularExpression('/^L-SAR-\d{3}$/', $code);
            $this->assertArrayHasKey('path', $photo, $code);
            $this->assertArrayHasKey('title', $photo, $code);
            $this->assertNotSame('', $photo['title'], $code);
            $this->assertFileExists(public_path($photo['path']), "Foto referensi {$code} tidak ditemukan.");

            if (($photo['origin'] ?? null) === 'provided') {
                $this->assertArrayNotHasKey('license', $photo, "Foto provided {$code} tidak boleh diklaim berlisensi.");
                $this->assertArrayNotHasKey('license_url', $photo, "Foto provided {$code} tidak boleh diklaim berlisensi.");
            } else {
                foreach (['author', 'license', 'license_url', 'source'] as $field) {
                    $this->assertNotEmpty($photo[$field] ?? null, "Metadata {$field} untuk {$code} belum lengkap.");
                }

                $this->assertStringStartsWith('https://commons.wikimedia.org/wiki/File:', $photo['source'], $code);
                $this->assertStringStartsWith('https://creativecommons.org/', $photo['license_url'], $code);
            }
        }
    }

    public function test_inventory_photo_takes_priority_over_reference_photo(): void
    {
        app(DatasetImporter::class)->importEquipment(base_path('database/seeders/data/logistik.csv'));

        $directory = public_path('assets/equipment/l-sar-004');
        $this->assertDirectoryDoesNotExist($directory);

        File::makeDirectory($directory, 0755, true);

        try {
            File::put($directory.'/01.jpg', 'image fixture');

            $this->get('/sarana/l-sar-004')->assertOk()
                ->assertSee('assets/equipment/l-sar-004/01.jpg', false)
                ->assertDontSee('assets/equipment/references/l-sar-004.webp', false)
                ->assertSeeText('Dokumentasi sarana ULBI')
                ->assertDontSeeText('Foto referensi, bukan dokumentasi inventaris ULBI.');
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_supplied_photos_match_equipment_codes_without_claiming_a_verified_license(): void
    {
        app(DatasetImporter::class)->importEquipment(base_path('database/seeders/data/logistik.csv'));

        $photos = [
            'l-sar-001' => 'l-sar-001.webp',
            'l-sar-002' => 'l-sar-002.jpg',
            'l-sar-006' => 'l-sar-006.jpg',
            'l-sar-007' => 'l-sar-007.jpg',
            'l-sar-008' => 'l-sar-008.jpg',
            'l-sar-009' => 'l-sar-009.webp',
            'l-sar-010' => 'l-sar-010.jpg',
            'l-sar-023' => 'l-sar-023.jpg',
            'l-sar-032' => 'l-sar-032.jpg',
        ];

        foreach ($photos as $slug => $filename) {
            $this->assertFileExists(public_path('assets/equipment/references/'.$filename));

            $this->get('/sarana/'.$slug)->assertOk()
                ->assertSeeText('Foto referensi, bukan dokumentasi inventaris ULBI.')
                ->assertSeeText('Sumber asli dan izin penggunaan belum terverifikasi.')
                ->assertSee('assets/equipment/references/'.$filename, false);
        }
    }
}
