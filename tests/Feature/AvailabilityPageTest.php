<?php

namespace Tests\Feature;

use Tests\TestCase;

class AvailabilityPageTest extends TestCase
{
    public function test_the_home_page_links_to_the_availability_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('class="home-schedule-cta"', false)
            ->assertSee('class="home-schedule-cta-icon"', false)
            ->assertSee('href="'.route('availability').'"', false)
            ->assertSeeText('Lihat jadwal & stok');

        $theme = file_get_contents(public_path('assets/ulbi/theme.css'));
        $this->assertStringContainsString('.home-schedule-cta {', $theme);
        $this->assertStringContainsString('.home-schedule-cta:hover', $theme);
    }

    public function test_home_uses_optimized_campus_photos_and_preloads_the_hero_background(): void
    {
        $response = $this->get('/')->assertOk()
            ->assertSee('rel="preload" as="image" href="'.asset('assets/ulbi/gedung-ulbi.webp').'" fetchpriority="high"', false);

        foreach ([
            'gedung-pendidikan' => 'Gedung Pendidikan ULBI',
            'auditorium' => 'Auditorium ULBI',
            'perpustakaan' => 'Perpustakaan ULBI',
            'lapang-tenis' => 'Lapangan tenis ULBI',
        ] as $name => $alt) {
            $small = asset('assets/ulbi/'.$name.'-800.webp');
            $large = asset('assets/ulbi/'.$name.'-1600.webp');

            $response->assertSee('src="'.$small.'"', false)
                ->assertSee('srcset="'.$small.' 800w, '.$large.' 1600w"', false)
                ->assertSee('alt="'.$alt.'"', false)
                ->assertDontSee('assets/ulbi/'.$name.'.png', false);
            $this->assertFileExists(public_path('assets/ulbi/'.$name.'-800.webp'));
            $this->assertFileExists(public_path('assets/ulbi/'.$name.'-1600.webp'));
            $this->assertFileDoesNotExist(public_path('assets/ulbi/'.$name.'.png'));
        }
    }

    public function test_the_availability_page_displays_demo_data_and_a_link_home(): void
    {
        $this->get('/jadwal-stok')
            ->assertOk()
            ->assertViewIs('availability')
            ->assertSeeText('Jadwal bentrok')
            ->assertSeeText('Stok tidak cukup')
            ->assertSeeText('Kembali ke beranda')
            ->assertSee('href="'.route('home').'"', false);
    }
}
