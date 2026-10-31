@props(['image', 'eyebrow' => 'DESA SANUR', 'title', 'tagline' => null, 'short' => false, 'cue' => true])
<section {{ $attributes->merge(['class' => 'page-hero'.($short ? ' short' : '')]) }} data-tone="dark">
    <div class="page-hero-media"><img src="{{ $image }}" alt="" data-fallback></div>
    <div class="page-hero-inner">
        <span class="eyebrow reveal in">{{ $eyebrow }}</span>
        <h1 class="display display-xl split-line in" style="margin:0"><span>{{ $title }}</span></h1>
        @if ($tagline)<p class="tagline reveal in reveal-d2" style="margin:0">{{ $tagline }}</p>@endif
        {{ $slot }}
    </div>
    @if ($cue)<span class="scroll-cue">Gulir</span>@endif
</section>
