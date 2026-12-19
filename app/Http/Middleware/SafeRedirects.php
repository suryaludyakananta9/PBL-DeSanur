<?php

namespace App\Http\Middleware;

use App\Support\Security\SecurityLog;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pencegah open redirect (open_redirect, header_injection).
 *
 * Laravel memakai header Referer / session untuk redirect()->back() dan intended().
 * Middleware ini memastikan setiap redirect dari server hanya menuju host aplikasi sendiri
 * (atau host di config security.redirect_allowed_hosts). Redirect ke situs lain,
 * protocol-relative (//evil.com), atau skema berbahaya (javascript:, data:) diganti ke Beranda.
 */
class SafeRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof RedirectResponse && ! $this->isSafe($response->getTargetUrl(), $request)) {
            SecurityLog::event('redirect_blocked', ['target' => $response->getTargetUrl()], 'warning', $request);
            $response->setTargetUrl(url('/'));
        }

        return $response;
    }

    public static function isSafe(string $target, Request $request): bool
    {
        $target = trim($target);
        if ($target === '' || preg_match('#^[\\\\/]{2}#', $target) || preg_match('/[\x00-\x1F]/', $target)) {
            return false;
        }
        $parts = parse_url($target);
        if ($parts === false) {
            return false;
        }
        // URL relatif ("/explore") aman.
        if (! isset($parts['scheme']) && ! isset($parts['host'])) {
            return str_starts_with($target, '/');
        }
        if (! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        $allowed = array_map('strtolower', array_filter(array_merge(
            [$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)],
            config('security.redirect_allowed_hosts', [])
        )));

        return in_array($host, $allowed, true) && ! isset($parts['user']) && ! isset($parts['pass']);
    }
}
