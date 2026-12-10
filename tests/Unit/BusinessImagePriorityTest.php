<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Models\BusinessLocation;
use Tests\TestCase;

/**
 * Card image priority: the location's uploaded card photo > featured image >
 * null (logo or icon). Street View snapshots are never used, even when saved.
 */
class BusinessImagePriorityTest extends TestCase
{
    private function business(array $attributes, array $location = []): Business
    {
        $business = new Business($attributes);
        $business->setRelation('primaryLocation', $location ? new BusinessLocation($location) : null);

        return $business;
    }

    public function test_location_card_photo_wins(): void
    {
        $business = $this->business(['featured_image' => 'businesses/featured.jpg'], [
            'listing_image' => 'businesses/listing/card.jpg',
            'streetview_image' => 'businesses/streetview/sv.jpg',
        ]);

        $this->assertStringContainsString('card.jpg', $business->listingImageUrl);
    }

    public function test_street_view_is_never_used(): void
    {
        $business = $this->business(['featured_image' => 'businesses/featured.jpg'], [
            'streetview_image' => 'businesses/streetview/sv.jpg',
        ]);

        $this->assertStringContainsString('featured.jpg', $business->listingImageUrl);
    }

    public function test_null_when_only_street_view_exists(): void
    {
        $business = $this->business(['logo' => 'businesses/logos/logo.png'], [
            'streetview_image' => 'businesses/streetview/sv.jpg',
        ]);

        $this->assertNull($business->listingImageUrl);
        $this->assertStringContainsString('logo.png', $business->avatarUrl);
    }
}
