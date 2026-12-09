<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Mail\BusinessClaimSubmission;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessClaim;
use App\Models\SiteSetting;
use App\Services\SpamDetectionService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Public "Claim / add your business" form. Requests are stored for review and
 * emailed to the admins; nothing here changes a live listing.
 */
class BusinessClaimController extends Controller
{
    public function create(Request $request)
    {
        $businesses = Business::approved()->orderBy('name')->get(['id', 'name', 'slug']);
        $categories = BusinessCategory::active()->ordered()->get(['id', 'name']);

        // ?business=slug (from a listing's "Claim this business" button) preselects it.
        $selected = $request->filled('business')
            ? $businesses->firstWhere('slug', $request->query('business'))
            : null;

        return view('pages.claim-business', [
            'businesses' => $businesses,
            'categories' => $categories,
            'selected' => $selected,
            'prefill' => $selected ? $this->listingData(Business::find($selected->id)) : [],
        ]);
    }

    /** Public listing details used to pre-fill the form after picking a business. */
    public function prefill(Business $business)
    {
        abort_unless($business->status === 'approved', 404);

        return response()->json($this->listingData($business));
    }

    public function store(Request $request, SpamDetectionService $spam)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(BusinessClaim::TYPES))],
            'business_id' => [
                'nullable', 'required_if:type,claim',
                Rule::exists('businesses', 'id')->where('status', 'approved'),
            ],
            'contact_name' => 'required|string|max:255',
            'contact_role' => ['required', Rule::in(array_keys(BusinessClaim::ROLES))],
            'contact_email' => 'required|email|max:255',
            'contact_phone' => 'nullable|string|max:30',
            'business_name' => 'required|string|min:2|max:255',
            'categories' => 'nullable|array',
            'categories.*' => 'integer|exists:business_categories,id',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|size:2',
            'zip' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'tiktok_url' => 'nullable|url|max:255',
            'x_url' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:3000',
            'hours' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:2000',
            'logo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:10240',
            'featured_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:15360',
        ], [
            'business_id.required_if' => 'Please choose your business from the list.',
            'business_id.exists' => 'Please choose your business from the list.',
        ]);

        if ($validated['type'] === 'new') {
            $validated['business_id'] = null;
        }

        // Same multi-signal scoring as the contact form. The free-text fields
        // stand in for the "message".
        $nameParts = preg_split('/\s+/', trim($validated['contact_name']), 2);
        $spamResult = $spam->analyze([
            'name' => $validated['contact_name'],
            'first_name' => $nameParts[0] ?? '',
            'last_name' => $nameParts[1] ?? '',
            'email' => $validated['contact_email'],
            'phone' => $validated['contact_phone'] ?? '',
            'message' => trim(implode("\n", array_filter([
                $validated['business_name'],
                $validated['description'] ?? null,
                $validated['notes'] ?? null,
            ]))),
        ], [
            'honeypot' => $request->input('website_url'),
            ...$this->formTiming($request->input('form_token')),
            'ip' => $request->ip(),
        ]);

        // Images only for requests that look real; spam uploads are never kept.
        if (! $spamResult['is_spam']) {
            foreach (['logo' => 'png', 'featured_image' => 'jpg'] as $field => $format) {
                if ($request->hasFile($field)) {
                    $validated[$field] = $this->storeImage($request->file($field), $format);
                }
            }
        } else {
            unset($validated['logo'], $validated['featured_image']);
        }

        // Always store: spam is kept (flagged) for review, never silently dropped.
        $claim = BusinessClaim::create([
            ...$validated,
            'categories' => array_values(array_map('intval', $validated['categories'] ?? [])),
            'state' => isset($validated['state']) ? strtoupper($validated['state']) : null,
            'status' => 'new',
            'is_spam' => $spamResult['is_spam'],
            'spam_score' => $spamResult['score'],
            'spam_reasons' => $spamResult['reasons'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? substr($request->userAgent(), 0, 500) : null,
        ]);

        if (! $spamResult['is_spam']) {
            try {
                $recipients = SiteSetting::current()->businessClaimRecipients();
                if ($recipients) {
                    Mail::to($recipients)->send(new BusinessClaimSubmission($claim->load('business')));
                }
            } catch (\Throwable $e) {
                Log::warning('Business claim mail dispatch failed', [
                    'claim_id' => $claim->id,
                    'error' => $e->getMessage(),
                ]);
            }
        } else {
            Log::info('Business claim flagged as spam; stored but not notified', [
                'claim_id' => $claim->id,
                'spam_score' => $spamResult['score'],
                'spam_reasons' => $spamResult['reasons'],
            ]);
        }

        // Same response either way: never reveal the spam verdict to a bot.
        return redirect()->route('business-claims.create')
            ->with('claim_submitted', $validated['type']);
    }

    /** @return array<string, mixed> */
    protected function listingData(Business $business): array
    {
        $business->loadMissing(['categories', 'locations']);
        $loc = $business->locations->firstWhere('is_primary', true) ?? $business->locations->first();

        return [
            'id' => $business->id,
            'business_name' => $business->name,
            'categories' => $business->categories->pluck('id')->all(),
            'address' => $loc?->address,
            'city' => $loc?->city,
            'state' => $loc?->state,
            'zip' => $loc?->zip,
            'phone' => $business->phone,
            'email' => $business->email,
            'website' => $business->website,
            'facebook_url' => $business->facebook_url,
            'instagram_url' => $business->instagram_url,
            'tiktok_url' => $business->tiktok_url,
            'x_url' => $business->x_url,
            'description' => $business->description,
        ];
    }

    /**
     * Re-encode the upload (drops metadata and anything that isn't pixels) and
     * keep it on the private disk until an admin decides to use it.
     */
    protected function storeImage(UploadedFile $file, string $format): ?string
    {
        try {
            $image = Image::read($file)->scaleDown(2400, 2400);
            $encoded = $format === 'png' ? $image->toPng() : $image->toJpeg(85);
            $path = 'business-claims/' . Str::random(32) . '.' . $format;
            Storage::disk('local')->put($path, (string) $encoded);

            return $path;
        } catch (\Throwable $e) {
            Log::warning('Business claim image could not be processed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Decode the signed load-time token from <x-form-spam-fields>.
     *
     * @return array{token_state: 'ok'|'missing'|'invalid', form_start_time: ?int}
     */
    protected function formTiming(?string $token): array
    {
        if (! $token) {
            return ['token_state' => 'missing', 'form_start_time' => null];
        }

        try {
            $started = Crypt::decryptString($token);
        } catch (DecryptException) {
            return ['token_state' => 'invalid', 'form_start_time' => null];
        }

        return ctype_digit($started)
            ? ['token_state' => 'ok', 'form_start_time' => (int) $started]
            : ['token_state' => 'invalid', 'form_start_time' => null];
    }
}
