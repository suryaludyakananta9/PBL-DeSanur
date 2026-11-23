<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Bahasa tampilan DeSanur (hybrid).
 *
 * 1. Bahasa SISTEM (asli, tanpa jeda): Indonesia (id) & Inggris (en). Halaman langsung
 *    dirender server dalam salah satu bahasa ini, sehingga sudah tepat sejak byte pertama.
 * 2. Bahasa LAIN (ja, ko, zh-CN, fr, ...): dirender dalam Inggris lalu diterjemahkan otomatis
 *    oleh Google Translate. Bahasa lain hanya aktif setelah pengunjung memilihnya, baik lewat
 *    fitur translate bawaan browser (terdeteksi otomatis) maupun lewat menu Bahasa.
 *
 * Urutan penentuan bahasa:
 *   a. cookie "desanur_lang" (pilihan terakhir pengunjung: menu Bahasa / translate browser);
 *   b. bahasa perangkat (header Accept-Language yang dikirim browser): bahasa pertama yang
 *      didukung sistem (id/en) dipakai; bila tidak ada, Inggris sebagai bahasa internasional;
 *   c. bila browser tidak mengirim bahasa sama sekali: config('app.locale') (Indonesia).
 */
class Locale
{
    public const COOKIE = 'desanur_lang';

    public const NATIVE = ['id', 'en'];

    /** Kode bahasa yang ditulis berbeda oleh Google Translate. */
    private const SPECIAL = [
        'he' => 'iw', 'jv' => 'jw', 'fil' => 'tl', 'nb' => 'no', 'nn' => 'no', 'in' => 'id',
        'zh' => 'zh-CN', 'zh-cn' => 'zh-CN', 'zh-sg' => 'zh-CN', 'zh-hans' => 'zh-CN',
        'zh-tw' => 'zh-TW', 'zh-hk' => 'zh-TW', 'zh-mo' => 'zh-TW', 'zh-hant' => 'zh-TW',
        'pt-pt' => 'pt-PT', 'pt-br' => 'pt', 'mni' => 'mni-Mtei', 'sr-latn' => 'sr', 'fr-ca' => 'fr-CA',
    ];

    /** Kode bahasa yang memang memakai sub-tag wilayah di Google Translate. */
    private const KEEP_REGION = ['zh-CN', 'zh-TW', 'pt-PT', 'mni-Mtei', 'fr-CA'];

    /**
     * Ubah tag bahasa (mis. "en-US", "id_ID", "zh-Hant-TW") ke kode bahasa DeSanur/Google.
     * Mengembalikan null untuk nilai yang tidak sah (mencegah nilai cookie liar).
     */
    public static function normalize(?string $tag): ?string
    {
        $t = strtolower(str_replace('_', '-', trim((string) $tag)));
        if ($t === '' || strlen($t) > 20 || ! preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8}){0,2}$/', $t)) {
            return null;
        }
        if (isset(self::SPECIAL[$t])) {
            return self::SPECIAL[$t];
        }
        $parts = explode('-', $t);
        if ($parts[0] === 'zh') {
            return preg_match('/(tw|hk|mo|hant)/', $t) ? 'zh-TW' : 'zh-CN';
        }
        foreach (self::KEEP_REGION as $code) {
            if (strtolower($code) === $t) {
                return $code;
            }
        }

        return self::SPECIAL[$parts[0]] ?? $parts[0];
    }

    public static function isNative(?string $code): bool
    {
        return in_array($code, self::NATIVE, true);
    }

    /**
     * Tentukan bahasa untuk permintaan ini.
     *
     * @return array{locale: string, target: ?string, source: string, device: ?string}
     *                                                                                 locale : bahasa sistem yang dirender server (id / en)
     *                                                                                 target : bahasa Google Translate (null bila cukup bahasa sistem)
     *                                                                                 source : asal keputusan: choice | device | default
     *                                                                                 device : bahasa utama perangkat menurut header Accept-Language
     */
    public static function resolve(Request $request): array
    {
        $device = self::deviceLanguage($request);

        $choice = self::normalize($request->cookie(self::COOKIE));
        if ($choice !== null) {
            return self::isNative($choice)
                ? ['locale' => $choice, 'target' => null, 'source' => 'choice', 'device' => $device]
                : ['locale' => 'en', 'target' => $choice, 'source' => 'choice', 'device' => $device];
        }

        if (config('desanur.locale.detect_device', true)) {
            foreach ($request->getLanguages() as $lang) {
                $code = self::normalize($lang);
                if (self::isNative($code)) {
                    return ['locale' => $code, 'target' => null, 'source' => 'device', 'device' => $device];
                }
            }
            if ($device !== null) {
                // Bahasa perangkat bukan id/en: tampilkan Inggris (bahasa internasional).
                // Browser akan menawarkan terjemahannya; pilihan itu lalu diingat DeSanur.
                return ['locale' => 'en', 'target' => null, 'source' => 'device', 'device' => $device];
            }
        }

        return ['locale' => config('app.locale', 'id'), 'target' => null, 'source' => 'default', 'device' => $device];
    }

    /**
     * Terapkan bahasa untuk permintaan ini (dipakai middleware SetLocale, juga halaman error
     * yang dirender di luar grup middleware web, mis. 404 untuk URL yang tidak ada).
     */
    public static function boot(Request $request): array
    {
        $lang = $request->attributes->get('desanur_lang') ?? self::resolve($request);
        app()->setLocale($lang['locale']);
        Carbon::setLocale($lang['locale']);
        $request->attributes->set('desanur_lang', $lang);

        return $lang;
    }

    public static function deviceLanguage(Request $request): ?string
    {
        if (! $request->headers->has('Accept-Language')) {
            return null;
        }
        $first = $request->getLanguages()[0] ?? null;

        return self::normalize($first);
    }
}
