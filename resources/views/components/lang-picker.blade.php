{{--
    Menu "Bahasa" (x-lang-picker).
    - Bahasa sistem: Indonesia & English, dirender langsung oleh server (tautan biasa, jalan tanpa JavaScript).
    - Bahasa lain: semua bahasa Google Translate (daftar dimuat dari widget saat menu dibuka).
    - Ikuti bahasa perangkat: hapus pilihan tersimpan.
--}}
@props(['variant' => 'header'])
@php
    $lang = $desanurLang ?? \App\Support\Locale::boot(request());
    $current = $lang['target'] ?? app()->getLocale();
    $hint = match (true) {
        $lang['source'] !== 'choice' => __('Otomatis mengikuti bahasa perangkat'),
        $lang['target'] !== null => __('Diterjemahkan Google Translate'),
        default => __('Dipilih manual'),
    };
@endphp
<div class="lang-picker lang-picker--{{ $variant }}" data-lang-picker>
    <button type="button" class="lang-btn" data-lang-toggle aria-haspopup="true" aria-expanded="false" title="{{ __('Pilih bahasa') }}">
        <x-icon name="globe"/>
        <span class="lang-code notranslate" translate="no" data-lang-current>{{ strtoupper(explode('-', $current)[0]) }}</span>
    </button>
    <div class="lang-panel" data-lang-panel hidden>
        <div class="lang-head">
            <strong>{{ __('Bahasa') }}</strong>
            <small data-lang-hint>{{ $hint }}</small>
        </div>

        <div class="lang-group">
            <span class="lang-group-title">{{ __('Bahasa sistem') }}</span>
            <div class="lang-native">
                @foreach (config('desanur.locale.native') as $code => $name)
                    <a href="{{ route('language.switch', $code) }}" data-lang-native="{{ $code }}"
                       @class(['is-current' => $current === $code]) @if ($current === $code) aria-current="true" @endif>
                        <span class="notranslate" translate="no">{{ $name }}</span><small class="notranslate" translate="no">{{ strtoupper($code) }}</small>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="lang-group">
            <span class="lang-group-title">{{ __('Bahasa lain · Google Translate') }}</span>
            <label class="lang-search">
                <x-icon name="search"/>
                <input type="search" placeholder="{{ __('Cari bahasa…') }}" autocomplete="off" data-lang-search aria-label="{{ __('Cari bahasa') }}">
            </label>
            <ul class="lang-list" role="listbox" aria-label="{{ __('Bahasa lain') }}" data-lang-list>
                <li class="lang-empty">{{ __('Memuat daftar bahasa…') }}</li>
            </ul>
        </div>

        @if ($lang['source'] === 'choice')
            <a class="lang-auto" href="{{ route('language.switch', 'auto') }}" data-lang-auto>{{ __('Ikuti bahasa perangkat') }}</a>
        @endif
        <small class="lang-note">{{ __('Fitur translate di browser juga bisa dipakai. Bahasa yang kamu pilih di sana otomatis diingat untuk halaman dan kunjungan berikutnya.') }}</small>
    </div>
</div>
