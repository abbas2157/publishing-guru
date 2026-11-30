<?php
/**
 * Admin helpers: session/auth, CSRF, query data and small view helpers.
 */

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('pg_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => (BASE_PATH ?: '') . '/admin',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/** Signed-in admin username, or null. */
function admin_user(): ?string
{
    return $_SESSION['admin_user'] ?? null;
}

function admin_attempt_login(string $username, string $password): bool
{
    $ok = hash_equals(ADMIN_USERNAME, $username) && password_verify($password, ADMIN_PASSWORD_HASH);
    if (!$ok) {
        sleep(1); // slow down password guessing
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['admin_user'] = $username;
    unset($_SESSION['csrf']);
    return true;
}

function admin_logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_valid($token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/**
 * All stored queries, newest first. Each query:
 * id, created_at (ISO 8601), source (one of CONTACT_SOURCES in includes/contact.php), service, name, email, phone, message, status (new|read|replied), plus the attribution columns (DB_QUERY_ATTRIBUTION_COLUMNS)
 */
function admin_queries(): array
{
    $rows = db_all('SELECT id, created_at, source, service, name, email, phone, message, status, ' . implode(', ', array_keys(DB_QUERY_ATTRIBUTION_COLUMNS)) . ' FROM pg_queries ORDER BY created_at DESC, id DESC');
    return array_map(function ($row) {
        $row['id'] = (string) $row['id'];
        $row['created_at'] = db_iso($row['created_at']);
        return $row;
    }, $rows);
}

function admin_find_query(array $queries, string $id): ?array
{
    foreach ($queries as $query) {
        if ($query['id'] === $id) {
            return $query;
        }
    }
    return null;
}

function admin_set_query_status(int $id, string $status): void
{
    db_query('UPDATE pg_queries SET status = ? WHERE id = ?', [$status, $id]);
}

/** Contact-form service value (or homepage label) to a display label. */
function service_label(?string $service): string
{
    return INQUIRY_SERVICES[$service] ?? ($service ?: 'General Inquiry');
}

const QUERY_STATUSES = ['new' => 'New', 'read' => 'Read', 'replied' => 'Replied'];

function status_badge(?string $status): string
{
    $status = isset(QUERY_STATUSES[$status]) ? $status : 'new';
    return '<span class="badge badge-' . $status . '">' . QUERY_STATUSES[$status] . '</span>';
}

function source_label(?string $source): string
{
    // Keys match CONTACT_SOURCES in includes/contact.php (the data-contact-form value on each form).
    return [
        'home' => 'Homepage form',
        'contact' => 'Contact page',
        'kdp-coaching' => 'KDP Coaching Program',
        'review-management' => 'Review Management',
    ][$source] ?? 'Contact page';
}

/** "Just now", "5 min ago", "3 days ago", or a date for anything older than a week. */
function time_ago(string $iso): string
{
    $ts = strtotime($iso);
    if (!$ts) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' h ago';
    if ($diff < 604800) return ($d = floor($diff / 86400)) . ($d == 1 ? ' day ago' : ' days ago');
    return date('M j, Y', $ts);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(fn($p) => mb_substr($p, 0, 1), array_slice($parts, 0, 2));
    return mb_strtoupper(implode('', $letters)) ?: '?';
}

/** Lucide-style stroke icons used across the admin UI. */
function admin_icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'menu' => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'sparkle' => '<path d="M12 3l1.9 5.8L20 10.7l-5.8 1.9L12 18.5l-1.9-5.9L4 10.7l6.1-1.9z"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
        'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
        'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'file-text' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.09-3.09a2 2 0 0 0-2.82 0L6 21"/>',
        'code' => '<path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/>',
        'type' => '<path d="M4 7V4h16v3"/><path d="M9 20h6"/><path d="M12 4v16"/>',
        'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'alert' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
        'reset' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
        'layers' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
        'help' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'chevron-up' => '<path d="m18 15-6-6-6 6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'pen' => '<path d="M12 20h9"/><path d="M16.38 3.62a1 1 0 0 1 3 3L7.37 18.64a2 2 0 0 1-.85.5l-2.87.84a.5.5 0 0 1-.62-.62l.84-2.87a2 2 0 0 1 .5-.85z"/>',
        'eye' => '<path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c4.67 0 8.6 3 9.94 7a10.76 10.76 0 0 1-1.44 2.49"/><path d="M14.08 14.16a3 3 0 0 1-4.24-4.24"/><path d="M17.48 17.5A10.74 10.74 0 0 1 12 19c-4.67 0-8.6-3-9.94-7a10.76 10.76 0 0 1 4.46-5.51"/><path d="m2 2 20 20"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'folder' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'activity' => '<path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2"/>',
        'trending-up' => '<path d="M16 7h6v6"/><path d="m22 7-8.5 8.5-5-5L2 17"/>',
        'bar-chart' => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M7 16v-5"/><path d="M12 16V8"/><path d="M17 16v-3"/>',
    ];
    return '<svg xmlns="http://www.w3.org/2000/svg" class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

/** Labelled, non-empty attribution fields of a query (UTM tags, ad click, referrer, landing page). */
function query_attribution(array $q): array
{
    $clicks = ['gclid' => 'Google Ads click', 'fbclid' => 'Facebook / Instagram click', 'msclkid' => 'Microsoft Ads click', 'ttclid' => 'TikTok Ads click'];
    $referrer = $q['referrer'] ?? '';
    return array_filter([
        'Source' => $q['utm_source'] ?? '',
        'Medium' => $q['utm_medium'] ?? '',
        'Campaign' => $q['utm_campaign'] ?? '',
        'Term' => $q['utm_term'] ?? '',
        'Content' => $q['utm_content'] ?? '',
        'Ad click' => $clicks[$q['click_id'] ?? ''] ?? '',
        'Referrer' => $referrer !== '' ? (parse_url($referrer, PHP_URL_HOST) ?: $referrer) : '',
        'Landing page' => $q['landing_page'] ?? '',
    ], fn($v) => $v !== '');
}

/** Short "where from" label for the queries table: UTM source, else referring site. */
function query_source_short(array $q): string
{
    if (($q['utm_source'] ?? '') !== '') {
        return $q['utm_source'] . (($q['utm_campaign'] ?? '') !== '' ? ' · ' . $q['utm_campaign'] : '');
    }
    return ($q['referrer'] ?? '') !== '' ? (string) parse_url($q['referrer'], PHP_URL_HOST) : '';
}
