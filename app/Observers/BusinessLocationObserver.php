<?php

namespace App\Observers;

use App\Models\BusinessLocation;
use App\Services\Google\PlacesPhotoService;

class BusinessLocationObserver
{
    public function __construct(
        protected PlacesPhotoService $placesPhoto,
    ) {}

    /**
     * Download a newly-picked Google Places photo into the location's card photo.
     * (Street View snapshots are no longer generated or shown.)
     */
    public function saved(BusinessLocation $location): void
    {
        $this->maybeDownloadPlacesPhoto($location);
    }

    /**
     * When the admin picks a Google Places photo, the picker stashes its URL in
     * places_photo_url. Download it into listing_image, then clear the marker so
     * it isn't fetched again on the next save.
     */
    protected function maybeDownloadPlacesPhoto(BusinessLocation $location): void
    {
        if (! $location->wasChanged('places_photo_url') || blank($location->places_photo_url)) {
            return;
        }

        $path = $this->placesPhoto->store($location, $location->places_photo_url);

        $location->places_photo_url = null; // consume the marker either way

        if ($path) {
            $location->listing_image = $path;
        }

        $location->saveQuietly(); // won't re-trigger this observer
    }
}
