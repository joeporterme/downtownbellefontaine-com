@extends('layouts.app')

@section('title', 'Claim or Add Your Business')
@section('description', 'Own or manage a business in Downtown Bellefontaine? Claim your listing in the business directory to update it, or ask to have your business added.')

@php
    $input = 'w-full px-4 py-2.5 rounded-lg border border-theme bg-theme-primary text-theme-primary placeholder-gray-400 dark:placeholder-gray-500 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-colors';
    $label = 'block text-sm font-medium text-theme-secondary mb-1.5';
    $type = old('type', $selected ? 'claim' : (request('new') ? 'new' : 'claim'));
    // Old input wins over the selected listing's details.
    $val = fn ($field) => old($field, $prefill[$field] ?? '');
    $checkedCats = array_map('intval', old('categories', $prefill['categories'] ?? []));
@endphp

@section('content')
<x-page-hero
    eyebrow="For Downtown Businesses"
    title="Claim Your Business"
    subtitle="Keep your listing in the Downtown Bellefontaine directory accurate, or ask us to add your business."
    image="/images/home/downtown-bellefontaine-1.jpg"
    height="py-16 sm:py-24" />

<section class="py-12 sm:py-16 bg-theme-primary">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

        @if(session('claim_submitted'))
            <div class="bg-theme-secondary rounded-2xl border border-theme p-8 text-center" role="status">
                <div class="w-14 h-14 mx-auto mb-4 rounded-full bg-success-100 dark:bg-success-900/40 flex items-center justify-center">
                    <i class="fa-duotone fa-light fa-circle-check text-2xl text-success-600 dark:text-success-400"></i>
                </div>
                <h2 class="text-2xl font-bold text-theme-primary mb-2">Thanks, we got it!</h2>
                <p class="text-theme-secondary max-w-xl mx-auto">
                    @if(session('claim_submitted') === 'claim')
                        Our team will review your request and update your listing. We'll reach out by email if we have any questions.
                    @else
                        Our team will review your business and get it added to the directory. We'll reach out by email if we have any questions.
                    @endif
                </p>
                <a href="{{ route('businesses.index') }}" class="inline-flex items-center gap-2 mt-6 px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-full transition-colors">
                    <i class="fa-duotone fa-light fa-store"></i> Back to the directory
                </a>
            </div>
        @else

        {{-- How it works --}}
        <ol class="grid sm:grid-cols-3 gap-4 mb-10 text-sm">
            @foreach([
                ['1', 'Find your business', 'Pick your listing, or tell us about a business that isn\'t listed yet.'],
                ['2', 'Check the details', 'Update anything that\'s out of date. Everything is optional except your contact info and business name.'],
                ['3', 'We review it', 'Our team checks the request and updates the directory, usually within a few business days.'],
            ] as [$n, $t, $d])
                <li class="bg-theme-secondary rounded-xl border border-theme p-4">
                    <span class="inline-flex w-7 h-7 rounded-full bg-accent-500 text-white font-bold items-center justify-center mb-2">{{ $n }}</span>
                    <p class="font-semibold text-theme-primary">{{ $t }}</p>
                    <p class="text-theme-tertiary mt-1">{{ $d }}</p>
                </li>
            @endforeach
        </ol>

        @if($errors->any())
            <div class="mb-6 bg-danger-100 dark:bg-danger-900/40 border border-danger-300 dark:border-danger-700 text-danger-700 dark:text-danger-300 px-4 py-3 rounded-lg text-sm" role="alert">
                <p class="flex items-center gap-2 font-medium">
                    <i class="fa-duotone fa-light fa-circle-exclamation"></i>
                    Please fix the following:
                </p>
                <ul class="list-disc list-inside mt-2 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('business-claims.store') }}" enctype="multipart/form-data" class="space-y-8" id="claim-form"
              data-prefill-url="{{ url('/claim-your-business/listing') }}">
            @csrf
            <x-form-spam-fields />

            {{-- Step 1: which business --}}
            <fieldset class="bg-theme-secondary rounded-2xl border border-theme p-6 sm:p-8">
                <legend class="sr-only">Your business</legend>
                <h2 class="text-xl font-bold text-theme-primary mb-4">Is your business already in the directory?</h2>

                <div class="grid sm:grid-cols-2 gap-3 mb-5">
                    @foreach(['claim' => ['Yes, claim my listing', 'fa-badge-check'], 'new' => ['No, add my business', 'fa-circle-plus']] as $value => [$text, $icon])
                        <label class="flex items-center gap-3 p-4 rounded-xl border-2 cursor-pointer transition-colors border-theme has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 dark:has-[:checked]:bg-primary-900/30">
                            <input type="radio" name="type" value="{{ $value }}" class="text-primary-600 focus:ring-primary-500" @checked($type === $value) data-claim-type>
                            <i class="fa-duotone fa-light {{ $icon }} text-primary-500 text-lg"></i>
                            <span class="font-semibold text-theme-primary">{{ $text }}</span>
                        </label>
                    @endforeach
                </div>

                <div data-show-for="claim" @class(['hidden' => $type !== 'claim'])>
                    <label for="business_id" class="{{ $label }}">Choose your business <span class="text-danger-500">*</span></label>
                    <select id="business_id" name="business_id" class="{{ $input }}" data-business-select>
                        <option value="">Select a business…</option>
                        @foreach($businesses as $b)
                            <option value="{{ $b->id }}" @selected((int) old('business_id', $selected?->id) === $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-theme-tertiary mt-1.5" data-prefill-status>We'll fill in what's listed now so you only change what's different.</p>
                </div>
            </fieldset>

            {{-- Step 2: about you --}}
            <fieldset class="bg-theme-secondary rounded-2xl border border-theme p-6 sm:p-8">
                <legend class="sr-only">About you</legend>
                <h2 class="text-xl font-bold text-theme-primary mb-1">About you</h2>
                <p class="text-sm text-theme-tertiary mb-5">So we can confirm the request. This isn't shown on the website.</p>
                <div class="grid sm:grid-cols-2 gap-5">
                    <div>
                        <label for="contact_name" class="{{ $label }}">Your name <span class="text-danger-500">*</span></label>
                        <input type="text" id="contact_name" name="contact_name" required maxlength="255" value="{{ old('contact_name') }}" class="{{ $input }}" autocomplete="name">
                    </div>
                    <div>
                        <label for="contact_role" class="{{ $label }}">Your role <span class="text-danger-500">*</span></label>
                        <select id="contact_role" name="contact_role" required class="{{ $input }}">
                            @foreach(\App\Models\BusinessClaim::ROLES as $key => $role)
                                <option value="{{ $key }}" @selected(old('contact_role', 'owner') === $key)>{{ $role }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="contact_email" class="{{ $label }}">Your email <span class="text-danger-500">*</span></label>
                        <input type="email" id="contact_email" name="contact_email" required maxlength="255" value="{{ old('contact_email') }}" class="{{ $input }}" autocomplete="email">
                    </div>
                    <div>
                        <label for="contact_phone" class="{{ $label }}">Your phone</label>
                        <input type="tel" id="contact_phone" name="contact_phone" maxlength="30" value="{{ old('contact_phone') }}" class="{{ $input }}" autocomplete="tel">
                    </div>
                </div>
            </fieldset>

            {{-- Step 3: listing details --}}
            <fieldset class="bg-theme-secondary rounded-2xl border border-theme p-6 sm:p-8">
                <legend class="sr-only">Listing details</legend>
                <h2 class="text-xl font-bold text-theme-primary mb-1">Listing details</h2>
                <p class="text-sm text-theme-tertiary mb-5">What visitors will see in the directory.</p>

                <div class="space-y-5">
                    <div>
                        <label for="business_name" class="{{ $label }}">Business name <span class="text-danger-500">*</span></label>
                        <input type="text" id="business_name" name="business_name" required maxlength="255" value="{{ $val('business_name') }}" class="{{ $input }}" data-prefill>
                    </div>

                    <div>
                        <span class="{{ $label }}">Categories</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($categories as $cat)
                                <label class="flex items-center gap-2 text-sm text-theme-secondary">
                                    <input type="checkbox" name="categories[]" value="{{ $cat->id }}" class="rounded text-primary-600 focus:ring-primary-500" @checked(in_array($cat->id, $checkedCats, true)) data-category>
                                    {{ $cat->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-6 gap-5">
                        <div class="sm:col-span-6">
                            <label for="address" class="{{ $label }}">Street address</label>
                            <input type="text" id="address" name="address" maxlength="255" value="{{ $val('address') }}" class="{{ $input }}" autocomplete="street-address" data-prefill>
                        </div>
                        <div class="sm:col-span-3">
                            <label for="city" class="{{ $label }}">City</label>
                            <input type="text" id="city" name="city" maxlength="100" value="{{ old('city', $prefill['city'] ?? 'Bellefontaine') }}" class="{{ $input }}" data-prefill>
                        </div>
                        <div class="sm:col-span-1">
                            <label for="state" class="{{ $label }}">State</label>
                            <input type="text" id="state" name="state" maxlength="2" value="{{ old('state', $prefill['state'] ?? 'OH') }}" class="{{ $input }} uppercase" data-prefill>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="zip" class="{{ $label }}">ZIP</label>
                            <input type="text" id="zip" name="zip" maxlength="10" value="{{ old('zip', $prefill['zip'] ?? '43311') }}" class="{{ $input }}" inputmode="numeric" data-prefill>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label for="phone" class="{{ $label }}">Business phone</label>
                            <input type="tel" id="phone" name="phone" maxlength="30" value="{{ $val('phone') }}" class="{{ $input }}" data-prefill>
                        </div>
                        <div>
                            <label for="email" class="{{ $label }}">Business email</label>
                            <input type="email" id="email" name="email" maxlength="255" value="{{ $val('email') }}" class="{{ $input }}" data-prefill>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="website" class="{{ $label }}">Website</label>
                            <input type="url" id="website" name="website" maxlength="255" value="{{ $val('website') }}" class="{{ $input }}" placeholder="https://" data-prefill>
                        </div>
                        @foreach(['facebook_url' => ['Facebook', 'fa-facebook'], 'instagram_url' => ['Instagram', 'fa-instagram'], 'tiktok_url' => ['TikTok', 'fa-tiktok'], 'x_url' => ['X (Twitter)', 'fa-x-twitter']] as $field => [$name, $icon])
                            <div>
                                <label for="{{ $field }}" class="{{ $label }}"><i class="fa-brands {{ $icon }} text-primary-500 mr-1"></i> {{ $name }}</label>
                                <input type="url" id="{{ $field }}" name="{{ $field }}" maxlength="255" value="{{ $val($field) }}" class="{{ $input }}" placeholder="https://" data-prefill>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label for="description" class="{{ $label }}">About the business</label>
                        <textarea id="description" name="description" rows="5" maxlength="3000" class="{{ $input }}" placeholder="What you offer and what makes you a downtown favorite." data-prefill>{{ $val('description') }}</textarea>
                    </div>

                    <div>
                        <label for="hours" class="{{ $label }}">Hours</label>
                        <textarea id="hours" name="hours" rows="3" maxlength="1000" class="{{ $input }}" placeholder="Mon to Fri 10 AM to 6 PM&#10;Sat 10 AM to 4 PM&#10;Closed Sunday">{{ old('hours') }}</textarea>
                    </div>
                </div>
            </fieldset>

            {{-- Step 4: images + notes --}}
            <fieldset class="bg-theme-secondary rounded-2xl border border-theme p-6 sm:p-8">
                <legend class="sr-only">Images and notes</legend>
                <h2 class="text-xl font-bold text-theme-primary mb-1">Logo and photo <span class="text-sm font-normal text-theme-tertiary">(optional)</span></h2>
                <p class="text-sm text-theme-tertiary mb-5">Our team may use its own photography so the directory looks consistent.</p>
                <div class="grid sm:grid-cols-2 gap-5">
                    <div>
                        <label for="logo" class="{{ $label }}">Logo</label>
                        <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" class="block w-full text-sm text-theme-secondary file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-primary-50 file:text-primary-700 dark:file:bg-primary-900/40 dark:file:text-primary-300">
                        <p class="text-xs text-theme-tertiary mt-1.5">PNG with a transparent background is best. Up to 10 MB.</p>
                    </div>
                    <div>
                        <label for="featured_image" class="{{ $label }}">Featured photo</label>
                        <input type="file" id="featured_image" name="featured_image" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-theme-secondary file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-primary-50 file:text-primary-700 dark:file:bg-primary-900/40 dark:file:text-primary-300">
                        <p class="text-xs text-theme-tertiary mt-1.5">A wide photo of your storefront, space or products. Up to 15 MB.</p>
                    </div>
                </div>

                <div class="mt-6">
                    <label for="notes" class="{{ $label }}">Anything else we should know?</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="2000" class="{{ $input }}">{{ old('notes') }}</textarea>
                </div>
            </fieldset>

            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-8 py-3 bg-accent-500 hover:bg-accent-400 text-white font-semibold rounded-full transition-colors">
                    <i class="fa-duotone fa-light fa-paper-plane"></i> Send for review
                </button>
                <p class="text-xs text-theme-tertiary">Nothing changes on the website until our team reviews it.</p>
            </div>
        </form>
        @endif
    </div>
</section>

@unless(session('claim_submitted'))
@push('scripts')
<script>
(function () {
    var form = document.getElementById('claim-form');
    if (!form) return;
    var select = form.querySelector('[data-business-select]');
    var status = form.querySelector('[data-prefill-status]');
    var claimBox = form.querySelector('[data-show-for="claim"]');

    function currentType() {
        var r = form.querySelector('[data-claim-type]:checked');
        return r ? r.value : 'claim';
    }
    function syncType() {
        var claim = currentType() === 'claim';
        claimBox.classList.toggle('hidden', !claim);
        select.required = claim;
    }
    form.querySelectorAll('[data-claim-type]').forEach(function (r) { r.addEventListener('change', syncType); });
    syncType();

    // Picking a listing fills in what's there now, so people only change what's different.
    select.addEventListener('change', function () {
        if (!select.value) return;
        status.textContent = 'Loading the current listing…';
        fetch(form.dataset.prefillUrl + '/' + encodeURIComponent(select.value), { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
            .then(function (data) {
                form.querySelectorAll('[data-prefill]').forEach(function (el) {
                    if (el.name in data) el.value = data[el.name] || (el.name === 'city' ? 'Bellefontaine' : el.name === 'state' ? 'OH' : '');
                });
                var cats = (data.categories || []).map(String);
                form.querySelectorAll('[data-category]').forEach(function (c) { c.checked = cats.indexOf(c.value) !== -1; });
                status.textContent = 'Filled in from the current listing. Change anything that is out of date.';
            })
            .catch(function () { status.textContent = 'Couldn\'t load the listing. You can still fill in the form.'; });
    });
})();
</script>
@endpush
@endunless
@endsection
