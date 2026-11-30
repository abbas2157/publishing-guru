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
    $site = SITE_URL . '/';
    $orgId = SITE_URL . '/#organization';
    $siteId = SITE_URL . '/#website';
    $pageId = $url . '#webpage';
    $serviceId = $url . '#service';
    $courseId = $url . '#course';
    $personId = SITE_URL . '/#' . strtolower(str_replace(' ', '-', $cfg['founder']['name']));
    $days = (int) $cfg['program']['delivery_days'];
    $prices = array_column($cfg['programs'], 'price');
    $phone = preg_replace('/[^\d+]/', '', (string) $cfg['site']['phone']);
    $ogFile = is_file(__DIR__ . '/../assets/og-kdp-coaching-program.jpg') ? 'assets/og-kdp-coaching-program.jpg' : DEFAULT_OG_IMAGE;
    $image = SITE_URL . '/' . ltrim($ogFile, '/');
    $us = ['@type' => 'Country', 'name' => 'United States'];
    $kdp = [
        '@type' => 'Thing',
        'name' => 'Amazon Kindle Direct Publishing (KDP)',
        'sameAs' => ['https://en.wikipedia.org/wiki/Kindle_Direct_Publishing', 'https://kdp.amazon.com/'],
    ];
    $priceList = implode(', ', array_map(fn($p) => '$' . number_format($p), array_slice($prices, 0, -1))) . ' or $' . number_format(end($prices));

    // One Offer per program; the Service, its OfferCatalog and the Course all point at these by @id.
    $offers = [];
    $offerRefs = [];
    foreach ($cfg['programs'] as $program) {
        $offerId = $url . '#offer-' . $program['key'];
        $offers[] = [
            '@type' => 'Offer',
            '@id' => $offerId,
            'name' => $program['name'],
            'description' => $program['best_for'] . ' Includes: ' . implode('; ', $program['items']) . '.',
            'price' => (string) $program['price'],
            'priceCurrency' => 'USD',
            'availability' => 'https://schema.org/InStock',
            'category' => 'Paid',
            'url' => $url . '#programs',
            'seller' => ['@id' => $orgId],
            'itemOffered' => [
                '@type' => 'Service',
                'name' => 'Amazon KDP Coaching Program: ' . $program['title'],
                'provider' => ['@id' => $orgId],
            ],
        ];
        $offerRefs[] = ['@id' => $offerId];
    }

    $description = 'Amazon KDP coaching with a done-for-you book launch. ' . SITE_NAME . "'s team researches, writes, designs and publishes 1, 2 or 3 books on the client's own Kindle Direct Publishing account within " . $days . ' days, while the client learns the full process in live workshops, with special focus on Amazon Ads. Programs cost ' . $priceList . '. Copyright and royalties stay with the client.';

    $graph = [];

    $graph[] = [
        '@type' => 'Organization',
        '@id' => $orgId,
        'name' => SITE_NAME,
        'legalName' => $cfg['site']['legal_name'],
        'url' => $site,
        'logo' => ['@type' => 'ImageObject', 'url' => SITE_URL . '/assets/publishing-guru-logo.png'],
        'image' => $image,
        'foundingDate' => '2020',
        'founder' => ['@id' => $personId],
        'areaServed' => $us,
        'knowsAbout' => ['Amazon Kindle Direct Publishing', 'KDP coaching', 'Amazon Ads for books', 'Self-publishing', 'Buying and selling KDP businesses'],
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'telephone' => $phone,
            'contactType' => 'sales',
            'areaServed' => 'US',
            'availableLanguage' => ['English'],
        ],
        'sameAs' => ['https://flippa.com/users/4166582', 'https://whatsapp.com/channel/0029VbCBXSvFnSzB6ckpzM3p'],
    ];

    $graph[] = [
        '@type' => 'WebSite',
        '@id' => $siteId,
        'name' => SITE_NAME,
        'url' => $site,
        'publisher' => ['@id' => $orgId],
        'inLanguage' => 'en-US',
    ];

    $graph[] = [
        '@type' => 'WebPage',
        '@id' => $pageId,
        'url' => $url,
        'name' => $cfg['seo']['title'],
        'description' => $cfg['seo']['description'],
        'inLanguage' => 'en-US',
        'isPartOf' => ['@id' => $siteId],
        'about' => ['@id' => $serviceId],
        'mainEntity' => ['@id' => $serviceId],
        'breadcrumb' => ['@id' => $url . '#breadcrumb'],
        'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $image, 'width' => 1200, 'height' => 630],
        'datePublished' => '2026-11-25',
        'dateModified' => $cfg['site']['updated'],
        'author' => ['@id' => $personId],
        'publisher' => ['@id' => $orgId],
    ];

    $graph[] = [
        '@type' => 'Service',
        '@id' => $serviceId,
        'name' => 'Amazon KDP Coaching Program',
        'alternateName' => ['KDP Coaching Program', 'Amazon KDP Coach', 'Action Learning Program', 'Done-for-You KDP Book Launch with Coaching'],
        'serviceType' => 'Amazon KDP coaching and done-for-you book launch',
        'category' => 'Self-publishing coaching',
        'description' => $description,
        'url' => $url,
        'image' => $image,
        'provider' => ['@id' => $orgId],
        'brand' => ['@id' => $orgId],
        'about' => $kdp,
        'areaServed' => [$us, ['@type' => 'Place', 'name' => 'Worldwide']],
        'audience' => [
            '@type' => 'Audience',
            'audienceType' => 'First-time authors, side-business builders, KDP investors and authors whose books are not selling',
        ],
        'availableChannel' => [
            '@type' => 'ServiceChannel',
            'serviceUrl' => $url . '#contact',
            'servicePhone' => ['@type' => 'ContactPoint', 'telephone' => $phone, 'contactType' => 'sales'],
            'availableLanguage' => ['@type' => 'Language', 'name' => 'English'],
        ],
        'offers' => [
            '@type' => 'AggregateOffer',
            'priceCurrency' => 'USD',
            'lowPrice' => (string) min($prices),
            'highPrice' => (string) max($prices),
            'offerCount' => count($prices),
            'offers' => $offers,
        ],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'KDP Coaching Programs',
            'itemListElement' => $offerRefs,
        ],
    ];

    $graph[] = [
        '@type' => 'Course',
        '@id' => $courseId,
        'name' => 'Amazon KDP Coaching Program (Action Learning Program)',
        'alternateName' => ['Amazon KDP Coaching Program', 'KDP Coaching'],
        'description' => $description,
        'url' => $url,
        'image' => $image,
        'inLanguage' => 'en-US',
        'educationalLevel' => 'Beginner',
        'coursePrerequisites' => 'None. Built for beginners; a free KDP account in your name is required.',
        'dateModified' => $cfg['site']['updated'],
        'about' => $kdp,
        'teaches' => [
            'Amazon KDP niche and keyword research',
            'Book formatting and cover design',
            'Amazon listing optimization and A+ Content',
            'Publishing on Kindle Direct Publishing',
            'Amazon Ads (Sponsored Products) for books',
            'Reading royalties and break-even ACoS',
        ],
        'provider' => ['@id' => $orgId],
        'instructor' => ['@id' => $personId],
        'hasCourseInstance' => [
            '@type' => 'CourseInstance',
            'courseMode' => 'Online',
            'courseWorkload' => 'P' . $days . 'D',
            'instructor' => ['@id' => $personId],
        ],
        'offers' => $offerRefs,
    ];

    $person = [
        '@type' => 'Person',
        '@id' => $personId,
        'name' => $cfg['founder']['name'],
        'jobTitle' => $cfg['founder']['job_title'],
        'url' => $url . '#founder',
        'description' => $cfg['founder']['name'] . ' is the ' . $cfg['founder']['job_title'] . ' of ' . SITE_NAME . ', with 5+ years of Amazon KDP and self-publishing experience and a verified seller record on Flippa.',
        'worksFor' => ['@id' => $orgId],
        'knowsAbout' => ['Amazon Kindle Direct Publishing', 'Amazon Ads for books', 'Buying and selling KDP businesses', 'Self-publishing'],
        'sameAs' => array_values($cfg['founder']['same_as']),
    ];
    if (!empty($cfg['founder']['photo'])) {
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
        $graph[] = ['@type' => 'FAQPage', '@id' => $url . '#faq', 'isPartOf' => ['@id' => $pageId], 'mainEntity' => $questions];
    }

    return ['@context' => 'https://schema.org', '@graph' => $graph];
}
