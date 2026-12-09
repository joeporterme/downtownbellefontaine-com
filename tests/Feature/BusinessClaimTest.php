<?php

namespace Tests\Feature;

use App\Filament\Resources\BusinessClaims\Pages\EditBusinessClaim;
use App\Mail\BusinessClaimSubmission;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessClaim;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessClaimTest extends TestCase
{
    use RefreshDatabase;

    private function listing(array $attrs = []): Business
    {
        $owner = User::factory()->create(['role' => 'business_owner']);

        $business = Business::create($attrs + [
            'user_id' => $owner->id,
            'name' => 'Six Hundred Downtown',
            'slug' => 'six-hundred-downtown',
            'phone' => '937-555-0100',
            'website' => 'https://600downtown.com',
            'description' => 'World-champion pizza.',
            'status' => 'approved',
        ]);
        $business->locations()->create([
            'address' => '100 S Main St', 'city' => 'Bellefontaine', 'state' => 'OH', 'zip' => '43311',
            'is_primary' => true, 'is_active' => true,
        ]);

        return $business;
    }

    private function submission(array $overrides = []): array
    {
        return $overrides + [
            'type' => 'claim',
            'contact_name' => 'Pat Owner',
            'contact_role' => 'owner',
            'contact_email' => 'pat@example.com',
            'business_name' => 'Six Hundred Downtown',
            'phone' => '937-555-0199',
            'form_token' => Crypt::encryptString((string) (time() - 120)), // human pacing
        ];
    }

    public function test_page_loads_and_preselects_the_listing_from_the_button(): void
    {
        $this->listing();

        $this->get('/claim-your-business')->assertOk()->assertSee('Claim Your Business')->assertSee('name="website_url"', false);
        $this->get('/claim-your-business?business=six-hundred-downtown')
            ->assertOk()
            ->assertSee('value="937-555-0100"', false); // current listing pre-filled
    }

    public function test_old_registration_page_redirects_to_the_claim_form(): void
    {
        $this->get('/register')->assertStatus(301)->assertRedirect('/claim-your-business');
        $this->post('/register', ['email' => 'x@example.com'])->assertStatus(301);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_directory_and_listing_link_to_the_claim_form(): void
    {
        $this->listing();

        $this->get('/businesses')->assertOk()->assertSee('Claim Your Business');
        $this->get('/businesses/six-hundred-downtown')->assertOk()
            ->assertSee('Claim This Business')
            ->assertSee('/claim-your-business?business=six-hundred-downtown', false);
    }

    public function test_claim_is_stored_and_emailed_and_the_listing_is_untouched(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['business_claim_recipients' => ['bri@example.com', 'adam@example.com']]);
        $business = $this->listing();

        // The form arrives pre-filled with the live listing; only the phone was edited.
        $this->post('/claim-your-business', $this->submission([
            'business_id' => $business->id,
            'website' => 'https://600downtown.com',
            'description' => 'World-champion pizza.',
            'address' => '100 S Main St', 'city' => 'Bellefontaine', 'state' => 'OH', 'zip' => '43311',
        ]))
            ->assertRedirect('/claim-your-business')
            ->assertSessionHas('claim_submitted', 'claim');

        $claim = BusinessClaim::sole();
        $this->assertSame($business->id, $claim->business_id);
        $this->assertFalse($claim->is_spam);
        $this->assertSame('new', $claim->status);

        // Only the phone differs from the live listing.
        $this->assertSame(['Phone'], array_column($claim->changes(), 'label'));

        // The live listing did not change.
        $this->assertSame('937-555-0100', $business->fresh()->phone);

        Mail::assertSent(BusinessClaimSubmission::class, fn ($mail) => $mail->hasTo('bri@example.com')
            && $mail->hasTo('adam@example.com')
            && $mail->hasReplyTo('pat@example.com'));
    }

    public function test_recipients_fall_back_to_the_contact_form_list(): void
    {
        Mail::fake();
        SiteSetting::current()->update(['contact_form_recipients' => ['contact@example.com']]);
        $business = $this->listing();

        $this->post('/claim-your-business', $this->submission(['business_id' => $business->id]));

        Mail::assertSent(BusinessClaimSubmission::class, fn ($mail) => $mail->hasTo('contact@example.com'));
    }

    public function test_new_business_request_keeps_images_privately(): void
    {
        Mail::fake();
        Storage::fake('local');
        SiteSetting::current()->update(['business_claim_recipients' => ['bri@example.com']]);
        $cat = BusinessCategory::create(['name' => 'Shopping', 'slug' => 'shopping']);

        $this->post('/claim-your-business', $this->submission([
            'type' => 'new',
            'business_name' => 'Rustic Boutique',
            'categories' => [$cat->id],
            'address' => '120 S Main St',
            'hours' => "Tue to Sat 10 to 5",
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
            'featured_image' => UploadedFile::fake()->image('store.jpg', 3000, 2000),
        ]))->assertSessionHasNoErrors()->assertSessionHas('claim_submitted', 'new');

        $claim = BusinessClaim::sole();
        $this->assertNull($claim->business_id);
        $this->assertSame([$cat->id], $claim->categories);
        Storage::disk('local')->assertExists($claim->logo);
        Storage::disk('local')->assertExists($claim->featured_image);
        $this->assertSame(0, Business::count(), 'a request never creates a listing by itself');
        Mail::assertSent(BusinessClaimSubmission::class);
    }

    public function test_claim_requires_choosing_a_listing(): void
    {
        $this->post('/claim-your-business', $this->submission())->assertSessionHasErrors('business_id');
        $this->assertSame(0, BusinessClaim::count());
    }

    public function test_spam_is_kept_flagged_without_email_or_images(): void
    {
        Mail::fake();
        Storage::fake('local');
        $business = $this->listing();

        $this->post('/claim-your-business', $this->submission([
            'business_id' => $business->id,
            'website_url' => 'http://spam.example', // honeypot
            'logo' => UploadedFile::fake()->image('logo.png'),
        ]))->assertSessionHas('claim_submitted'); // same response as a real request

        $claim = BusinessClaim::sole();
        $this->assertTrue($claim->is_spam);
        $this->assertNull($claim->logo);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        Mail::assertNotSent(BusinessClaimSubmission::class);
    }

    public function test_prefill_only_serves_live_listings(): void
    {
        $live = $this->listing();
        $hidden = $this->listing(['name' => 'Hidden', 'slug' => 'hidden', 'status' => 'inactive']);

        $this->getJson("/claim-your-business/listing/{$live->id}")->assertOk()->assertJsonPath('phone', '937-555-0100')->assertJsonPath('address', '100 S Main St');
        $this->getJson("/claim-your-business/listing/{$hidden->id}")->assertNotFound();
    }

    public function test_admin_can_review_and_create_a_pending_listing_from_a_new_request(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $existing = $this->listing();
        $admin = User::factory()->create(['role' => 'admin']);
        Storage::disk('local')->put('business-claims/logo.png', 'png-bytes');

        $claim = BusinessClaim::create([
            'type' => 'new',
            'contact_name' => 'Pat Owner',
            'contact_role' => 'owner',
            'contact_email' => 'pat@example.com',
            'business_name' => 'Six Hundred Downtown', // same name as an existing listing
            'address' => '9 N Main St',
            'logo' => 'business-claims/logo.png',
            'status' => 'new',
        ]);

        $this->actingAs($admin)->get('/admin/business-claims')->assertOk()->assertSee('Six Hundred Downtown');
        $this->actingAs($admin)->get("/admin/business-claims/{$claim->id}/edit")->assertOk();
        $this->assertSame('in_review', $claim->fresh()->status);

        Livewire::actingAs($admin)
            ->test(EditBusinessClaim::class, ['record' => $claim->getRouteKey()])
            ->callAction('createListing');

        $new = Business::where('id', '!=', $existing->id)->sole();
        $this->assertSame('pending', $new->status);
        $this->assertSame('six-hundred-downtown-2', $new->slug);
        $this->assertSame('9 N Main St', $new->locations()->first()->address);
        Storage::disk('public')->assertExists($new->logo);
        $this->assertSame('completed', $claim->fresh()->status);
        $this->assertSame($new->id, $claim->fresh()->business_id);

        // The existing listing is untouched.
        $this->assertSame('approved', $existing->fresh()->status);
        $this->assertSame('937-555-0100', $existing->fresh()->phone);
    }

    public function test_admin_claim_page_shows_the_differences(): void
    {
        $business = $this->listing();
        $admin = User::factory()->create(['role' => 'admin']);
        $claim = BusinessClaim::create([
            'type' => 'claim', 'business_id' => $business->id,
            'contact_name' => 'Pat Owner', 'contact_role' => 'manager', 'contact_email' => 'pat@example.com',
            'business_name' => 'Six Hundred Downtown', 'phone' => '937-555-0199',
            'address' => '100 S Main St', 'city' => 'Bellefontaine', 'state' => 'OH', 'zip' => '43311',
            'website' => 'https://600downtown.com', 'description' => 'World-champion pizza.',
        ]);

        $this->actingAs($admin)->get("/admin/business-claims/{$claim->id}/edit")
            ->assertOk()
            ->assertSee('What they want changed')
            ->assertSee('937-555-0199')
            ->assertSee('Open listing');
    }

    public function test_contact_page_and_menu_point_owners_to_the_claim_form(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('Own or manage a downtown business?')
            ->assertSee('id="listing-hint"', false);

        // Contact is a dropdown with Claim Your Business, and More comes after it.
        $html = $this->get('/')->getContent();
        $nav = substr($html, strpos($html, '<span>Plan a Visit</span>'));
        $this->assertLessThan(strpos($nav, '<span>More</span>'), strpos($nav, '<span>Contact</span>'));
        $this->assertStringContainsString(route('business-claims.create'), $nav);
    }

    public function test_verified_owner_still_reaches_the_portal(): void
    {
        $user = User::factory()->create(['role' => 'business_owner']);

        $this->actingAs($user)->get(route('business.dashboard'))->assertOk();
    }
}
