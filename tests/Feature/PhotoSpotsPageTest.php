<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhotoSpotsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_photo_spots_page_lists_every_spot_with_a_real_image(): void
    {
        $html = $this->get('/photo-spots')->assertOk()
            ->assertSee('Murals &amp; Photo Spots', false)
            ->assertSee('Umbrella Avenue')
            ->assertSee('Dolly Parton Phone Booth')
            ->assertSee('#DTOWNBTOWN')
            ->getContent();

        preg_match_all('#/images/photo-spots/([a-z0-9-]+\.jpg)#', $html, $m);
        $this->assertGreaterThanOrEqual(11, count(array_unique($m[1])));
        foreach (array_unique($m[1]) as $file) {
            $this->assertFileExists(public_path("images/photo-spots/{$file}"));
        }
    }

    public function test_photo_spots_are_linked_from_the_menu_things_to_do_and_sitemap(): void
    {
        $this->get('/')->assertSee(route('pages.photo-spots'), false);
        $this->get('/things-to-do')->assertSee(route('pages.photo-spots'), false);
        $this->get('/sitemap.xml')->assertSee(route('pages.photo-spots'), false);
    }
}
