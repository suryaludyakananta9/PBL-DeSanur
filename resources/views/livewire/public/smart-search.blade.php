<div class="search-layout">
    <aside class="filter-panel">
        <h3>{{ __('Saring') }}</h3>
        <label class="field">
            <span>{{ __('Kategori') }}</span>
            <select class="select" wire:model.live="category">
                <option value="">{{ __('Semua kategori') }}</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->slug }}">{{ $c->display_name }}</option>
                @endforeach
            </select>
        </label>
        <div class="field">
            <span>{{ __('Rentang harga (Rp)') }}</span>
            <div class="price-row">
                <input class="input" type="number" min="0" max="{{ config('desanur.validation.price_max') }}" step="5000" placeholder="{{ __('Min') }}" wire:model.live.debounce.500ms="priceMin">
                <input class="input" type="number" min="0" max="{{ config('desanur.validation.price_max') }}" step="5000" placeholder="{{ __('Maks') }}" wire:model.live.debounce.500ms="priceMax">
            </div>
            @error('priceMin')<small class="error-text">{{ $message }}</small>@enderror
            @error('priceMax')<small class="error-text">{{ $message }}</small>@enderror
            <small class="muted" style="font-size:13px">{{ __('Destinasi tanpa data harga tidak ikut saat filter harga dipakai.') }}</small>
        </div>
        <div class="field">
            <span>{{ __('Minat') }}</span>
            <div class="chips">
                @foreach ($interestOptions as $key => $label)
                    <button type="button" wire:click="toggleInterest('{{ $key }}')" @class(['chip', 'is-on' => in_array($key, $interests, true)])>{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <label class="field">
            <span>{{ __('Urutkan') }}</span>
            <select class="select" wire:model.live="sort">
                <option value="relevan">{{ __('Kategori') }}</option>
                <option value="termurah">{{ __('Harga termurah') }}</option>
                <option value="termahal">{{ __('Harga tertinggi') }}</option>
                <option value="nama">{{ __('Nama A–Z') }}</option>
            </select>
        </label>
        @if ($hasFilter)
            <button type="button" class="btn btn-outline btn-sm" wire:click="resetFilters">{{ __('Atur ulang filter') }}</button>
        @endif
    </aside>

    <div>
        <label class="search-bar">
            <x-icon name="search"/>
            <span class="sr-only">{{ __('Kata kunci') }}</span>
            <input type="search" placeholder="{{ __('Cari pantai, warung, spa, festival…') }}" wire:model.live.debounce.400ms="q" autocomplete="off" maxlength="{{ config('desanur.validation.search_max_length') }}">
        </label>
        @error('q')<small class="error-text" style="display:block;margin:-18px 0 18px">{{ $message }}</small>@enderror
        <div class="loading-bar" wire:loading style="margin:-30px 0 28px"></div>

        <div class="result-line">
            <span><strong style="color:var(--ink)">{{ $destinations->total() }}</strong> {{ __('destinasi ditemukan') }}</span>
            @if ($q !== '')<span>{{ __('untuk “:q”', ['q' => $q]) }}</span>@endif
        </div>

        @if ($destinations->isEmpty())
            <div class="empty">
                <x-ornament/>
                <h3>{{ __('Tidak ditemukan destinasi yang sesuai') }}</h3>
                <p>{{ __('Coba ubah kriteria: gunakan kata kunci lain, perlebar rentang harga, atau kurangi minat yang dipilih.') }}</p>
                <button class="btn btn-dark" type="button" wire:click="resetFilters">{{ __('Atur ulang pencarian') }}</button>
            </div>
        @else
            <div class="cards-grid" wire:loading.class="opacity-50">
                @foreach ($destinations as $destination)
                    <x-destination-card :destination="$destination" wire:key="s-{{ $destination->id }}"/>
                @endforeach
            </div>
            <x-pager :paginator="$destinations" :livewire="true"/>
        @endif
    </div>
</div>
