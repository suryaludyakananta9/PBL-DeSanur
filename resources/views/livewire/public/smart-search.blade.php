<div class="search-layout">
    <aside class="filter-panel">
        <h3>Saring</h3>
        <label class="field">
            <span>Kategori</span>
            <select class="select" wire:model.live="category">
                <option value="">Semua kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->slug }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="field">
            <span>Rentang harga (Rp)</span>
            <div class="price-row">
                <input class="input" type="number" min="0" step="5000" placeholder="Min" wire:model.live.debounce.500ms="priceMin">
                <input class="input" type="number" min="0" step="5000" placeholder="Maks" wire:model.live.debounce.500ms="priceMax">
            </div>
            @error('priceMin')<small class="error-text">{{ $message }}</small>@enderror
            @error('priceMax')<small class="error-text">{{ $message }}</small>@enderror
            <small class="muted" style="font-size:13px">Destinasi tanpa data harga tidak ikut saat filter harga dipakai.</small>
        </div>
        <div class="field">
            <span>Minat</span>
            <div class="chips">
                @foreach ($interestOptions as $key => $label)
                    <button type="button" wire:click="toggleInterest('{{ $key }}')" @class(['chip', 'is-on' => in_array($key, $interests, true)])>{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <label class="field">
            <span>Urutkan</span>
            <select class="select" wire:model.live="sort">
                <option value="relevan">Kategori</option>
                <option value="termurah">Harga termurah</option>
                <option value="termahal">Harga tertinggi</option>
                <option value="nama">Nama A–Z</option>
            </select>
        </label>
        @if ($hasFilter)
            <button type="button" class="btn btn-outline btn-sm" wire:click="resetFilters">Atur ulang filter</button>
        @endif
    </aside>

    <div>
        <label class="search-bar">
            <x-icon name="search"/>
            <span class="sr-only">Kata kunci</span>
            <input type="search" placeholder="Cari pantai, warung, spa, festival…" wire:model.live.debounce.400ms="q" autocomplete="off">
        </label>
        <div class="loading-bar" wire:loading style="margin:-30px 0 28px"></div>

        <div class="result-line">
            <span><strong style="color:var(--ink)">{{ $destinations->total() }}</strong> destinasi ditemukan</span>
            @if ($q !== '')<span>untuk “{{ $q }}”</span>@endif
        </div>

        @if ($destinations->isEmpty())
            <div class="empty">
                <x-ornament/>
                <h3>Tidak ditemukan destinasi yang sesuai</h3>
                <p>Coba ubah kriteria: gunakan kata kunci lain, perlebar rentang harga, atau kurangi minat yang dipilih.</p>
                <button class="btn btn-dark" type="button" wire:click="resetFilters">Atur ulang pencarian</button>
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
