<?php
declare(strict_types=1);

/**
 * Hostking Redirect Checker — redirect.php
 * Traces the full redirect chain for a URL, detecting loops and final destinations.
 */

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

const MAX_HOPS        = 15;
const REQUEST_TIMEOUT = 10;
const CONNECT_TIMEOUT = 8;
const MAX_URL_LENGTH  = 2048;

/* ── Input ──────────────────────────────────────── */
$rawUrl = trim($_POST['url'] ?? '');

if ($rawUrl && !preg_match('#^https?://#i', $rawUrl)) {
    $rawUrl = 'https://' . $rawUrl;
}

$v = validateUrl($rawUrl);
if (!$v['valid']) {
    echo json_encode(['success' => false, 'error' => $v['error']]);
    exit;
}

echo json_encode(traceRedirects($rawUrl), JSON_PRETTY_PRINT);

/* ── Validate URL ───────────────────────────────── */
function validateUrl(string $url): array
{
    if (empty($url))                    return ['valid' => false, 'error' => 'Please enter a URL.'];
    if (strlen($url) > MAX_URL_LENGTH)  return ['valid' => false, 'error' => 'URL is too long.'];
    if (!filter_var($url, FILTER_VALIDATE_URL)) return ['valid' => false, 'error' => 'Invalid URL format.'];

    $host = parse_url($url, PHP_URL_HOST);
    if ($host && filter_var($host, FILTER_VALIDATE_IP)) {
        if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return ['valid' => false, 'error' => 'Private IP addresses are not allowed.'];
        }
    }
    return ['valid' => true, 'error' => ''];
}

/* ── Trace redirects ────────────────────────────── */
function traceRedirects(string $startUrl): array
{
    $chain      = [];
    $visitedUrls = [];
    $currentUrl = $startUrl;
    $loopDetected = false;
    $totalMs    = 0;

    for ($hop = 0; $hop < MAX_HOPS; $hop++) {
        // Loop detection
        if (in_array($currentUrl, $visitedUrls, true)) {
            $loopDetected = true;
            $chain[] = [
                'hop'         => $hop + 1,
                'url'         => $currentUrl,
                'status_code' => 0,
                'status_text' => 'Redirect Loop Detected',
                'location'    => null,
                'ms'          => 0,
                'is_loop'     => true,
                'headers'     => [],
            ];
            break;
        }

        $visitedUrls[] = $currentUrl;
        $result = fetchStep($currentUrl);
        $result['hop'] = $hop + 1;
        $result['url'] = $currentUrl;
        $totalMs += $result['ms'];
        $chain[] = $result;

        $code = $result['status_code'];

        // Stop if not a redirect
        if (!in_array($code, [301, 302, 303, 307, 308], true)) {
            break;
        }

        $location = $result['location'];
        if (!$location) {
            break; // Redirect without Location header — broken
        }

        // Resolve relative Location
        if (!preg_match('#^https?://#i', $location)) {
            $parsed   = parse_url($currentUrl);
            $base     = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? '');
            $location = $base . '/' . ltrim($location, '/');
        }

        $currentUrl = $location;
    }

    $final = end($chain);
    $hops  = count($chain);

    // Summary
    $summary = buildSummary($chain, $startUrl, $loopDetected);

    return [
        'success'       => true,
        'start_url'     => $startUrl,
        'final_url'     => $final['url'] ?? $startUrl,
        'final_status'  => $final['status_code'] ?? 0,
        'hop_count'     => $hops - 1, // hops = redirects (not counting final)
        'total_hops'    => $hops,
        'loop_detected' => $loopDetected,
        'total_ms'      => $totalMs,
        'chain'         => $chain,
        'summary'       => $summary,
        'issues'        => detectIssues($chain, $loopDetected),
    ];
}

/* ── Single request ─────────────────────────────── */
function fetchStep(string $url): array
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_NOBODY         => true, // HEAD request
        CURLOPT_CUSTOMREQUEST  => 'GET', // But send as GET for compatibility
        CURLOPT_TIMEOUT        => REQUEST_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => CONNECT_TIMEOUT,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER     => [
            'User-Agent: Mozilla/5.0 (compatible; Hostking-Redirect-Checker/1.0)',
            'Accept: text/html,application/xhtml+xml,*/*;q=0.8',
        ],
    ]);

    $start    = microtime(true);
    $response = curl_exec($ch);
    $ms       = round((microtime(true) - $start) * 1000);
    $info     = curl_getinfo($ch);
    $error    = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return [
            'status_code' => 0,
            'status_text' => 'Connection failed',
            'location'    => null,
            'ms'          => $ms,
            'error'       => $error,
            'headers'     => [],
            'is_loop'     => false,
        ];
    }

    // Parse headers
    $headerStr = substr($response, 0, $info['header_size']);
    $headers   = parseHeaders($headerStr);
    $statusCode = (int)$info['http_code'];

    // Get Location header (case-insensitive)
    $location = $headers['location'] ?? $headers['Location'] ?? null;

    return [
        'status_code' => $statusCode,
        'status_text' => statusText($statusCode),
        'location'    => $location,
        'ms'          => $ms,
        'error'       => $error ?: null,
        'headers'     => $headers,
        'is_loop'     => false,
        'scheme'      => parse_url($url, PHP_URL_SCHEME) ?? 'http',
    ];
}

/* ── Parse raw response headers ─────────────────── */
function parseHeaders(string $raw): array
{
    $lines   = explode("\r\n", trim($raw));
    $headers = [];
    foreach ($lines as $i => $line) {
        if ($i === 0 || !str_contains($line, ':')) continue;
        [$name, $value] = explode(':', $line, 2);
        $headers[strtolower(trim($name))] = trim($value);
    }
    return $headers;
}

/* ── Build plain-English summary ────────────────── */
function buildSummary(array $chain, string $startUrl, bool $loop): array
{
    $redirectCount = 0;
    $types         = [];

    foreach ($chain as $hop) {
        $code = $hop['status_code'];
        if (in_array($code, [301,302,303,307,308], true)) {
            $redirectCount++;
            $types[$code] = ($types[$code] ?? 0) + 1;
        }
    }

    $typeStrings = [];
    foreach ($types as $code => $count) {
        $typeStrings[] = "{$count}× {$code}";
    }

    $startScheme = parse_url($startUrl, PHP_URL_SCHEME);
    $final       = end($chain);
    $finalScheme = $final['scheme'] ?? parse_url($final['url'] ?? '', PHP_URL_SCHEME);

    $httpsUpgrade = $startScheme === 'http' && $finalScheme === 'https';

    return [
        'redirect_count' => $redirectCount,
        'type_breakdown' => implode(', ', $typeStrings),
        'https_upgrade'  => $httpsUpgrade,
        'loop'           => $loop,
    ];
}

/* ── Detect actionable issues ───────────────────── */
function detectIssues(array $chain, bool $loop): array
{
    $issues = [];

    if ($loop) {
        $issues[] = ['type' => 'error', 'message' => 'Redirect loop detected — this will cause a browser error.'];
    }

    $redirectCount = count(array_filter($chain, fn($h) => in_array($h['status_code'], [301,302,303,307,308])));
    if ($redirectCount >= 3) {
        $issues[] = ['type' => 'warn', 'message' => "Redirect chain has {$redirectCount} hops. Consider reducing to 1–2 for better performance."];
    }

    // HTTP → HTTPS check
    foreach ($chain as $i => $hop) {
        if (isset($chain[$i + 1])) {
            $fromScheme = parse_url($hop['url'], PHP_URL_SCHEME);
            $toScheme   = parse_url($chain[$i + 1]['url'] ?? '', PHP_URL_SCHEME);
            if ($fromScheme === 'http' && $toScheme === 'https') {
                $issues[] = ['type' => 'good', 'message' => 'HTTP to HTTPS redirect is in place — good for security.'];
                break;
            }
        }
    }

    // 302 used where 301 might be better
    $has302 = array_filter($chain, fn($h) => $h['status_code'] === 302);
    if (!empty($has302)) {
        $issues[] = ['type' => 'info', 'message' => '302 (temporary) redirect found. Use 301 if the redirect is permanent to pass SEO link equity.'];
    }

    // Mixed content hops
    $httpHops = array_filter($chain, fn($h) => parse_url($h['url'], PHP_URL_SCHEME) === 'http');
    if (!empty($httpHops) && count($chain) > 1) {
        // Only warn if not the starting URL
        $nonFirstHttp = array_filter($httpHops, fn($h) => $h['hop'] > 1);
        if (!empty($nonFirstHttp)) {
            $issues[] = ['type' => 'warn', 'message' => 'Some hops in the chain use HTTP instead of HTTPS.'];
        }
    }

    if (empty($issues)) {
        $issues[] = ['type' => 'good', 'message' => 'No issues detected with this redirect chain.'];
    }

    return $issues;
}

/* ── Status text ────────────────────────────────── */
function statusText(int $code): string
{
    return match ($code) {
        200 => 'OK', 201 => 'Created', 204 => 'No Content',
        301 => 'Moved Permanently', 302 => 'Found',
        303 => 'See Other', 307 => 'Temporary Redirect', 308 => 'Permanent Redirect',
        400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden',
        404 => 'Not Found', 410 => 'Gone', 429 => 'Too Many Requests',
        500 => 'Internal Server Error', 502 => 'Bad Gateway',
        503 => 'Service Unavailable', 504 => 'Gateway Timeout',
        0   => 'Connection Failed',
        default => 'Unknown',
    };
}
