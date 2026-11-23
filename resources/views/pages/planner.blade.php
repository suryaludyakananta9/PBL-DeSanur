@extends('layouts.app')
@section('title', __('Trip Planner'))
@section('tone', 'dark')
@section('no_fab', true)

@php
    $selectedDuration = old('duration', request('durasi', '3jam'));
    $pickedIds = old('picks', $picks->pluck('id')->all());
@endphp

@section('content')
<x-page-hero :image="config('desanur.page_images.planner')" :eyebrow="__('TRIP PLANNER')" :title="__('RENCANA')" :tagline="__('Susun perjalanan 3 jam, 5 jam, atau 1 hari di Sanur')" :short="true"/>

<section class="section" id="susun">
    <div class="wrap">
        @if (session('planner_error'))
            <div class="alert error" style="margin-bottom:28px">{{ session('planner_error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert error" style="margin-bottom:28px">{{ $errors->first() }}</div>
        @endif
        @if ($draftExists)
            <div class="alert" style="margin-bottom:28px;display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap">
                <span>{{ __('Kamu punya draft itinerary yang belum disimpan.') }}</span>
                <a class="link-arrow" href="{{ route('planner.result') }}">{{ __('Buka draft di peta') }} <x-icon name="arrow"/></a>
            </div>
        @endif

        <form class="planner-shell" method="POST" action="{{ route('planner.generate') }}" data-planner
              data-transfer="{{ $transfer }}" data-default-visit="{{ $defaultVisit }}"
              data-durations='@json(collect($durations)->map(fn ($d) => ['minutes' => $d['minutes'], 'max' => $d['max_stops'], 'label' => __($d['label'])]))'>
            @csrf
            <input type="hidden" name="origin_lat"><input type="hidden" name="origin_lng">

            <aside class="planner-panel" data-tone="dark">
                <div class="step">
                    <div class="step-title"><i>1</i> {{ __('Durasi perjalanan') }}</div>
                    <div class="duration-cards">
                        @foreach ($durations as $key => $d)
                            <label><input type="radio" name="duration" value="{{ $key }}" @checked($selectedDuration === $key)><strong>{{ __($d['label']) }}</strong><small>{{ __(':count menit', ['count' => $d['minutes']]) }}</small></label>
                        @endforeach
                    </div>
                </div>

                <div class="step">
                    <div class="step-title"><i>2</i> {{ __('Budget & waktu mulai') }}</div>
                    <div class="two-col">
                        <label class="field"><span class="label">{{ __('Budget (Rp)') }}</span><input class="input" type="number" name="budget" min="0" max="{{ config('desanur.validation.budget_max') }}" step="5000" required value="{{ old('budget', 200000) }}"></label>
                        <label class="field"><span class="label">{{ __('Mulai pukul') }}</span><input class="input" type="time" name="start" value="{{ old('start', config('desanur.planner.default_start')) }}"></label>
                    </div>
                </div>

                <div class="step">
                    <div class="step-title"><i>3</i> {{ __('Minat & lokasi') }}</div>
                    <div class="chips">
                        @foreach ($interests as $key => $label)
                            <label class="chip"><input type="checkbox" name="interests[]" value="{{ $key }}" @checked(in_array($key, (array) old('interests', [])))>{{ $label }}</label>
                        @endforeach
                    </div>
                    <select class="select" name="zone" style="margin-top:4px" aria-label="{{ __('Lokasi') }}">
                        <option value="">{{ __('Seluruh kawasan Sanur') }}</option>
                        @foreach ($zones as $key => $z)<option value="{{ $key }}" @selected(old('zone') === $key)>{{ __($z['label']) }}</option>@endforeach
                    </select>
                </div>

                <div class="capacity" data-capacity>
                    <div class="capacity-top">
                        <div><span class="label">{{ __('Waktu terpakai') }}</span><br><strong data-cap-used>0</strong> <span style="opacity:.7">/ <span data-cap-limit>180</span> {{ __('mnt') }}</span></div>
                        <div style="text-align:right"><span class="label">{{ __('Destinasi') }}</span><br><strong data-cap-count>0</strong> <span style="opacity:.7">/ <span data-cap-max>3</span></span></div>
                    </div>
                    <div class="capacity-bar"><span data-cap-bar style="width:0"></span></div>
                    <div class="capacity-cost">
                        <span class="label">{{ __('Estimasi biaya') }}</span>
                        <span><strong data-cap-cost>{{ \App\Support\Format::rupiah(0) }}</strong> <span style="opacity:.7">/ <span data-cap-budget>{{ \App\Support\Format::rupiah((float) old('budget', 200000)) }}</span></span></span>
                    </div>
                    <div class="capacity-bar"><span data-cap-cost-bar style="width:0"></span></div>
                    <div class="capacity-msg" data-cap-msg aria-live="polite">{{ __('Pilih destinasi di sebelah kanan, atau biarkan kosong agar sistem memilihkan.') }}</div>
                    <div class="picked-list" data-picked-list></div>
                </div>

                <label class="switch"><input type="checkbox" name="autofill" value="1" @checked(old('autofill', true))> {{ __('Lengkapi sisa waktu secara otomatis (rule-based)') }}</label>
                <label class="switch"><input type="checkbox" data-use-location checked> {{ __('Gunakan lokasiku sebagai titik awal') }}</label>

                @if ($needsLogin)
                    {{-- Generate, hasil peta, dan tombol Google Maps khusus pengguna yang sudah login --}}
                    <div class="guest-quota is-dark" role="note">
                        <strong class="guest-quota-title">{{ __('Login untuk generate') }}</strong>
                        <p>{{ __('Silakan isi kriteria dan pilih destinasi. Saat kamu menekan Generate, kamu akan diminta login sebagai Wisatawan. Setelah login, trip langsung disusun, jadi tidak perlu mengisi ulang. Belum punya akun?') }} <a href="{{ route('register') }}">{{ __('Registrasi gratis') }}</a>.</p>
                    </div>
                    <button class="btn btn-light btn-block" type="submit" data-generate>{{ __('Login & Generate Trip Planner') }} <x-icon name="arrow"/></button>
                @else
                    <button class="btn btn-light btn-block" type="submit" data-generate>{{ __('Generate Trip Planner') }} <x-icon name="arrow"/></button>
                @endif
                <small style="opacity:.6;font-size:13px">{{ __('Jeda transfer :minutes menit antar destinasi (estimasi tetap, bukan waktu tempuh real-time).', ['minutes' => $transfer]) }}</small>
            </aside>

            <div>
                <div class="picker-head">
                    <div>
                        <span class="eyebrow" style="color:var(--brass)">{{ __('Pilih destinasi') }}</span>
                        <h2 class="display display-md" style="margin:10px 0 0">{{ __('Mau ke mana saja?') }}</h2>
                    </div>
                    <div class="picker-filter" data-picker-filter>
                        <button type="button" class="active" data-cat="">{{ __('Semua') }}</button>
                        @foreach ($catalog->pluck('category')->unique('id') as $c)
                            <button type="button" data-cat="{{ $c->slug }}">{{ $c->display_name }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="picker-grid">
                    @foreach ($catalog as $d)
                        <button type="button" @class(['pick-tile', 'is-picked' => in_array($d->id, $pickedIds)])
                                data-pick="{{ $d->id }}" data-cat="{{ $d->category->slug }}" data-name="{{ $d->display_name }}"
                                data-visit="{{ $d->estimated_visit_minutes ?: $defaultVisit }}" data-img="{{ $d->cover_url }}" data-price="{{ (float) ($d->price_min ?? 0) }}"
                                data-priced="{{ $d->price_min === null ? 0 : 1 }}" data-price-label="{{ $d->price_label }}">
                            <img src="{{ $d->cover_url }}" alt="" loading="lazy" data-fallback>
                            <span class="mark" data-mark>{{ in_array($d->id, $pickedIds) ? array_search($d->id, $pickedIds) + 1 : '+' }}</span>
                            <span class="body">
                                <small style="letter-spacing:.14em;text-transform:uppercase;font-size:11px;color:var(--brass)">{{ $d->category->display_name }}</small>
                                <h4>{{ $d->display_name }}</h4>
                                <small>±{{ $d->visit_label }} · {{ $d->price_label }}</small>
                            </span>
                        </button>
                    @endforeach
                </div>
                <div data-picks-inputs>
                    @foreach ($pickedIds as $id)<input type="hidden" name="picks[]" value="{{ $id }}">@endforeach
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
