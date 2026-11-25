<?php
/**
 * Helpers for the Action Learning Program page (pages/kdp-coaching-program.php).
 *
 * Adapted from the agency package (includes/kcp/bootstrap.php). Everything that this site
 * already provides was dropped: e() lives in includes/functions.php, the database in
 * includes/db.php, and the form posts to /api/contact like every other form on the site.
 *
 * Preview mode is OFF unless KCP_PREVIEW_KEY is defined in config.local.php (gitignored and
 * blocked by .htaccess), so a secret is never committed and the live page can never show
 * placeholders by accident.
 */

/** The page's content config, loaded once. */
function kcp_cfg(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/kcp-config.php';
    }
    return $cfg;
}

/** 1150 => "$1,150" */
function kcp_money(int $amount): string
{
    return '$' . number_format($amount);
}

/** True while previewing with ?preview=<KCP_PREVIEW_KEY>. Always false on the live page. */
function kcp_preview(): bool
{
    static $on = null;
    if ($on === null) {
        $on = defined('KCP_PREVIEW_KEY') && KCP_PREVIEW_KEY !== ''
            && isset($_GET['preview']) && hash_equals(KCP_PREVIEW_KEY, (string) $_GET['preview']);
    }
    return $on;
}

/** A value is "real" when it isn't null, '' or []. */
function kcp_has($value): bool
{
    return $value !== null && $value !== '' && $value !== [];
}

/** Should a block render at all? Real data, or preview mode showing what's missing. */
function kcp_show($value): bool
{
    return kcp_has($value) || kcp_preview();
}

/** The escaped value, a yellow [placeholder] in preview, or nothing on the live page. */
function kcp_val($value, string $label): string
{
    if (kcp_has($value)) {
        return e($value);
    }
    return kcp_preview() ? '<span class="todo">[' . e($label) . ']</span>' : '';
}

/** An implementation note for the client; rendered in preview mode only. */
function kcp_note(string $title, string $text): string
{
    return kcp_preview() ? '<p class="bp"><b>' . e($title) . '</b>' . e($text) . '</p>' : '';
}

/** Replace the {p1} {p2} {p3} {days} tokens used in FAQ answers with the real values. */
function kcp_tokens(string $text): string
{
    $cfg = kcp_cfg();
    $map = ['{days}' => (string) $cfg['program']['delivery_days']];
    foreach ($cfg['programs'] as $program) {
        $map['{' . $program['key'] . '}'] = kcp_money($program['price']);
    }
    return strtr($text, $map);
}

/**
 * FAQs with their answers resolved. An answer can come straight from 'a', or from a
 * program value named in 'from'. Unanswerable FAQs are dropped on the live page, so an
 * empty answer can never reach the visitor or the FAQPage schema.
 */
function kcp_faqs(): array
{
    $cfg = kcp_cfg();
    $out = [];
    foreach ($cfg['faqs'] as $faq) {
        $answer = $faq['a'];
        if ($answer === null && isset($faq['from'])) {
            $source = $cfg['program'][$faq['from']] ?? null;
            $answer = kcp_has($source) ? $source . ($faq['suffix'] ?? '') : null;
        }
        if ($answer !== null && isset($faq['extra']) && kcp_has($cfg['program'][$faq['extra']] ?? null)) {
            $answer .= ' ' . $cfg['program'][$faq['extra']] . '.';
        }
        if ($answer === null) {
            if (kcp_preview()) {
                $out[] = ['q' => $faq['q'], 'a' => null, 'todo' => $faq['from'] ?? 'answer'];
            }
            continue;
        }
        $out[] = ['q' => $faq['q'], 'a' => kcp_tokens($answer)];
    }
    return $out;
}

/**
 * JSON-LD for the page: Course (with one Offer per program), Person (the coach), FAQPage
 * and BreadcrumbList. Built from the same config as the visible page, so prices and answers
 * can never disagree. Returned as an array for the 'schema' key in includes/routes.php.
 */
function kcp_schema(): array
{
    $cfg = kcp_cfg();
    $url = SITE_URL . $cfg['site']['path'];
    $orgId = SITE_URL . '/#organization';
    $personId = SITE_URL . '/#' . strtolower(str_replace(' ', '-', $cfg['founder']['name']));
    $days = (int) $cfg['program']['delivery_days'];

    $offers = [];
    foreach ($cfg['programs'] as $program) {
        $offers[] = [
            '@type' => 'Offer',
            'name' => $program['name'],
            'price' => (string) $program['price'],
            'priceCurrency' => 'USD',
            'category' => 'Paid',
            'availability' => 'https://schema.org/InStock',
            'url' => $url . '#programs',
        ];
    }

    $graph = [[
        '@type' => 'Course',
        '@id' => $url . '#course',
        'name' => 'Action Learning Program: Amazon KDP Coaching with a Done-for-You Book Launch',
        'alternateName' => ['Amazon KDP Coaching Program', 'KDP Coaching'],
        'description' => 'Amazon KDP coaching program in which ' . SITE_NAME . "'s team researches, writes, designs and publishes 1 to 3 books on the client's own KDP account within " . $days . ' days, while the client learns the full process in live workshops, with special focus on Amazon Ads.',
        'url' => $url,
        'inLanguage' => 'en-US',
        'educationalLevel' => 'Beginner',
        'dateModified' => $cfg['site']['updated'],
        'teaches' => [
            'Amazon KDP niche and keyword research',
            'Book formatting and cover design',
            'Amazon listing optimization and A+ Content',
            'Publishing on Kindle Direct Publishing',
            'Amazon Ads (Sponsored Products) for books',
            'Reading royalties and break-even ACoS',
        ],
        'provider' => ['@type' => 'Organization', '@id' => $orgId, 'name' => SITE_NAME, 'url' => SITE_URL . '/'],
        'instructor' => ['@id' => $personId],
        'hasCourseInstance' => [
            '@type' => 'CourseInstance',
            'courseMode' => 'Online',
            'courseWorkload' => 'P' . $days . 'D',
            'instructor' => ['@id' => $personId],
        ],
        'offers' => $offers,
    ]];

    $person = [
        '@type' => 'Person',
        '@id' => $personId,
        'name' => $cfg['founder']['name'],
        'jobTitle' => $cfg['founder']['job_title'],
        'worksFor' => ['@id' => $orgId],
        'knowsAbout' => ['Amazon Kindle Direct Publishing', 'Amazon Ads for books', 'Buying and selling KDP businesses', 'Self-publishing'],
        'sameAs' => array_values($cfg['founder']['same_as']),
    ];
    if (kcp_has($cfg['founder']['photo'])) {
        $person['image'] = SITE_URL . '/' . ltrim($cfg['founder']['photo'], '/');
    }
    $graph[] = $person;

    // Only answered FAQs: a placeholder must never reach the schema.
    $questions = [];
    foreach (kcp_faqs() as $faq) {
        if ($faq['a'] === null) {
            continue;
        }
        $questions[] = ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]];
    }
    if ($questions) {
        $graph[] = ['@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $questions];
    }

    return ['@context' => 'https://schema.org', '@graph' => $graph];
}
