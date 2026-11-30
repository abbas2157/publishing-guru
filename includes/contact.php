<?php
/**
 * POST /api/contact: store a contact-form submission in pg_queries (shown in /admin/queries).
 * Called by the contact forms in app.js. Responds with JSON.
 */

// Which form the message came from; anything else is stored as 'contact'. Labelled in /admin by source_label().
const CONTACT_SOURCES = ['home', 'contact', 'kdp-coaching', 'review-management'];

const CONTACT_RATE_LIMIT = 5;        // submissions per IP ...
const CONTACT_RATE_WINDOW = 600;     // ... per this many seconds

function contact_respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($payload);
    exit;
}

/**
 * UTM tags, ad click type, referrer and landing page sent by app.js (captured when the visit
 * started), cleaned and cut to the column sizes in DB_QUERY_ATTRIBUTION_COLUMNS.
 */
function contact_attribution(array $in): array
{
    $text = fn(string $key, int $max) => mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) (is_scalar($in[$key] ?? null) ? $in[$key] : ''))), 0, $max);
    $url = function (string $key) use ($text): string {
        $value = $text($key, 255);
        return preg_match('~^(https?://|/)~i', $value) ? $value : '';
    };
    return [
        'utm_source' => $text('utm_source', 100),
        'utm_medium' => $text('utm_medium', 100),
        'utm_campaign' => $text('utm_campaign', 150),
        'utm_term' => $text('utm_term', 150),
        'utm_content' => $text('utm_content', 150),
        'click_id' => in_array($in['click_id'] ?? '', ['gclid', 'fbclid', 'msclkid', 'ttclid'], true) ? $in['click_id'] : '',
        'referrer' => $url('referrer'),
        'landing_page' => $url('landing_page'),
    ];
}

function contact_handle(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        contact_respond(['error' => 'Method not allowed'], 405);
    }
    // Only accept posts from this site's own pages.
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        contact_respond(['error' => 'Forbidden'], 403);
    }

    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) {
        $in = $_POST;
    }
    $field = fn(string $key, int $max) => mb_substr(trim((string) (is_scalar($in[$key] ?? null) ? $in[$key] : '')), 0, $max);

    // Which form this came from, checked against the whitelist once and reused below.
    $source = in_array($field('source', 20), CONTACT_SOURCES, true) ? $field('source', 20) : 'contact';

    // Honeypot. The field is named pg_hp, not "website": browsers autofill a field called
    // "website" or "url" from the saved address profile even with autocomplete="off", which
    // silently binned real enquiries. Hits are logged so a false positive is never invisible.
    if ($field('pg_hp', 200) !== '') {
        error_log(sprintf(
            'contact: honeypot hit, message discarded (source=%s, email=%s, ip=%s, ua=%s)',
            $source,
            $field('email', 190),
            $_SERVER['REMOTE_ADDR'] ?? '',
            mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120)
        ));
        contact_respond(['ok' => true]);
    }

    $name = $field('name', 150);
    $email = $field('email', 190);
    $phone = $field('phone', 50);
    $message = $field('message', 5000);
    // Same rules and wording as the browser-side checks in app.js; returned per field.
    $errors = [];
    if ($name === '') {
        $errors['name'] = 'Please enter your name.';
    }
    if ($email === '') {
        $errors['email'] = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'That email doesn’t look right. Please check it (e.g. name@example.com).';
    }
    if ($phone !== '' && strlen(preg_replace('/\D/', '', $phone)) < 7) {
        $errors['phone'] = 'Please enter a valid phone number, or leave it blank.';
    }
    // The KDP Coaching Program form makes the message optional (empty is fine there; a short one is not).
    if (mb_strlen($message) < 10 && !($message === '' && $source === 'kdp-coaching')) {
        $errors['message'] = $message === '' ? 'Please tell us a little about your project.' : 'Please add a few more details (at least 10 characters).';
    }
    if ($errors) {
        contact_respond(['error' => 'Please fix the highlighted fields.', 'fields' => $errors], 422);
    }

    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $since = date('Y-m-d H:i:s', time() - CONTACT_RATE_WINDOW);
    if ((int) db_value('SELECT COUNT(*) FROM pg_queries WHERE ip = ? AND created_at >= ?', [$ip, $since]) >= CONTACT_RATE_LIMIT) {
        contact_respond(['error' => 'Too many messages. Please try again in a few minutes.'], 429);
    }

    $attribution = contact_attribution(is_array($in['attribution'] ?? null) ? $in['attribution'] : []);
    db_query(
        'INSERT INTO pg_queries (source, service, name, email, phone, message, ip, user_agent, '
            . implode(', ', array_keys($attribution)) . ', created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, '
            . implode(', ', array_fill(0, count($attribution), '?')) . ', ?)',
        [
            $source,
            $field('service', 100),
            $name,
            $email,
            $phone,
            $message,
            $ip,
            mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ...array_values($attribution),
            date('Y-m-d H:i:s'),
        ]
    );
    contact_notify([
        'source' => $source,
        'service' => $field('service', 100),
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'message' => $message,
        'attribution' => $attribution,
    ]);
    contact_respond(['ok' => true]);
}

/** One header line's worth of user input, with anything that could inject a header removed. */
function contact_header_safe(string $value): string
{
    return trim(preg_replace('/[\r\n\x00]+/', ' ', $value));
}

/**
 * Email a new enquiry to QUERY_NOTIFY_EMAIL: one address, or several separated by commas.
 * Never throws and never changes the reply the visitor gets, because a mail server problem
 * must not look like a failed submission. Sending is off when QUERY_NOTIFY_EMAIL is ''.
 */
function contact_notify(array $q): void
{
    if (!defined('QUERY_NOTIFY_EMAIL') || QUERY_NOTIFY_EMAIL === '') {
        return;
    }
    // One address, or several separated by commas. Anything that is not a valid address is
    // dropped rather than passed to the mail server.
    $to = array_filter(array_map('trim', explode(',', QUERY_NOTIFY_EMAIL)), fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL));
    if (!$to) {
        error_log('contact: QUERY_NOTIFY_EMAIL holds no valid address, so no notification was sent');
        return;
    }
    $to = implode(', ', $to);
    $name = contact_header_safe($q['name']);
    $lines = [
        'A new enquiry came in through the ' . SITE_NAME . ' website.',
        '',
        'Form:     ' . ($q['source'] ?: 'contact'),
        'Service:  ' . ($q['service'] !== '' ? $q['service'] : '-'),
        'Name:     ' . $name,
        'Email:    ' . $q['email'],
        'Phone:    ' . ($q['phone'] !== '' ? $q['phone'] : '-'),
        'Received: ' . date('D j M Y, H:i'),
        '',
        'Message:',
        $q['message'] !== '' ? $q['message'] : '(none given)',
    ];
    $came = array_filter([
        'Campaign' => trim(($q['attribution']['utm_source'] ?? '') . ' ' . ($q['attribution']['utm_campaign'] ?? '')),
        'Landing page' => $q['attribution']['landing_page'] ?? '',
        'Referrer' => $q['attribution']['referrer'] ?? '',
    ]);
    if ($came) {
        $lines[] = '';
        $lines[] = 'Where they came from:';
        foreach ($came as $label => $value) {
            $lines[] = '  ' . $label . ': ' . $value;
        }
    }
    $lines[] = '';
    $lines[] = 'Open it in the dashboard: ' . SITE_URL . '/admin/queries';

    $subject = 'New enquiry: ' . ($q['service'] !== '' ? $q['service'] : 'website form') . ' - ' . $name;
    $headers = [
        'From: ' . SITE_NAME . ' <' . QUERY_NOTIFY_FROM . '>',
        'Reply-To: ' . contact_header_safe($q['email']),
        'Content-Type: text/plain; charset=UTF-8',
    ];
    try {
        $sent = @mail(
            $to,
            '=?UTF-8?B?' . base64_encode(contact_header_safe($subject)) . '?=',
            implode("\n", $lines),
            implode("\r\n", $headers)
        );
        if (!$sent) {
            error_log('contact: could not email the new enquiry to ' . $to . ' (the query is still saved)');
        }
    } catch (Throwable $e) {
        error_log('contact: notification email failed: ' . $e->getMessage());
    }
}
