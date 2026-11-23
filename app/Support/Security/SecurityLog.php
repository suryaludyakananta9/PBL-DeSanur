<?php

namespace App\Support\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pencatatan peristiwa keamanan ke storage/logs/security-*.log
 * (OWASP A09 Security Logging & Alerting Failures).
 *
 * Yang dicatat: waktu, jenis peristiwa, IP, user, method, path, user-agent (dipotong).
 * Yang TIDAK pernah dicatat: password, token CSRF, cookie, isi sesi.
 */
class SecurityLog
{
    private const SENSITIVE = ['password', 'password_confirmation', 'current_password', '_token', 'token'];

    public static function event(string $type, array $context = [], string $level = 'warning', ?Request $request = null): void
    {
        $request ??= request();

        $base = [
            'event' => $type,
            'ip' => $request?->ip(),
            'user_id' => $request?->user()?->id,
            'method' => $request?->method(),
            'path' => $request ? Str::limit('/'.ltrim($request->path(), '/'), 200) : null,
            'agent' => $request ? Str::limit((string) $request->userAgent(), 160) : null,
        ];

        try {
            Log::channel(config('security.log_channel', 'security'))->log($level, 'security.'.$type, array_merge($base, self::clean($context)));
        } catch (\Throwable) {
            // Log keamanan tidak boleh membuat aplikasi gagal.
        }
    }

    /** Hapus data sensitif dan potong nilai yang panjang. */
    public static function clean(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE, true)) {
                $out[$key] = '[disembunyikan]';
            } elseif (is_array($value)) {
                $out[$key] = self::clean($value);
            } elseif (is_scalar($value) || $value === null) {
                $out[$key] = is_string($value) ? Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value), 200) : $value;
            }
        }

        return $out;
    }
}
