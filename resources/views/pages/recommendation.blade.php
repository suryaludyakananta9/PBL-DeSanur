@extends('layouts.app')
@section('title', __('Rekomendasi'))
@section('tone', 'dark')
@section('content')
<x-page-hero :image="config('desanur.page_images.recommendation')" :eyebrow="__('REKOMENDASI')" :title="__('UNTUKMU')" :tagline="__('Destinasi yang paling sesuai dengan waktu, budget, lokasi, dan minatmu')" :short="true"/>

<section class="section" id="hasil">
    <div class="wrap reco-layout">
        <form class="reco-form" method="GET" action="{{ route('recommendation') }}#rekomendasi-hasil">
            <div>
                <span class="eyebrow" style="color:var(--brass)">{{ __('Preferensi Wisata') }}</span>
                <h2 class="display display-sm" style="margin:10px 0 0">{{ __('Ceritakan rencanamu') }}</h2>
            </div>

            <div class="field">
                <span>{{ __('Budget per orang') }} <em style="color:#b23a2e;font-style:normal">{{ __('*wajib') }}</em></span>
                <div class="budget-input"><span>Rp</span><input type="number" id="reco-budget" aria-label="{{ __('Budget per orang') }}" name="budget" min="0" max="{{ config('desanur.validation.budget_max') }}" step="5000" required value="{{ request('budget', $errors->has('budget') ? '' : 150000) }}" inputmode="numeric"></div>
                @error('budget')<small class="error-text">{{ $message }}</small>@enderror
                <div class="chips" style="margin-top:6px">
                    @foreach ([0 => __('Gratis'), 50000 => __('50rb'), 150000 => __('150rb'), 500000 => __('500rb'), 1500000 => __('1,5jt')] as $v => $l)
                        <button class="chip" type="button" style="height:34px;font-size:13px" data-set-budget="{{ $v }}">{{ $l }}</button>
                    @endforeach
                </div>
            </div>

            <div class="field">
                <span>{{ __('Durasi') }}</span>
                <div class="seg cols-4">
                    <label><input type="radio" name="duration" value="" @checked(! request('duration'))>{{ __('Bebas') }}</label>
                    @foreach ($durations as $key => $label)
                        <label><input type="radio" name="duration" value="{{ $key }}" @checked(request('duration') === $key)>{{ $label }}</label>
                    @endforeach
                </div>
            </div>

            <div class="field">
                <span>{{ __('Lokasi') }}</span>
                <select class="select" name="zone" aria-label="{{ __('Lokasi') }}">
                    <option value="">{{ __('Seluruh kawasan Sanur') }}</option>
                    @foreach ($zones as $key => $z)
                        <option value="{{ $key }}" @selected(request('zone') === $key)>{{ __($z['label']) }} ({{ $z['hint'] }})</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <span>{{ __('Minat') }}</span>
                <div class="chips">
                    @foreach ($interests as $key => $label)
                        <label class="chip"><input type="checkbox" name="interests[]" value="{{ $key }}" @checked(in_array($key, (array) request('interests', [])))>{{ $label }}</label>
                    @endforeach
                </div>
            </div>

            <x-guest-quota :quota="$guestQuota" :action="__('pencarian rekomendasi')"/>
            <button class="btn btn-dark btn-block" type="submit" @disabled($guestQuota && $guestQuota['remaining'] === 0)>{{ __('Tampilkan Rekomendasi') }} <x-icon name="arrow"/></button>
            <p class="rules-note" style="margin:0">{{ __('Rule-based: budget wajib, destinasi tanpa data harga tidak otomatis dianggap sesuai. Skor = minat (35) + budget (25) + durasi (20) + lokasi (20).') }}</p>
        </form>

        <div id="rekomendasi-hasil" class="reco-results" tabindex="-1">
            @if (! $submitted)
                <div class="empty" style="text-align:left;padding:60px">
                    <x-ornament style="color:var(--brass)"/>
                    <h3>{{ __('Rekomendasi muncul di sini') }}</h3>
                    <p style="margin:0">{{ __('Isi budget (wajib), lalu atur durasi, lokasi, dan minat. Sistem mencocokkan preferensimu dengan aturan dan menampilkan alasan singkat untuk setiap destinasi.') }}</p>
                </div>
            @elseif ($gated)
                <div class="empty" style="text-align:left;padding:60px">
                    <x-ornament style="color:var(--brass)"/>
                    <h3>{{ __('Lanjutkan sebagai Wisatawan') }}</h3>
                    <p style="margin:0 0 22px">{{ __('Kuota rekomendasi untuk pengunjung hari ini sudah habis. Login atau daftar gratis untuk mendapatkan rekomendasi tanpa batas, menyimpan favorit, dan menyimpan itinerary.') }}</p>
                    <div style="display:flex;gap:12px;flex-wrap:wrap">
                        <a class="btn btn-dark" href="{{ route('login') }}">Login</a>
                        <a class="btn btn-outline" href="{{ route('register') }}">{{ __('Registrasi') }}</a>
                    </div>
                </div>
            @elseif ($results->isEmpty())
                <div class="empty">
                    <x-ornament/>
                    <h3>{{ __('Tidak ditemukan destinasi yang sesuai') }}</h3>
                    <p>{{ __('Saran: naikkan budget, pilih durasi lebih panjang, atau kurangi minat yang dipilih.') }}</p>
                    <a class="btn btn-dark" href="{{ route('recommendation') }}">{{ __('Ubah preferensi') }}</a>
                </div>
            @else
                <div class="result-line"><span><strong style="color:var(--ink)">{{ $results->count() }}</strong> {{ __('rekomendasi teratas, diurutkan dari skor kesesuaian tertinggi') }}</span></div>
                @foreach ($results as $r)
                    @php($d = $r['destination'])
                    <article class="reco-item reveal">
                        <a class="thumb" href="{{ route('destination.detail', $d->slug) }}"><img src="{{ $d->cover_url }}" alt="{{ $d->display_name }}" loading="lazy" data-fallback></a>
                        <div>
                            <span class="eyebrow" style="font-size:11px;color:var(--brass)">{{ $d->category->display_name }} · {{ $d->zone_label }}</span>
                            <h3><a href="{{ route('destination.detail', $d->slug) }}">{{ $d->display_name }}</a></h3>
                            <ul>
                                @foreach ($r['reasons'] as $reason)<li><x-icon name="check"/> {{ $reason }}</li>@endforeach
                            </ul>
                            <div class="reco-actions">
                                <livewire:traveler.favorite.favorite-button :destination-id="$d->id" :key="'rf'.$d->id" />
                                @if ($d->hasCoordinates())<livewire:public.planner.trip-pick-button :destination-id="$d->id" :key="'rp'.$d->id" />@endif
                                <a class="link-arrow" href="{{ route('destination.detail', $d->slug) }}">{{ __('Detail') }} <x-icon name="arrow"/></a>
                            </div>
                        </div>
                        <div class="score" style="--p: {{ $r['score'] }}"><span>{{ $r['score'] }}<small>{{ __('skor') }}</small></span></div>
                    </article>
                @endforeach
            @endif
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.querySelectorAll('[data-set-budget]').forEach(b => b.addEventListener('click', () => {
    const i = document.querySelector('input[name=budget]'); i.value = b.dataset.setBudget; i.focus();
}));
</script>
@endpush
