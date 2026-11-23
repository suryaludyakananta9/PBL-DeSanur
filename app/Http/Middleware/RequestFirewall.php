<?php

namespace App\Http\Middleware;

use App\Support\Security\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Firewall aplikasi ringan (lapisan pertama sebelum controller).
 *
 * DIBLOKIR (400) karena tidak pernah dibutuhkan pengguna normal:
 * - header override method/URL (X-HTTP-Method-Override, X-Original-URL, ...) - broken_function_level_authorization, header_injection
 * - byte NULL atau UTF-8 rusak pada URL/input - path_traversal (null byte truncation), semantic_confusion
 * - input terlalu panjang / terlalu dalam / terlalu banyak field - business_logic, DoS parser
 * - dua header Content-Length / Transfer-Encoding yang bertentangan - http_request_smuggling
 *
 * DICATAT saja (tidak diblokir): pola SQL injection, XSS, path traversal, SSTI, command injection, SSRF.
 * Input tersebut sudah dinetralkan oleh query ber-parameter (Eloquent) dan escape Blade;
 * pencatatan dibutuhkan untuk audit dan deteksi serangan (OWASP A09).
 */
class RequestFirewall
{
    public function handle(Request $request, Closure $next): Response
    {
        $cfg = config('security.firewall');
        if (! ($cfg['enabled'] ?? true)) {
            return $next($request);
        }

        // 1. Header override method / URL
        foreach ($cfg['blocked_headers'] as $header) {
            if ($request->headers->has($header)) {
                return $this->reject($request, 'blocked_header', ['header' => $header]);
            }
        }

        // 2. Request smuggling: Content-Length ganda/berbeda atau dikombinasikan dengan Transfer-Encoding
        $lengths = $request->headers->all('content-length');
        if (count(array_unique($lengths)) > 1 || ($lengths && $request->headers->has('transfer-encoding'))) {
            return $this->reject($request, 'ambiguous_body_length');
        }

        // 3. URL: byte NULL / karakter kontrol / UTF-8 rusak
        $uri = rawurldecode($request->getRequestUri());
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $uri) || ! mb_check_encoding($uri, 'UTF-8')) {
            return $this->reject($request, 'malformed_url');
        }

        // 4. Input (query + body, tanpa file)
        $input = $request->query->all() + $request->request->all();
        $livewire = $request->hasHeader('X-Livewire');
        // Permintaan Livewire membawa snapshot komponen (JSON bertingkat & panjang): batasnya dilonggarkan,
        // dan yang diperiksa polanya hanya nilai yang diubah pengguna (updates & parameter method).
        $problem = $livewire
            ? $this->inspect($input, 500000, 12)
            : $this->inspect($input, (int) $cfg['max_input_length'], (int) $cfg['max_input_depth']);
        if ($problem) {
            return $this->reject($request, $problem);
        }
        if (! $livewire && $this->countFields($input) > (int) $cfg['max_input_fields']) {
            return $this->reject($request, 'too_many_fields');
        }

        // 5. Deteksi pola serangan (catat saja)
        $this->detect($request, $livewire ? $this->livewireUserInput($input) : $input, $cfg['detect_patterns']);

        return $next($request);
    }

    private function inspect(array $data, int $maxLength, int $maxDepth, int $depth = 1): ?string
    {
        if ($depth > $maxDepth) {
            return 'input_too_deep';
        }
        foreach ($data as $key => $value) {
            if (is_string($key) && (str_contains($key, "\0") || ! mb_check_encoding($key, 'UTF-8'))) {
                return 'malformed_input';
            }
            if (is_array($value)) {
                if ($problem = $this->inspect($value, $maxLength, $maxDepth, $depth + 1)) {
                    return $problem;
                }
            } elseif (is_string($value)) {
                if (str_contains($value, "\0") || ! mb_check_encoding($value, 'UTF-8')) {
                    return 'malformed_input';
                }
                if (mb_strlen($value) > $maxLength) {
                    return 'input_too_long';
                }
            }
        }

        return null;
    }

    /** Ambil hanya nilai yang dikirim pengguna dari payload Livewire. */
    private function livewireUserInput(array $input): array
    {
        $values = [];
        foreach ((array) ($input['components'] ?? []) as $i => $component) {
            foreach ((array) ($component['updates'] ?? []) as $prop => $value) {
                $values["updates.$prop.$i"] = is_array($value) ? json_encode($value) : $value;
            }
            foreach ((array) ($component['calls'] ?? []) as $j => $call) {
                $values["call.$i.$j"] = json_encode($call['params'] ?? []);
            }
        }

        return $values;
    }

    private function countFields(array $data): int
    {
        $n = 0;
        array_walk_recursive($data, function () use (&$n) {
            $n++;
        });

        return $n;
    }

    private function detect(Request $request, array $input, array $patterns): void
    {
        $values = [];
        array_walk_recursive($input, function ($v, $k) use (&$values) {
            if (is_string($v) && ! in_array($k, ['password', 'password_confirmation', 'current_password', '_token'], true)) {
                $values[$k] = $v;
            }
        });
        $values['__path'] = rawurldecode($request->getRequestUri());

        foreach ($values as $field => $value) {
            foreach ($patterns as $type => $regex) {
                if (preg_match($regex, $value)) {
                    SecurityLog::event('attack_pattern', ['type' => $type, 'field' => (string) $field, 'sample' => $value], 'notice', $request);
                    break 2;
                }
            }
        }
    }

    private function reject(Request $request, string $reason, array $context = []): Response
    {
        SecurityLog::event('request_blocked', ['reason' => $reason] + $context, 'warning', $request);

        abort(400, __('Permintaan tidak valid.'));
    }
}
