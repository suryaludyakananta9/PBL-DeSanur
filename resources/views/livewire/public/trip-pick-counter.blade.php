<a href="{{ route('planner.index') }}" @class(['trip-fab', 'is-empty' => $count === 0]) aria-label="Buka Trip Planner">
    <span class="count">{{ $count }}</span>
    <span>destinasi di Trip Planner</span>
    <x-icon name="arrow"/>
</a>
