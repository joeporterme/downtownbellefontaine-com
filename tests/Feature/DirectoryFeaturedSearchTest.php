<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectoryFeaturedSearchTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $name, array $attrs = [], ?BusinessCategory $cat = null, array $loc = []): Business
    {
        $owner = User::factory()->create();
        $business = Business::create($attrs + [
            'user_id' => $owner->id,
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name),
            'status' => 'approved',
        ]);
        $business->locations()->create($loc + [
            'address' => '100 S Main St', 'city' => 'Bellefontaine', 'state' => 'OH',
            'is_primary' => true, 'is_active' => true,
        ]);
        if ($cat) {
            $business->categories()->attach($cat);
        }

        return $business;
    }

    public function test_featured_listings_show_first_with_a_tag(): void
    {
        $this->listing('Alpha Antiques');
        $this->listing('Zulu Zip Line', ['is_featured' => true]);

        $html = $this->get('/businesses')->assertOk()->assertSee('Featured')->getContent();
        $this->assertLessThan(strpos($html, 'Alpha Antiques'), strpos($html, 'Zulu Zip Line'));
    }

    public function test_new_listings_are_not_featured_by_default(): void
    {
        $this->assertFalse($this->listing('Plain Shop')->fresh()->is_featured);
    }

    public function test_search_matches_name_description_category_and_street(): void
    {
        $food = BusinessCategory::create(['name' => 'Food & Drinks', 'slug' => 'food-drinks']);
        $this->listing('Six Hundred Downtown', ['description' => 'World-champion pizza.'], $food);
        $this->listing('Rustic Boutique', [], null, ['address' => '120 W Columbus Ave']);

        $this->get('/businesses?q=pizza')->assertOk()->assertSee('Six Hundred Downtown')->assertDontSee('Rustic Boutique')->assertSee('1 result');
        $this->get('/businesses?q=Food')->assertSee('Six Hundred Downtown')->assertDontSee('Rustic Boutique');
        $this->get('/businesses?q=Columbus')->assertSee('Rustic Boutique')->assertDontSee('Six Hundred Downtown');
        $this->get('/businesses?q=zzzz')->assertOk()->assertSee('No businesses match')->assertSee('Reset search');
        $this->get('/businesses/category/food-drinks?q=pizza')->assertOk()->assertSee('Six Hundred Downtown');
    }

    public function test_search_does_not_reveal_hidden_listings(): void
    {
        $this->listing('Secret Shop', ['status' => 'inactive']);

        $this->get('/businesses?q=Secret')->assertOk()->assertSee('No businesses match')->assertSee('Reset search');
    }

    public function test_stay_cards_link_straight_to_the_lodging_website(): void
    {
        $lodging = BusinessCategory::create(['name' => 'Hotel & Lodging', 'slug' => 'hotel-lodging']);
        $this->listing('Comfort Inn', [], $lodging);
        $this->listing('The Flats', ['website' => 'https://airbnb.com/rooms/123', 'is_featured' => true], $lodging);

        $html = $this->get('/stay')->assertOk()->assertSee('Book Your Stay')->assertSee('https://airbnb.com/rooms/123', false)->getContent();
        $this->assertLessThan(strpos($html, 'Comfort Inn'), strpos($html, 'The Flats'));
    }

    public function test_business_page_no_longer_shows_street_view(): void
    {
        $this->listing('Old Photo LLC', ['logo' => 'businesses/logos/l.png'], null, ['streetview_image' => 'businesses/streetview/old.jpg', 'latitude' => 40.36, 'longitude' => -83.76]);

        $this->get('/businesses/old-photo-llc')->assertOk()->assertDontSee('old.jpg')->assertDontSee('Street View');
        $this->get('/businesses')->assertDontSee('old.jpg');
    }
}
