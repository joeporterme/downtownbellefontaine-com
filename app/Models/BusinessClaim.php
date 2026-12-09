<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A "claim / add your business" request from the public form. It is a review
 * queue only: it never changes a live listing by itself.
 */
class BusinessClaim extends Model
{
    public const TYPES = [
        'claim' => 'Claim / update listing',
        'new' => 'Add new business',
    ];

    public const STATUSES = [
        'new' => 'New',
        'in_review' => 'In review',
        'completed' => 'Completed',
        'declined' => 'Declined',
    ];

    public const ROLES = [
        'owner' => 'Owner',
        'manager' => 'Manager',
        'employee' => 'Employee',
        'other' => 'Other',
    ];

    /** Listing fields an admin compares against the live listing. */
    public const LISTING_FIELDS = [
        'business_name' => 'Business name',
        'phone' => 'Phone',
        'email' => 'Email',
        'website' => 'Website',
        'facebook_url' => 'Facebook',
        'instagram_url' => 'Instagram',
        'tiktok_url' => 'TikTok',
        'x_url' => 'X',
        'description' => 'Description',
    ];

    protected $fillable = [
        'type', 'business_id',
        'contact_name', 'contact_role', 'contact_email', 'contact_phone',
        'business_name', 'categories', 'address', 'city', 'state', 'zip',
        'phone', 'email', 'website', 'facebook_url', 'instagram_url', 'tiktok_url', 'x_url',
        'description', 'hours', 'logo', 'featured_image', 'notes',
        'status', 'internal_notes', 'reviewed_at', 'reviewed_by',
        'is_spam', 'spam_score', 'spam_reasons', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'categories' => 'array',
        'spam_reasons' => 'array',
        'is_spam' => 'boolean',
        'spam_score' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeUnread($query)
    {
        return $query->where('status', 'new')->where('is_spam', false);
    }

    public function isClaim(): bool
    {
        return $this->type === 'claim';
    }

    /** @return \Illuminate\Support\Collection<int, string> */
    public function categoryNames()
    {
        return BusinessCategory::whereIn('id', $this->categories ?? [])->orderBy('name')->pluck('name');
    }

    public function fullAddress(): ?string
    {
        $line2 = trim(implode(' ', array_filter([
            $this->city ? $this->city . ',' : null, $this->state, $this->zip,
        ])), ' ,');

        return collect([$this->address, $line2])->filter()->implode(', ') ?: null;
    }

    /**
     * Submitted vs. live values for a claim, only where they differ.
     *
     * @return array<int, array{label: string, current: ?string, submitted: ?string}>
     */
    public function changes(): array
    {
        $business = $this->business;
        if (! $business) {
            return [];
        }

        $loc = $business->primaryLocation ?? $business->locations->first();
        $current = [
            'business_name' => $business->name,
            'phone' => $business->phone,
            'email' => $business->email,
            'website' => $business->website,
            'facebook_url' => $business->facebook_url,
            'instagram_url' => $business->instagram_url,
            'tiktok_url' => $business->tiktok_url,
            'x_url' => $business->x_url,
            'description' => $business->description,
        ];

        $rows = [];
        foreach (self::LISTING_FIELDS as $field => $label) {
            $rows[] = ['label' => $label, 'current' => $current[$field], 'submitted' => $this->{$field}];
        }

        $rows[] = [
            'label' => 'Address',
            'current' => $loc ? collect([$loc->address, trim("{$loc->city}, {$loc->state} {$loc->zip}", ' ,')])->filter()->implode(', ') : null,
            'submitted' => $this->fullAddress(),
        ];
        $rows[] = [
            'label' => 'Categories',
            'current' => $business->categories->pluck('name')->sort()->implode(', ') ?: null,
            'submitted' => $this->categoryNames()->implode(', ') ?: null,
        ];

        $norm = fn ($v) => strtolower(preg_replace('/\s+/', ' ', trim((string) $v)));

        return array_values(array_filter($rows, fn ($r) => $norm($r['current']) !== $norm($r['submitted'])));
    }
}
