@props(['destination', 'showPick' => true])
@php($d = $destination)
<article {{ $attributes->merge(['class' => 'dest-card']) }}>
    <div class="media">
        <img src="{{ $d->cover_url }}" alt="{{ $d->images->first()?->alt_text ?? $d->name }}" loading="lazy" data-fallback>
        <span class="tag">{{ $d->category->name }}</span>
        <div class="actions">
            <livewire:traveler.favorite.favorite-button :destination-id="$d->id" :key="'fav-'.$d->id" />
            @if ($showPick && $d->hasCoordinates())
                <livewire:public.planner.trip-pick-button :destination-id="$d->id" variant="icon" :key="'pick-'.$d->id" />
            @endif
        </div>
        <div class="media-foot">
            <span><x-icon name="pin"/> {{ $d->zone_label }}</span>
            @if (! is_null($d->rating_avg ?? null))
                <span><x-icon name="star"/> {{ number_format($d->rating_avg, 1) }}</span>
            @endif
        </div>
    </div>
    <h3><a class="stretched" href="{{ route('destination.detail', $d->slug) }}">{{ $d->name }}</a></h3>
    <div class="meta">
        <span><x-icon name="wallet"/> {{ $d->price_label }}</span>
        <span><x-icon name="clock"/> ±{{ $d->visit_label }}</span>
    </div>
    <p>{{ $d->description }}</p>
</article>
