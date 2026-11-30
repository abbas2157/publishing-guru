<?php
/**
 * Route table: URL path => page definition.
 *
 *  view        template under pages/ (without .php)
 *  name        short page name (breadcrumbs, sitemap)
 *  parent      parent route for breadcrumbs (defaults to '/')
 *  title       <title>
 *  description meta description (defaults to DEFAULT_DESCRIPTION)
 *  og_image    social share image (defaults to DEFAULT_OG_IMAGE)
 *  wrapper     classes on the page wrapper div
 *  track       Facebook Pixel ViewContent payload fired on page load
 *  schema      JSON-LD block(s) rendered in <head><meta charset="utf-8">
 */

$organizationSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    '@id' => SITE_URL . '/#organization',
    'name' => 'Publishing Guru',
    'url' => SITE_URL . '/',
    'logo' => SITE_URL . '/assets/publishing-guru-logo.png',
    'image' => SITE_URL . '/' . DEFAULT_OG_IMAGE,
    'description' => 'Publishing Guru is a US-focused professional service agency specializing in Amazon KDP book writing and publishing solutions. We help authors and publishers with end-to-end KDP services including profitable niche research, book formatting, cover design, A+ content creation, Amazon PPC ads management, and complete book creation from idea to launch. Since 2020, we have supported hundreds of clients with ethical, scalable, and compliant Kindle Direct Publishing solutions.',
    'foundingDate' => '2020',
    'areaServed' => ['@type' => 'Country', 'name' => 'United States'],
    'contactPoint' => [
        '@type' => 'ContactPoint',
        'telephone' => '+1-720-803-4953',
        'email' => CONTACT_EMAIL,
        'contactType' => 'customer support',
        'availableLanguage' => 'English',
        'url' => SITE_URL . '/contact',
    ],
    'sameAs' => [
        'https://www.instagram.com/publishinguru_kdp',
        'https://www.facebook.com/publishinguru',
        'https://www.linkedin.com/company/publishinguru/',
    ],
];

$websiteSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    '@id' => SITE_URL . '/#website',
    'name' => SITE_NAME,
    'url' => SITE_URL . '/',
    'publisher' => ['@id' => SITE_URL . '/#organization'],
    'inLanguage' => 'en-US',
];

$servicePackage = fn(string $name) => ['content_name' => $name, 'content_category' => 'Service Package'];

/** Route definition (with Service JSON-LD) for a service detail page. */
$service = fn(string $path, string $name, string $title, string $description, string $trackName = '') => [
    'view' => ltrim($path, '/'),
    'name' => $name,
    'parent' => '/services',
    'title' => $title,
    'description' => $description,
    'track' => $servicePackage($trackName ?: $name),
    'schema' => ['service-schema' => [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $name,
        'serviceType' => $name,
        'description' => $description,
        'url' => SITE_URL . $path,
        'provider' => ['@type' => 'Organization', '@id' => SITE_URL . '/#organization', 'name' => SITE_NAME, 'url' => SITE_URL . '/'],
        'areaServed' => ['@type' => 'Country', 'name' => 'United States'],
    ]],
];

return [
    '/' => [
        'view' => 'home',
        // Phones get a 10 KB hero texture; the media queries match the .hero-bg rules in pages/home.php.
        'preload' => [
            ['href' => 'hero-bg-mobile.webp', 'media' => '(max-width: 767px)'],
            ['href' => 'hero-bg.webp', 'media' => '(min-width: 768px)'],
        ],
        'name' => 'Home',
        'title' => 'Amazon Book Publishing Services | KDP Book Publisher USA',
        'description' => 'Done-for-you Amazon book publishing services to help authors write, publish, optimize, and scale compliant KDP books. Book a free strategy call today.',
        'schema' => ['home-organization-schema' => $organizationSchema, 'website-schema' => $websiteSchema],
    ],
    '/services' => [
        'view' => 'services',
        'name' => 'Services',
        'title' => 'Amazon KDP Publishing Services | Publishing Guru',
        'description' => 'Explore our full range of Amazon KDP publishing services including book creation, niche research, formatting, cover design, A+ content, and PPC ads management.',
    ],
    '/services/niche-keyword-research' => $service('/services/niche-keyword-research', 'Niche & Keyword Research',
        'KDP Niche & Keyword Research Service | Publishing Guru',
        'Find profitable, low-competition Amazon KDP niches and keywords tailored to your books. Data-driven research to help you dominate your market segment.'),
    '/services/book-formatting' => $service('/services/book-formatting', 'Book Formatting',
        'Kindle & Paperback Book Formatting Service | Publishing Guru',
        'Professional Kindle eBook and paperback formatting that meets Amazon KDP standards, so your book looks polished on every device and in print.'),
    '/services/amazon-ads' => $service('/services/amazon-ads', 'Amazon Ads Management',
        'Amazon Ads (PPC) Management for Authors | Publishing Guru',
        'Complete Amazon PPC strategy and ads management for KDP authors, built to maximize your book sales and return on ad spend.'),
    '/services/toc-creation' => $service('/services/toc-creation', 'TOC Creation',
        'Professional Table of Contents Creation | Publishing Guru',
        'Professionally designed Table of Contents for Kindle and print books that improves reader navigation and the overall reading experience.'),
    '/services/book-cover-design' => $service('/services/book-cover-design', 'Book Cover Design',
        'KDP Book Cover Design Service | Publishing Guru',
        'Eye-catching book cover design for eBooks and paperbacks that captures attention and drives sales. Two revisions included.'),
    '/services/a-content-design' => $service('/services/a-content-design', 'A+ Content Design',
        'Amazon A+ Content Design for Books | Publishing Guru',
        'Premium Amazon A+ Content design that enhances your book detail page and boosts conversion rates. Two revisions included.'),
    '/services/success-accelerator' => $service('/services/success-accelerator', 'A-to-Z Book Creation Services',
        'A-to-Z Book Creation Services | Publishing Guru',
        'Fast-track your Amazon KDP publishing success with a complete done-for-you book creation program and intensive support to build a thriving book business.',
        'Success Accelerator'),
    '/services/review-management' => (function () use ($organizationSchema, $websiteSchema, $servicePackage) {
        $path = '/services/review-management';
        $pageUrl = SITE_URL . $path;
        $title = 'Book Review Management Services for Amazon KDP Authors';
        $description = 'Ethical review management services for Amazon KDP authors. Get more honest reader reviews, editorial reviews and ratings that build trust. Book a free call.';
        // Visible FAQ and FAQPage markup come from the same list, so they always match.
        $faqs = require __DIR__ . '/review-management-faq.php';
        $offers = [
            'ARC Reader Team Building', 'Book Launch Review Strategy', 'Editorial Review Submissions',
            'Goodreads and BookBub Author Presence', 'Review Monitoring and Reporting',
            'Critical Review and Guideline Reporting', 'Back Matter Review Requests',
        ];
        $withoutContext = fn(array $schema) => array_diff_key($schema, ['@context' => true]);
        return [
            'view' => 'services/review-management',
            'name' => 'Review Management Services',
            'parent' => '/services',
            'title' => $title,
            'og_title' => 'Book Review Management Services | Publishing Guru',
            'description' => $description,
            // Dedicated 1200x630 share image once it is uploaded; the site default until then.
            'og_image' => is_file(__DIR__ . '/../assets/og-review-management.jpg') ? 'assets/og-review-management.jpg' : DEFAULT_OG_IMAGE,
            'og_image_alt' => 'Amazon book review management services by Publishing Guru',
            'track' => $servicePackage('Review Management'),
            'schema' => ['review-management-schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    $withoutContext($organizationSchema),
                    $withoutContext($websiteSchema),
                    [
                        '@type' => 'WebPage',
                        '@id' => $pageUrl . '#webpage',
                        'url' => $pageUrl,
                        'name' => $title,
                        'description' => $description,
                        'isPartOf' => ['@id' => SITE_URL . '/#website'],
                        'about' => ['@id' => $pageUrl . '#service'],
                        'breadcrumb' => ['@id' => $pageUrl . '#breadcrumb'],
                        'inLanguage' => 'en-US',
                        'datePublished' => '2026-11-05',
                        'dateModified' => '2026-11-05',
                    ],
                    [
                        '@type' => 'Service',
                        '@id' => $pageUrl . '#service',
                        'name' => 'Amazon Book Review Management Services',
                        'serviceType' => 'Book review management services',
                        'description' => 'Compliant review management for self-published authors and independent publishers: ARC reader teams, launch review strategy, editorial review submissions, Goodreads and BookBub presence, review monitoring and guideline reporting.',
                        'url' => $pageUrl,
                        'provider' => ['@id' => SITE_URL . '/#organization'],
                        'areaServed' => ['@type' => 'Country', 'name' => 'United States'],
                        'audience' => ['@type' => 'Audience', 'audienceType' => 'Self-published authors and independent publishers'],
                        'hasOfferCatalog' => [
                            '@type' => 'OfferCatalog',
                            'name' => 'Review Management Services',
                            'itemListElement' => array_map(fn($name) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $name]], $offers),
                        ],
                    ],
                    [
                        '@type' => 'FAQPage',
                        '@id' => $pageUrl . '#faq',
                        'mainEntity' => array_map(fn($f) => [
                            '@type' => 'Question',
                            'name' => $f['q'],
                            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                        ], $faqs),
                    ],
                ],
            ]],
        ];
    })(),
    '/blog' => [
        'view' => 'blog',
        'name' => 'Blog',
        'title' => 'Amazon KDP Publishing Blog – Tips & Guides | Publishing Guru',
        'description' => 'Practical Amazon KDP publishing tips, step-by-step guides and case studies on niches, formatting, covers, A+ content and Amazon ads.',
        'schema' => ['blog-schema' => [
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            '@id' => SITE_URL . '/blog#blog',
            'name' => SITE_NAME . ' Blog',
            'url' => SITE_URL . '/blog',
            'publisher' => ['@id' => SITE_URL . '/#organization'],
            'inLanguage' => 'en-US',
        ]],
    ],
    // Site search results: kept out of the sitemap and the index (Google's guidance for search pages).
    '/search' => [
        'view' => 'search',
        'name' => 'Search',
        'title' => 'Search | Publishing Guru',
        'description' => 'Search Publishing Guru services, pages and blog articles.',
        'robots' => 'noindex, follow',
        'sitemap' => false,
        'search' => false,
        'cms' => false,
    ],
    '/contact' => [
        'view' => 'contact',
        'name' => 'Contact',
        'title' => 'Contact Us | Publishing Guru',
        'description' => 'Get in touch with Publishing Guru about your Amazon KDP project. Ask about our publishing services and get expert help at every step of your journey.',
        'wrapper' => 'min-h-screen bg-background',
    ],
    '/book-call' => [
        'view' => 'book-call',
        'name' => 'Book a Call',
        'title' => 'Book a Free KDP Strategy Call | Publishing Guru',
        'description' => 'Schedule a free consultation with our Amazon KDP publishing experts to discuss your book project and discover how we can help you succeed.',
        'track' => ['content_name' => 'Book Free Strategy Call', 'content_category' => 'Consultation'],
    ],
    // Action Learning Program. Title, description and JSON-LD all come from includes/kcp-config.php,
    // the same file the page renders from, so the <head> and the visible page can never disagree.
    '/kdp-coaching-program' => (function () {
        require_once __DIR__ . '/kcp-helpers.php';
        $cfg = kcp_cfg();
        return [
            'view' => 'kdp-coaching-program',
            'name' => 'KDP Coaching Program',
            // Gives the Home > Services > KDP Coaching Program breadcrumb that layout.php builds,
            // so kcp_schema() deliberately leaves BreadcrumbList out: no duplicate markup.
            'parent' => '/services',
            'title' => $cfg['seo']['title'],
            'og_title' => $cfg['seo']['og_title'],
            'description' => $cfg['seo']['description'],
            'robots' => 'index, follow, max-snippet:-1, max-image-preview:large',
            // Dedicated 1200x630 share image once the client supplies it; the site default until then.
            'og_image' => is_file(__DIR__ . '/../assets/og-kdp-coaching-program.jpg') ? 'assets/og-kdp-coaching-program.jpg' : DEFAULT_OG_IMAGE,
            'og_image_alt' => 'Amazon KDP Coaching Program by Publishing Guru',
            'track' => ['content_name' => 'KDP Coaching Program', 'content_category' => 'Coaching Program'],
            'schema' => ['kdp-coaching-schema' => kcp_schema()],
        ];
    })(),
    // Shown after the KDP Coaching Program form is sent. Not indexed, not in the sitemap; fires the GA4 generate_lead event.
    '/kdp-coaching-program/thank-you' => [
        'view' => 'kdp-coaching-thank-you',
        'name' => 'Thank You',
        'title' => 'Thank You | Publishing Guru',
        'description' => 'Your KDP Coaching Program request has been received.',
        'robots' => 'noindex, follow',
        'sitemap' => false,
    ],
    '/kdp-flipping-web' => [
        'view' => 'kdp-flipping-web',
        'name' => 'Sell Your KDP Business',
        'title' => 'Sell Your Amazon KDP Business | Publishing Guru',
        'description' => 'Turn your publishing work into a profitable exit. Sell your Amazon KDP business with expert guidance from Publishing Guru.',
    ],
    '/amazon-kdp-course-book' => [
        'view' => 'amazon-kdp-course-book',
        'preload' => [[
            'href' => 'assets/kdp-banner-DbGG8k1i.webp',
            'srcset' => asset('assets/kdp-banner-828.webp') . ' 828w, ' . asset('assets/kdp-banner-DbGG8k1i.webp') . ' 1920w',
            'sizes' => '100vw',
        ]],
        'name' => 'Amazon KDP Course Book',
        'title' => 'Amazon KDP Course Book – KDP Made Simple | Publishing Guru',
        'description' => 'KDP Made Simple: a 30-minute, step-by-step Amazon KDP course book that teaches the complete publishing system. $35 one-time payment.',
        'wrapper' => 'min-h-screen bg-background',
        'track' => ['content_name' => 'Amazon KDP Course Book', 'content_category' => 'Course', 'value' => 35, 'currency' => 'USD'],
        // 1200x630 (the banner itself is too wide: share previews would crop its text).
        'og_image' => 'assets/kdp-banner-og.jpg',
        'og_image_alt' => 'KDP Made Simple – A 30-Minute Guide to Mastering the Science of Profitable Publishing',
        'schema' => ['product-schema' => [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => 'KDP Made Simple – Amazon KDP Course Book',
            'description' => 'A 30-minute guide to mastering the science of profitable publishing on Amazon KDP.',
            'image' => SITE_URL . '/assets/kdp-banner-DbGG8k1i.jpg',
            'brand' => ['@type' => 'Brand', 'name' => SITE_NAME],
            'offers' => [
                '@type' => 'Offer',
                'price' => '35.00',
                'priceCurrency' => 'USD',
                'availability' => 'https://schema.org/InStock',
                'url' => SITE_URL . '/amazon-kdp-course-book',
            ],
        ]],
    ],
];