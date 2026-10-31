<div>
    <div class="cat-tabs">
        <div class="wrap" role="tablist">
            <button type="button" wire:click="$set('category', '')" @class(['active' => ! $active]) role="tab">
                <x-icon name="grid"/> Semua <sup>{{ $categories->sum('destinations_count') }}</sup>
            </button>
            @foreach ($categories as $c)
                <button type="button" wire:click="selectCategory('{{ $c->slug }}')" @class(['active' => $active?->id === $c->id]) role="tab">
                    <x-icon :name="$c->icon"/> {{ $c->name }} <sup>{{ $c->destinations_count }}</sup>
                </button>
            @endforeach
        </div>
        <div class="loading-bar" wire:loading></div>
    </div>

    <section class="section">
        <div class="wrap">
            <div class="cat-intro">
                <div>
                    <span class="eyebrow" style="color:var(--brass)">{{ $active ? 'Kategori' : 'Seluruh kawasan' }}</span>
                    <h2 class="display display-lg" style="margin:14px 0 0">{{ $active?->name ?? 'Semua Destinasi' }}</h2>
                </div>
                <p class="lede muted" style="margin:0">{{ $active?->description ?? 'Lima wajah Sanur — alam, kuliner, aktivitas, wellness, dan event lokal — dalam satu tempat yang terkurasi.' }}</p>
            </div>

            @if ($destinations->isEmpty())
                <div class="empty">
                    <x-ornament/>
                    <h3>Belum ada destinasi pada kategori ini</h3>
                    <p>Coba pilih kategori lain atau lihat semua destinasi di kawasan Sanur.</p>
                    <button class="btn btn-dark" type="button" wire:click="$set('category', '')">Lihat semua destinasi</button>
                </div>
            @else
                <div class="cards-grid" wire:loading.class="opacity-50">
                    @foreach ($destinations as $destination)
                        <x-destination-card :destination="$destination" wire:key="ex-{{ $destination->id }}"/>
                    @endforeach
                </div>
                <x-pager :paginator="$destinations" :livewire="true"/>
            @endif
        </div>
    </section>
</div>
