<a href="{{ route('planner.index') }}" @class(['trip-fab', 'is-empty' => $count === 0]) aria-label="{{ __('Buka Trip Planner') }}">
    <span class="count">{{ $count }}</span>
    <span>{{ __('destinasi di Trip Planner') }}</span>
    <x-icon name="arrow"/>
</a>
