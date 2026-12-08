{{--
    Reusable hero banner for inner pages: background photo, dark gradient overlay,
    breadcrumb, title, subtitle. Used by About, Services, News, etc.
--}}
@props([
    // `image` is a placeholder path under public/images; `imageUrl` is a
    // ready URL, which is what a stored image gives. One or the other.
    'image' => null,
    'imageUrl' => null,
    'title',
    'subtitle' => null,
    'breadcrumb' => [],
    'badge' => null,
    'badgeColor' => 'primary',
    'titleLine2' => null,
    'imagePosition' => 'object-left',
])

{{-- Phones show the whole banner as a strip with the text on a navy band
     under it: a 3:1 photo stretched behind the text was cut to a slice.
     From sm up the photo sits behind the text as before. --}}
<section class="relative overflow-hidden bg-navy-950 sm:min-h-[420px] sm:bg-transparent">
    <div class="relative aspect-[3/1] sm:absolute sm:inset-0 sm:aspect-auto">
        @if($imageUrl)
            <img
                src="{{ $imageUrl }}"
                alt=""
                width="2170" height="725"
                fetchpriority="high"
                class="h-full w-full object-cover sm:object-right-top"
            >
        @else
            <x-picture
                :path="$image"
                alt=""
                width="1600" height="535"
                :eager="true"
                :hero="true"
                class="h-full w-full object-cover sm:object-right-top"
            />
        @endif
        <div class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-navy-950 to-transparent sm:hidden"></div>
        <div class="absolute inset-0 hidden bg-gradient-to-r from-navy-950/70 via-navy-900/35 to-transparent sm:block"></div>
    </div>

    <div class="relative mx-auto max-w-7xl px-4 pb-10 pt-4 sm:px-6 sm:py-32 lg:px-8 lg:py-36">
        @if(count($breadcrumb))
            <nav aria-label="Fil d'Ariane" class="mb-4 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-300">
                @foreach ($breadcrumb as $i => $crumb)
                    @if($i > 0)
                        <span aria-hidden="true" class="shrink-0">&rsaquo;</span>
                    @endif
                    @if(!empty($crumb['url']) && !$loop->last)
                        <a href="{{ $crumb['url'] }}" class="shrink-0 whitespace-nowrap hover:text-white">{{ $crumb['label'] }}</a>
                    @else
                        <span class="whitespace-nowrap text-white">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        @if($badge)
            <x-category-badge :color="$badgeColor" position="inline" class="mb-4">{{ $badge }}</x-category-badge>
        @endif

        <h1 class="max-w-2xl text-3xl font-bold leading-tight text-white sm:text-4xl">
            {{ $title }}
            @if($titleLine2)
                <span class="mt-1 block text-2xl font-bold sm:text-3xl">{{ $titleLine2 }}</span>
            @endif
        </h1>

        @if($subtitle)
            <p class="mt-3 max-w-xl text-base text-slate-200">{{ $subtitle }}</p>
        @endif
    </div>
</section>
