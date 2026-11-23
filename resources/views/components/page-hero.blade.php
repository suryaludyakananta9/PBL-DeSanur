@props(['image', 'eyebrow' => null, 'title', 'tagline' => null, 'short' => false, 'cue' => true])
<section {{ $attributes->merge(['class' => 'page-hero'.($short ? ' short' : '')]) }} data-tone="dark">
    <div class="page-hero-media"><img src="{{ \App\Support\Media::url($image) }}" alt="" data-fallback></div>
    <div class="page-hero-inner">
        <span class="eyebrow reveal in">{{ $eyebrow ?? __('DESA SANUR') }}</span>
        {{-- --hero-chars: panjang judul, dipakai CSS agar judul panjang (mis. PERJALANAN) tetap muat di layar HP --}}
        <h1 class="display display-xl split-line in" style="margin:0;--hero-chars: {{ max(5, mb_strlen((string) $title)) }}"><span>{{ $title }}</span></h1>
        @if ($tagline)<p class="tagline reveal in reveal-d2" style="margin:0">{{ $tagline }}</p>@endif
        {{ $slot }}
    </div>
    @if ($cue)<span class="scroll-cue">{{ __('Gulir') }}</span>@endif
</section>
