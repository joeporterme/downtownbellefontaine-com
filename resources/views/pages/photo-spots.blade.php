@extends('layouts.app')

@section('title', 'Murals & Photo Spots in Downtown Bellefontaine')
@section('description', 'Umbrella Avenue, a pink Dolly Parton phone booth, Bigfoot, giant flowers and America\'s Shortest Street. The best murals and photo spots in Downtown Bellefontaine, Ohio.')

{{-- DRAFT COPY for team review: confirm each spot's location, whether it is
     permanent or seasonal, and photo credits before promoting widely. --}}
@php
    $spots = [
        [
            'slug' => 'umbrella-avenue', 'image' => 'umbrella-avenue', 'tall' => false,
            'name' => 'Umbrella Avenue', 'hook' => 'Look up',
            'text' => 'A canopy of bright umbrellas floats over this brick alley, with seats underneath to take it all in. It is the most colorful shot downtown, and kids think it is magic.',
            'tip' => 'Stand in the middle and shoot straight up for a sky full of color.',
        ],
        [
            'slug' => 'dolly-phone-booth', 'image' => 'dolly-phone-booth', 'tall' => true,
            'name' => 'The Dolly Parton Phone Booth', 'hook' => 'Pick up the pink phone',
            'text' => 'A hot pink phone booth crowned with flowers, made for Dolly fans. Step inside, strike a pose and make the call.',
            'tip' => 'Bring a friend: one inside on the phone, one outside waving.',
        ],
        [
            'slug' => 'bigfoot', 'image' => 'bigfoot-mural', 'tall' => false,
            'name' => 'Bigfoot: As Seen in Bellefontaine', 'hook' => 'Proof he was here',
            'text' => 'Bellefontaine has its very own Bigfoot sighting, painted big enough to fit the whole crew. It is the perfect "we made it" photo for a group trip.',
            'tip' => 'Line everyone up along the wall and give him a wave.',
        ],
        [
            'slug' => 'buzz-and-bloom', 'image' => 'buzz-bloom-alley', 'tall' => false,
            'name' => 'Buzz & Bloom Alley', 'hook' => 'Flowers that never wilt',
            'text' => 'Giant roses, sunflowers and bumblebees climb an entire alley wall. Spring colors all year long, even in January.',
            'tip' => 'Get close to the flowers so they fill the whole frame behind you.',
        ],
        [
            'slug' => 'shortest-street', 'image' => 'shortest-street', 'tall' => false,
            'name' => 'America\'s Shortest Street', 'hook' => 'Stand on all of it at once',
            'text' => 'McKinley Street is about 15 feet long, the shortest street in America. Grab a photo at the mural, then walk the whole street in a few steps.',
            'tip' => 'Point at the green street sign for the classic shot.',
            'credit' => 'Photo: Matt Shiffler',
        ],
        [
            'slug' => 'opera-block', 'image' => 'opera-block', 'tall' => false,
            'name' => 'The Historic Opera Block', 'hook' => 'The prettiest sign downtown',
            'text' => 'A hand-painted "Historic Opera Block" sign tops a restored landmark, with the courthouse clock tower right behind it. Once boarded up, now one of the best views on Main Street.',
            'tip' => 'Step back across the street to fit the sign and the tower together.',
        ],
        [
            'slug' => 'big-chair', 'image' => 'big-chair', 'tall' => true,
            'name' => 'The Big Chair', 'hook' => 'Everyone feels small here',
            'text' => 'An oversized chair that gets dressed up for every season. Climb up, let your feet dangle and tag it #DTOWNBTOWN.',
            'tip' => 'Check back each season to see how it has been decorated.',
        ],
        [
            'slug' => 'syndicate-backyard', 'image' => 'syndicate-backyard', 'tall' => true,
            'name' => 'The Syndicate Backyard', 'hook' => 'Lawn games in the backyard',
            'text' => 'Green turf, giant yard games and a shady pavilion behind The Syndicate. Grab a seat, challenge someone to a round of giant Connect Four and stay awhile.',
            'tip' => 'Snap the scoreboard moment when someone gets four in a row.',
        ],
    ];

    $seasonal = [
        ['image' => 'pumpkin-barrels', 'season' => 'Fall', 'name' => 'Pumpkin Barrels', 'text' => 'Every fall, jack-o\'-lantern barrels pop up in front of downtown shops. Find them all and they glow at night.'],
        ['image' => 'christmas-sleigh', 'season' => 'Holidays', 'name' => 'Ohio\'s Christmas Capital', 'text' => 'Wreaths, a vintage sleigh, and Christmas Capital signs all over downtown from November through Christmas.'],
        ['image' => 'santa-shed', 'season' => 'Holidays', 'name' => 'Santa\'s Shed', 'text' => 'Santa\'s elves keep the little red shed busy all season. Bring your letters and your best smile.'],
    ];
@endphp

@section('content')
<x-page-hero
    eyebrow="Bring your camera"
    title="Murals & Photo Spots"
    subtitle="Umbrellas overhead, a pink phone booth, a Bigfoot sighting and the shortest street in America. Downtown Bellefontaine is made for your camera roll."
    image="/images/photo-spots/main-street-night.jpg" />

<x-breadcrumbs :items="[['label' => 'Home', 'url' => url('/')], ['label' => 'Things to Do', 'url' => route('pages.things-to-do')], ['label' => 'Murals & Photo Spots']]" />

{{-- Intro + jump list --}}
<section class="py-12 md:py-16 bg-theme-primary">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl sm:text-4xl font-bold text-theme-primary leading-tight">The most photogenic small town in Ohio</h2>
        <p class="text-theme-secondary text-lg mt-4 leading-relaxed">
            Every spot below is a short walk from the next, so you can see them all in an afternoon.
            Park once, grab a coffee, and make a photo walk out of it.
        </p>
        <nav class="mt-8 flex flex-wrap justify-center gap-2" aria-label="Jump to a photo spot">
            @foreach($spots as $s)
                <a href="#{{ $s['slug'] }}" class="px-4 py-2 rounded-full text-sm font-medium bg-theme-secondary text-theme-secondary border border-theme hover:bg-primary-600 hover:text-white hover:border-primary-600 transition-colors">{{ $s['name'] }}</a>
            @endforeach
        </nav>
    </div>
</section>

{{-- The spots --}}
<section class="pb-16 bg-theme-primary">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14 md:space-y-20">
        @foreach($spots as $i => $s)
            <article id="{{ $s['slug'] }}" class="scroll-mt-28 grid md:grid-cols-2 gap-8 lg:gap-14 items-center">
                <a href="/images/photo-spots/{{ $s['image'] }}.jpg" data-lightbox data-lightbox-group="photo-spots" data-lightbox-caption="{{ $s['name'] }}"
                   class="relative block group {{ $i % 2 ? 'md:order-2' : '' }}">
                    <img src="/images/photo-spots/{{ $s['image'] }}.jpg" alt="{{ $s['name'] }} in Downtown Bellefontaine" loading="lazy"
                         class="w-full rounded-2xl shadow-xl object-cover {{ $s['tall'] ? 'aspect-[4/5] max-h-[620px]' : 'aspect-[4/3]' }} transition-transform duration-500 group-hover:scale-[1.01]">
                    <span class="absolute -top-4 {{ $i % 2 ? '-right-2 md:-right-4' : '-left-2 md:-left-4' }} w-12 h-12 rounded-full bg-accent-500 text-white font-black text-lg flex items-center justify-center shadow-lg ring-4 ring-white dark:ring-gray-900">{{ $i + 1 }}</span>
                    @isset($s['credit'])
                        <span class="absolute bottom-2 right-2 text-[11px] text-white/90 bg-black/40 px-2 py-0.5 rounded-md">{{ $s['credit'] }}</span>
                    @endisset
                </a>
                <div class="{{ $i % 2 ? 'md:order-1' : '' }}">
                    <span class="font-display text-2xl sm:text-3xl text-accent-500">{{ $s['hook'] }}</span>
                    <h3 class="text-2xl sm:text-3xl font-bold text-theme-primary mt-1 mb-4">{{ $s['name'] }}</h3>
                    <p class="text-theme-secondary text-lg leading-relaxed">{{ $s['text'] }}</p>
                    <p class="mt-5 flex items-start gap-3 bg-theme-secondary border border-theme rounded-xl p-4 text-sm text-theme-secondary">
                        <i class="fa-duotone fa-light fa-camera-retro text-primary-500 text-lg mt-0.5"></i>
                        <span><span class="font-semibold text-theme-primary">Photo tip:</span> {{ $s['tip'] }}</span>
                    </p>
                </div>
            </article>
        @endforeach
    </div>
</section>

{{-- Seasonal --}}
<section class="py-16 bg-theme-secondary">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="font-display text-2xl sm:text-3xl text-accent-500">Come back every season</span>
            <h2 class="text-2xl sm:text-3xl font-bold text-theme-primary mt-1 mb-3">Seasonal photo stops</h2>
            <p class="text-theme-secondary text-lg">Downtown dresses up for fall and goes all out for Christmas. After all, this is Ohio's Christmas Capital.</p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($seasonal as $s)
                <a href="/images/photo-spots/{{ $s['image'] }}.jpg" data-lightbox data-lightbox-group="photo-spots-seasonal" data-lightbox-caption="{{ $s['name'] }}"
                   class="bg-theme-primary rounded-2xl overflow-hidden border border-theme shadow-sm card-hover block">
                    <div class="relative">
                        <img src="/images/photo-spots/{{ $s['image'] }}.jpg" alt="{{ $s['name'] }}" loading="lazy" class="w-full aspect-[4/3] object-cover">
                        <span class="absolute top-3 left-3 text-[11px] font-bold uppercase tracking-wider bg-accent-500 text-white px-2 py-1 rounded-md">{{ $s['season'] }}</span>
                    </div>
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-theme-primary">{{ $s['name'] }}</h3>
                        <p class="text-theme-secondary text-sm mt-1 leading-relaxed">{{ $s['text'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>
        <p class="text-center mt-8">
            <a href="https://ohiochristmascapital.com/" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-primary-700 dark:text-primary-300 font-semibold hover:underline">
                Plan a holiday visit at ohiochristmascapital.com <i class="fa-duotone fa-light fa-arrow-up-right-from-square text-xs"></i>
            </a>
        </p>
    </div>
</section>

{{-- Share + plan --}}
<section class="py-16 bg-primary-800 dark:bg-primary-950 text-white relative overflow-hidden">
    <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="font-display text-3xl text-accent-300">Tag us</span>
        <h2 class="text-3xl sm:text-4xl font-black uppercase tracking-tight mt-1">#DTOWNBTOWN</h2>
        <p class="text-primary-100 text-lg mt-4 max-w-2xl mx-auto">Share your favorite shots with #DTOWNBTOWN and help other people find their way to Bellefontaine.</p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center mt-8">
            <a href="{{ route('pages.map') }}" class="inline-flex items-center justify-center gap-2 px-7 py-3 bg-accent-500 hover:bg-accent-400 text-white font-semibold rounded-full transition-colors">
                <i class="fa-duotone fa-light fa-map-location-dot"></i> Find them on the map
            </a>
            <a href="{{ route('pages.plan-a-visit') }}" class="inline-flex items-center justify-center gap-2 px-7 py-3 bg-white/10 border-2 border-white/50 hover:bg-white hover:text-primary-800 font-semibold rounded-full transition-colors">
                <i class="fa-duotone fa-light fa-compass"></i> Plan your visit
            </a>
        </div>
    </div>
</section>
@endsection
