<?php

namespace App\Http\Controllers;

use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Ganti bahasa dari menu "Bahasa" (juga berfungsi tanpa JavaScript).
 * /bahasa/id, /bahasa/en      -> bahasa sistem (asli)
 * /bahasa/ja, /bahasa/zh-CN   -> bahasa lain lewat Google Translate
 * /bahasa/auto                -> kembali mengikuti bahasa perangkat
 */
class LanguageController extends Controller
{
    public function __invoke(Request $request, string $code)
    {
        $back = $this->backUrl($request);

        if ($code === 'auto') {
            return redirect()->to($back)->withCookie(Cookie::forget(Locale::COOKIE));
        }

        $lang = Locale::normalize($code);
        abort_if($lang === null, 404);

        return redirect()->to($back)->withCookie(self::cookie($lang));
    }

    /** Cookie pilihan bahasa: 1 tahun, dapat dibaca JavaScript (deteksi translate browser). */
    public static function cookie(string $lang): \Symfony\Component\HttpFoundation\Cookie
    {
        return Cookie::make(Locale::COOKIE, $lang, 60 * 24 * 365, '/', null, config('session.secure'), false, false, 'lax');
    }

    /** Kembali ke halaman sebelumnya, hanya di host yang sama (open_redirect). */
    private function backUrl(Request $request): string
    {
        $previous = url()->previous();
        $host = parse_url($previous, PHP_URL_HOST);

        return $host === $request->getHost() && ! str_contains((string) parse_url($previous, PHP_URL_PATH), '/bahasa/')
            ? $previous : route('home');
    }
}
