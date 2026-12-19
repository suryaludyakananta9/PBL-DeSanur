{{-- Kamus teks JavaScript (resources/js/modules/i18n.js) dalam bahasa tampilan --}}
@include('partials.i18n-js')
{{--
    Google Translate Website Widget: hanya untuk bahasa SELAIN Indonesia & Inggris.
    pageLanguage = bahasa yang dirender server, sehingga terjemahan berangkat dari teks asli halaman.
    Skrip Google hanya dimuat bila memang dibutuhkan: ada bahasa lain yang aktif, atau saat menu
    "Bahasa" dibuka (daftar bahasa diambil dari widget), lihat resources/js/modules/translate.js.
--}}
<div id="google_translate_element" class="gt-widget" aria-hidden="true"></div>
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    function googleTranslateElementInit() {
        new google.translate.TranslateElement({ pageLanguage: '{{ app()->getLocale() }}', autoDisplay: false }, 'google_translate_element');
        window.dispatchEvent(new Event('desanur:translate-ready'));
    }
    window.DESANUR_LOAD_TRANSLATE = function () {
        if (window.__desanurGtLoading) return;
        window.__desanurGtLoading = true;
        var s = document.createElement('script');
        s.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
        s.async = true;
        s.nonce = '{{ \Illuminate\Support\Facades\Vite::cspNonce() }}';
        s.onerror = function () { window.__desanurGtFailed = true; window.dispatchEvent(new Event('desanur:translate-failed')); };
        document.body.appendChild(s);
    };
    if (window.DESANUR_LANG && window.DESANUR_LANG.target) window.DESANUR_LOAD_TRANSLATE();
</script>
