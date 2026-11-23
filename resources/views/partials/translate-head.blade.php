{{--
    Bahasa DeSanur (hybrid), dijalankan paling awal di <head>:
    1. Bahasa SISTEM (id / en) sudah dipilih server sebelum halaman dikirim (App\Support\Locale):
       pilihan tersimpan (cookie desanur_lang) > bahasa perangkat (Accept-Language) > Indonesia.
       Halaman langsung tampil dalam bahasa itu, tanpa jeda dan tanpa penerjemah.
    2. Bahasa LAIN (ja, ko, fr, ...) memakai Google Translate Website Widget. Aktif bila pengunjung
       pernah memilihnya, lewat fitur translate bawaan browser (terdeteksi di resources/js/modules/translate.js)
       atau lewat menu "Bahasa". Google membaca cookie "googtrans" (/<asal>/<tujuan>).
--}}
@php
    $lang = $desanurLang ?? \App\Support\Locale::boot(request());
    $langConfig = [
        'locale' => app()->getLocale(),          // bahasa yang dirender server (id / en)
        'target' => $lang['target'],             // bahasa Google Translate (null = tidak perlu)
        'source' => $lang['source'],             // choice | device | default
        'device' => $lang['device'],             // bahasa utama perangkat menurut browser
        'native' => \App\Support\Locale::NATIVE,
        'cookie' => \App\Support\Locale::COOKIE,
        'switchUrl' => url('/bahasa'),
    ];
@endphp
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var L = @json($langConfig);
        var SPECIAL = { he: 'iw', jv: 'jw', fil: 'tl', nb: 'no', nn: 'no', in: 'id', zh: 'zh-CN',
            'zh-cn': 'zh-CN', 'zh-sg': 'zh-CN', 'zh-hans': 'zh-CN', 'zh-tw': 'zh-TW', 'zh-hk': 'zh-TW', 'zh-mo': 'zh-TW', 'zh-hant': 'zh-TW',
            'pt-pt': 'pt-PT', 'pt-br': 'pt', mni: 'mni-Mtei', 'sr-latn': 'sr', 'fr-ca': 'fr-CA' };
        var KEEP = { 'zh-cn': 'zh-CN', 'zh-tw': 'zh-TW', 'pt-pt': 'pt-PT', 'mni-mtei': 'mni-Mtei', 'fr-ca': 'fr-CA' };
        function normalize(tag) {
            var t = String(tag || '').replace(/_/g, '-').trim().toLowerCase();
            if (!/^[a-z]{2,3}(-[a-z0-9]{2,8}){0,2}$/.test(t)) return null;
            if (SPECIAL[t]) return SPECIAL[t];
            if (KEEP[t]) return KEEP[t];
            var p = t.split('-');
            if (p[0] === 'zh') return /(tw|hk|mo|hant)/.test(t) ? 'zh-TW' : 'zh-CN';
            return SPECIAL[p[0]] || p[0];
        }
        function cookieDomains() {
            var host = location.hostname, list = [''];
            if (host.indexOf('.') > 0 && !/^\d+(\.\d+){3}$/.test(host)) list.push('; domain=.' + host.split('.').slice(-2).join('.'), '; domain=' + host);
            return list;
        }
        /* googtrans dibaca widget Google: "/en/ja" = terjemahkan dari Inggris ke Jepang. */
        function setGoogtrans(value) {
            cookieDomains().forEach(function (d) {
                document.cookie = 'googtrans=' + (value || '') + '; path=/' + d + (value ? '' : '; expires=Thu, 01 Jan 1970 00:00:00 GMT');
            });
        }
        /* Pilihan bahasa pengunjung (1 tahun). Dibaca server pada kunjungan berikutnya. */
        function setChoice(code) {
            var secure = location.protocol === 'https:' ? '; Secure' : '';
            if (code) document.cookie = L.cookie + '=' + encodeURIComponent(code) + '; path=/; max-age=31536000; SameSite=Lax' + secure;
            else document.cookie = L.cookie + '=; path=/; max-age=0; SameSite=Lax' + secure;
        }

        // Selaraskan widget Google dengan keputusan server (juga membersihkan sisa terjemahan lama).
        setGoogtrans(L.target ? '/' + L.locale + '/' + L.target : null);
        if (L.target) document.documentElement.classList.add('is-translating');

        L.normalize = normalize;
        L.setGoogtrans = setGoogtrans;
        L.setChoice = setChoice;
        window.DESANUR_LANG = L;
    })();
</script>
