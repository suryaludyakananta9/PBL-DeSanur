<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Support\Security\SecurityLog;
use Illuminate\Http\Request;

/**
 * Menerima laporan pelanggaran Content-Security-Policy dari browser
 * (mis. ada skrip asing yang mencoba berjalan) lalu mencatatnya ke log keamanan.
 * Endpoint ini tanpa CSRF (dikirim browser otomatis) tetapi dibatasi jumlahnya.
 */
class CspReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $raw = substr((string) $request->getContent(), 0, 8000);
        $payload = json_decode($raw, true);
        $report = $payload['csp-report'] ?? ($payload[0]['body'] ?? $payload ?? []);

        SecurityLog::event('csp_violation', [
            'blocked' => (string) ($report['blocked-uri'] ?? $report['blockedURL'] ?? ''),
            'directive' => (string) ($report['violated-directive'] ?? $report['effectiveDirective'] ?? ''),
            'page' => (string) ($report['document-uri'] ?? $report['documentURL'] ?? ''),
        ], 'notice', $request);

        return response()->noContent();
    }
}
