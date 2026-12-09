<?php

namespace App\Filament\Resources\BusinessClaims\Pages;

use App\Filament\Resources\BusinessClaims\BusinessClaimResource;
use App\Filament\Resources\Businesses\BusinessResource;
use App\Models\Business;
use App\Models\BusinessClaim;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EditBusinessClaim extends EditRecord
{
    protected static string $resource = BusinessClaimResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openListing')
                ->label('Open listing')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible(fn () => $this->record->business_id && $this->record->business)
                ->url(fn () => BusinessResource::getUrl('edit', ['record' => $this->record->business_id]))
                ->openUrlInNewTab(),

            Action::make('createListing')
                ->label('Create listing')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->visible(fn () => $this->record->type === 'new' && ! $this->record->business_id)
                ->requiresConfirmation()
                ->modalHeading('Create a listing from this request?')
                ->modalDescription('This adds a new listing with a Pending status, so it stays hidden from the website until you review it and set it to Approved. No existing listing is changed.')
                ->modalSubmitActionLabel('Create pending listing')
                ->action(function () {
                    $business = $this->createListing($this->record);
                    Notification::make()->title('Pending listing created')->body('Review it, then set the status to Approved to publish it.')->success()->send();
                    $this->redirect(BusinessResource::getUrl('edit', ['record' => $business]));
                }),

            Action::make('complete')
                ->label('Mark completed')
                ->icon('heroicon-o-check-circle')
                ->color('primary')
                ->visible(fn () => $this->record->status !== 'completed')
                ->action(fn () => $this->setStatus('completed')),

            Action::make('decline')
                ->label('Decline')
                ->icon('heroicon-o-x-circle')
                ->color('gray')
                ->visible(fn () => $this->record->status !== 'declined')
                ->action(fn () => $this->setStatus('declined')),

            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Opening a new request moves it to "In review" so the badge clears.
        if (($data['status'] ?? null) === 'new') {
            $this->record->update(['status' => 'in_review']);
            $data['status'] = 'in_review';
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['reviewed_at'] = now();
        $data['reviewed_by'] = auth()->id();

        return $data;
    }

    protected function setStatus(string $status): void
    {
        $this->record->update([
            'status' => $status,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
        ]);
        $this->refreshFormData(['status']);
        Notification::make()->title('Marked ' . strtolower(BusinessClaim::STATUSES[$status]))->success()->send();
    }

    /**
     * Additive only: a brand-new Pending listing built from the request. It
     * never touches an existing listing.
     */
    protected function createListing(BusinessClaim $claim): Business
    {
        return DB::transaction(function () use ($claim) {
            $business = Business::create([
                'user_id' => auth()->id(),
                'name' => $claim->business_name,
                'slug' => $this->uniqueSlug($claim->business_name),
                'description' => $claim->description,
                'phone' => $claim->phone,
                'email' => $claim->email,
                'website' => $claim->website,
                'facebook_url' => $claim->facebook_url,
                'instagram_url' => $claim->instagram_url,
                'tiktok_url' => $claim->tiktok_url,
                'x_url' => $claim->x_url,
                'logo' => $this->copyImage($claim->logo, 'businesses/logos'),
                'featured_image' => $this->copyImage($claim->featured_image, 'businesses'),
                'status' => 'pending',
            ]);

            if ($claim->categories) {
                $business->categories()->attach($claim->categories);
            }

            if ($claim->address) {
                $business->locations()->create([
                    'address' => $claim->address,
                    'city' => $claim->city ?: 'Bellefontaine',
                    'state' => $claim->state ?: 'OH',
                    'zip' => $claim->zip,
                    'is_primary' => true,
                    'is_active' => true,
                ]);
            }

            $claim->update([
                'business_id' => $business->id,
                'status' => 'completed',
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
            ]);

            return $business;
        });
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'business';
        $slug = $base;
        for ($i = 2; Business::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** Copy a private upload onto the public disk for the new listing. */
    protected function copyImage(?string $path, string $dir): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $target = $dir . '/' . basename($path);
        Storage::disk('public')->put($target, Storage::disk('local')->get($path));

        return $target;
    }
}
