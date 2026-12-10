@props(['business', 'icon', 'bg' => 'bg-theme-primary', 'height' => 'h-44', 'website' => false, 'websiteLabel' => 'Visit Website'])

@php
    // Optional direct link (e.g. Stay page: book with the lodging itself).
    $direct = $website && $business->website ? $business->website : null;
@endphp

<div class="{{ $bg }} rounded-xl shadow border border-theme overflow-hidden hover:shadow-lg transition-all duration-300 group flex flex-col">
    <a href="{{ route('businesses.show', $business) }}" class="block flex-1">
        <x-business-card-image :business="$business" :icon="$icon" :height="$height" />

        <div class="p-4 {{ $direct ? 'pb-2' : '' }}">
            <h3 class="text-lg font-semibold text-theme-primary mb-1 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors">{{ $business->name }}</h3>

            @if($business->address)
                <p class="text-theme-tertiary text-sm flex items-center gap-1.5">
                    <i class="fa-duotone fa-light fa-location-dot text-primary-500 flex-shrink-0"></i>
                    <span class="truncate">{{ $business->address }}</span>
                </p>
            @endif
        </div>
    </a>

    @if($direct)
        <div class="px-4 pb-4 pt-1">
            <a href="{{ $direct }}" target="_blank" rel="noopener"
               class="inline-flex w-full items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-accent-500 hover:bg-accent-600 text-white text-sm font-semibold transition-colors">
                {{ $websiteLabel }} <i class="fa-duotone fa-light fa-arrow-up-right-from-square text-xs"></i>
            </a>
        </div>
    @endif
</div>
