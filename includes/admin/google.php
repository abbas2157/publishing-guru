<?php
/**
 * Google API transport for the admin dashboard: Analytics (GA4 Data API) and
 * Search Console (Search Analytics API).
 *
 * No Composer / google-api-php-client needed. A Google *service account* key is
 * signed into a JWT with openssl, exchanged for an access token, and used as a
 * bearer token on plain HTTPS calls. Responses are cached on disk so opening the
 * dashboard doesn't hit Google on every page load.
 *
 * Setup is documented in docs/google-reporting-setup.md and summarised in the
 * admin UI itself (/admin/analytics when nothing is configured yet).
 */

const GOOGLE_TOKEN_URL = 'https://oauth2.googleapis.com/token';
const GOOGLE_SCOPE_ANALYTICS = 'https://www.googleapis.com/auth/analytics.readonly';
const GOOGLE_SCOPE_SEARCHCONSOLE = 'https://www.googleapis.com/auth/webmasters.readonly';

/** How long API responses stay cached, in seconds. Override with GOOGLE_CACHE_TTL. */
function google_cache_ttl(): int
{
    return defined('GOOGLE_CACHE_TTL') ? max(0, (int) GOOGLE_CACHE_TTL) : 1800;
}

function google_cache_dir(): string
{
    return rtrim(defined('LEGACY_STORAGE') ? LEGACY_STORAGE : dirname(__DIR__, 2) . '/storage', '/\\') . '/cache/google';
}

/** Absolute path to the service-account JSON key, whether or not it exists. */
function google_key_path(): string
{
    if (defined('GOOGLE_SERVICE_ACCOUNT_FILE') && GOOGLE_SERVICE_ACCOUNT_FILE !== '') {
        $path = GOOGLE_SERVICE_ACCOUNT_FILE;
        $path = preg_match('#^([a-zA-Z]:[\\\\/]|/)#', $path) ? $path : dirname(__DIR__, 2) . '/' . ltrim($path, '/');
    } else {
        $path = rtrim(defined('LEGACY_STORAGE') ? LEGACY_STORAGE : dirname(__DIR__, 2) . '/storage', '/\\') . '/google-service-account.json';
    }
    // One separator style, so the path printed on the setup screen is copy-pasteable.
    return str_replace(DIRECTORY_SEPARATOR === '\\' ? '/' : '\\', DIRECTORY_SEPARATOR, $path);
}

/**
 * The decoded service-account key, or null when it's missing or unusable.
 * $problem is filled with a message meant for the admin screen.
 */
function google_credentials(?string &$problem = null): ?array
{
    static $cached = false;
    static $cachedProblem = null;
    if ($cached !== false) {
        $problem = $cachedProblem;
        return $cached;
    }
    $cached = null;
    $path = google_key_path();
    if (!is_file($path)) {
        $cachedProblem = 'No service-account key found at ' . $path;
    } elseif (!is_readable($path)) {
        $cachedProblem = 'The service-account key at ' . $path . ' is not readable by PHP.';
    } else {
        $json = json_decode((string) file_get_contents($path), true);
        if (!is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            $cachedProblem = 'The file at ' . $path . ' is not a valid service-account key (client_email / private_key missing).';
        } else {
            $cached = $json;
            $cachedProblem = null;
        }
    }
    $problem = $cachedProblem;
    return $cached;
}

/** Service-account email to share the GA property / Search Console property with. */
function google_service_account_email(): ?string
{
    $creds = google_credentials();
    return $creds['client_email'] ?? null;
}

function ga_property_id(): string
{
    return defined('GA4_PROPERTY_ID') ? trim((string) GA4_PROPERTY_ID) : '';
}

function gsc_site_url(): string
{
    return defined('GSC_SITE_URL') ? trim((string) GSC_SITE_URL) : '';
}

/**
 * What still needs doing before reports can load: ['analytics' => [...], 'search' => [...], 'shared' => [...]].
 * An empty list for a product means it is ready to query.
 */
function google_setup_problems(): array
{
    $out = ['shared' => [], 'analytics' => [], 'search' => []];
    google_credentials($problem);
    if ($problem) {
        $out['shared'][] = $problem;
    }
    if (!function_exists('openssl_sign')) {
        $out['shared'][] = 'PHP needs the OpenSSL extension enabled (it signs the request to Google).';
    }
    if (google_transport() === null) {
        $out['shared'][] = 'PHP cannot make outgoing HTTPS requests: enable the cURL extension, or allow_url_fopen with the OpenSSL extension.';
    }
    if (ga_property_id() === '') {
        $out['analytics'][] = 'GA4_PROPERTY_ID is not set in config.local.php (the numeric property ID, e.g. 480123456 — not the G- measurement ID).';
    }
    if (gsc_site_url() === '') {
        $out['search'][] = 'GSC_SITE_URL is not set in config.local.php (e.g. sc-domain:publishinguru.com for a domain property).';
    }
    return $out;
}

function ga_ready(): bool
{
    $p = google_setup_problems();
    return !$p['shared'] && !$p['analytics'];
}

function gsc_ready(): bool
{
    $p = google_setup_problems();
    return !$p['shared'] && !$p['search'];
}

function google_base64url(string $raw): string
{
    return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

/**
 * An OAuth access token for $scope, cached on disk until shortly before it expires.
 * Throws RuntimeException when the key is missing or Google rejects the assertion.
 */
function google_access_token(string $scope): string
{
    static $memo = [];
    if (isset($memo[$scope]) && $memo[$scope]['expires'] > time() + 60) {
        return $memo[$scope]['token'];
    }

    $creds = google_credentials($problem);
    if (!$creds) {
        throw new RuntimeException($problem ?? 'No Google service-account key configured.');
    }

    $cacheFile = google_cache_dir() . '/token-' . substr(sha1($creds['client_email'] . '|' . $scope), 0, 16) . '.json';
    if (is_file($cacheFile)) {
        $stored = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($stored) && ($stored['expires'] ?? 0) > time() + 60) {
            $memo[$scope] = $stored;
            return $stored['token'];
        }
    }

    $now = time();
    $header = ['alg' => 'RS256', 'typ' => 'JWT'];
    $claims = [
        'iss' => $creds['client_email'],
        'scope' => $scope,
        'aud' => $creds['token_uri'] ?? GOOGLE_TOKEN_URL,
        'iat' => $now,
        'exp' => $now + 3600,
    ];
    $input = google_base64url(json_encode($header)) . '.' . google_base64url(json_encode($claims));
    if (!openssl_sign($input, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Could not sign the Google authentication request. Check that the private_key in the service-account key file is intact.');
    }
    $assertion = $input . '.' . google_base64url($signature);

    [$status, $body] = google_http(
        $creds['token_uri'] ?? GOOGLE_TOKEN_URL,
        http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $assertion]),
        ['Content-Type: application/x-www-form-urlencoded']
    );
    $decoded = json_decode((string) $body, true);
    if ($status !== 200 || empty($decoded['access_token'])) {
        throw new RuntimeException('Google refused the service account: ' . google_error_message($decoded, $body, $status));
    }

    $entry = ['token' => $decoded['access_token'], 'expires' => $now + (int) ($decoded['expires_in'] ?? 3600) - 120];
    $memo[$scope] = $entry;
    google_cache_write($cacheFile, $entry);
    return $entry['token'];
}

/**
 * Which outgoing-HTTPS mechanism this PHP build can use: 'curl', 'stream', or null.
 *
 * cURL is preferred (it can run the report requests in parallel), but plenty of
 * shared hosts — and, as it happens, a stock XAMPP Apache — ship without it, so
 * the OpenSSL stream wrapper is a full fallback rather than an error.
 */
function google_transport(): ?string
{
    if (function_exists('curl_init')) {
        return 'curl';
    }
    if (ini_get('allow_url_fopen') && in_array('https', stream_get_wrappers(), true)) {
        return 'stream';
    }
    return null;
}

/** Low-level HTTPS request. Returns [status, body]. $body null = GET. */
function google_http(string $url, ?string $body, array $headers): array
{
    if (google_transport() === 'stream') {
        return google_http_stream($url, $body, $headers);
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERAGENT => 'publishing-guru-admin/1.0',
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        throw new RuntimeException('Could not reach Google: ' . $error);
    }
    return [$status, $response];
}

/** google_http() over the OpenSSL stream wrapper, for builds without cURL. */
function google_http_stream(string $url, ?string $body, array $headers): array
{
    $context = stream_context_create(['http' => [
        'method' => $body === null ? 'GET' : 'POST',
        'header' => implode("\r\n", $headers),
        'content' => $body ?? '',
        'timeout' => 25,
        'ignore_errors' => true, // read the body of a 4xx instead of throwing it away
        'user_agent' => 'publishing-guru-admin/1.0',
    ], 'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
    ]]);

    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        $error = error_get_last()['message'] ?? 'request failed';
        throw new RuntimeException('Could not reach Google: ' . $error);
    }
    // $http_response_header is set in the local scope by the wrapper.
    $status = 0;
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
            $status = (int) $m[1];
        }
    }
    return [$status, $response];
}

/**
 * Several authenticated JSON POSTs at once, so a dashboard that needs seven
 * Search Console reports takes one round-trip's worth of time, not seven.
 * Without cURL the same requests run one after another.
 *
 * @param array<string,array{url:string,body:array}> $requests keyed by name
 * @return array<string,array> decoded responses, keyed the same way
 */
function google_post_many(array $requests, string $scope): array
{
    if (!$requests) {
        return [];
    }
    $token = google_access_token($scope);
    $headers = ['Authorization: Bearer ' . $token, 'Content-Type: application/json'];

    if (google_transport() === 'stream') {
        $out = [];
        foreach ($requests as $key => $request) {
            [$code, $body] = google_http_stream(
                $request['url'],
                json_encode($request['body'], JSON_UNESCAPED_SLASHES),
                array_merge($headers, ['Content-Type: application/json'])
            );
            $decoded = json_decode((string) $body, true);
            if ($code !== 200) {
                throw new RuntimeException(google_error_message($decoded, $body, $code));
            }
            $out[$key] = is_array($decoded) ? $decoded : [];
        }
        return $out;
    }

    $multi = curl_multi_init();
    $handles = [];
    foreach ($requests as $key => $request) {
        $ch = curl_init($request['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($request['body'], JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => 'publishing-guru-admin/1.0',
        ]);
        curl_multi_add_handle($multi, $ch);
        $handles[$key] = $ch;
    }

    do {
        $status = curl_multi_exec($multi, $running);
        if ($running) {
            curl_multi_select($multi, 1.0);
        }
    } while ($running && $status === CURLM_OK);

    $out = [];
    $failure = null;
    foreach ($handles as $key => $ch) {
        $body = curl_multi_getcontent($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
        if ($body === false || $body === null || $body === '') {
            $failure ??= 'Could not reach Google: ' . ($error ?: 'empty response');
            continue;
        }
        $decoded = json_decode((string) $body, true);
        if ($code !== 200) {
            $failure ??= google_error_message($decoded, $body, $code);
            continue;
        }
        $out[$key] = is_array($decoded) ? $decoded : [];
    }
    curl_multi_close($multi);

    if ($failure !== null) {
        throw new RuntimeException($failure);
    }
    return $out;
}

/** Turn a Google error payload into something an admin can act on. */
function google_error_message($decoded, $raw, int $status): string
{
    $message = $decoded['error']['message'] ?? (is_string($decoded['error'] ?? null) ? $decoded['error'] : null);
    $description = $decoded['error_description'] ?? null;
    $text = trim((string) ($message ?: $description ?: (is_string($raw) ? substr($raw, 0, 300) : '')));
    $hints = [
        403 => ' — check that the service-account email has been given access to this property, and that the API is enabled in the Google Cloud project.',
        404 => ' — check the property ID / site URL in config.local.php.',
        400 => ' — the request was rejected; the property ID or site URL is probably in the wrong format.',
        401 => ' — the service-account key was rejected. It may have been deleted or disabled in Google Cloud.',
    ];
    return 'Google API error ' . $status . ($text !== '' ? ': ' . $text : '') . ($hints[$status] ?? '');
}

// ---------------------------------------------------------------------------
// Disk cache
// ---------------------------------------------------------------------------

function google_cache_write(string $file, array $value): void
{
    $dir = dirname($file);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return;
    }
    // Belt and braces: the cache holds access tokens, so keep it out of the web root's reach.
    if (!is_file($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    $tmp = $file . '.' . getmypid() . '.tmp';
    if (@file_put_contents($tmp, json_encode($value, JSON_UNESCAPED_SLASHES)) !== false) {
        @rename($tmp, $file);
    }
}

/**
 * Run $fetch at most once every google_cache_ttl() seconds for a given $key.
 *
 * On a failed refresh the last good payload is served with a 'stale' flag rather
 * than blanking the dashboard, and the error is returned alongside it.
 *
 * @return array{data:?array, error:?string, fetched_at:?int, stale:bool}
 */
function google_cached(string $key, callable $fetch, bool $forceRefresh = false, ?int $ttl = null): array
{
    $ttl ??= google_cache_ttl();
    $file = google_cache_dir() . '/' . preg_replace('/[^a-z0-9_.-]/i', '_', $key) . '.json';
    $cached = null;
    if (is_file($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded) && isset($decoded['data'])) {
            $cached = $decoded;
        }
    }
    $age = $cached ? time() - (int) ($cached['fetched_at'] ?? 0) : PHP_INT_MAX;
    if ($cached && !$forceRefresh && $age < $ttl) {
        return ['data' => $cached['data'], 'error' => null, 'fetched_at' => (int) $cached['fetched_at'], 'stale' => false];
    }

    try {
        $data = $fetch();
        $entry = ['data' => $data, 'fetched_at' => time()];
        google_cache_write($file, $entry);
        return ['data' => $data, 'error' => null, 'fetched_at' => $entry['fetched_at'], 'stale' => false];
    } catch (Throwable $e) {
        error_log('Google reporting (' . $key . '): ' . $e->getMessage());
        if ($cached) {
            return ['data' => $cached['data'], 'error' => $e->getMessage(), 'fetched_at' => (int) $cached['fetched_at'], 'stale' => true];
        }
        return ['data' => null, 'error' => $e->getMessage(), 'fetched_at' => null, 'stale' => false];
    }
}
