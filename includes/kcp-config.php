<?php
/**
 * Action Learning Program (/kdp-coaching-program) — single source of truth.
 *
 * Every price, fact and FAQ on the page AND in the JSON-LD comes from this file, so the
 * visible page and the schema can never disagree. Adapted from the agency package
 * (includes/kcp/config.php) — keep the key names so their updates stay easy to merge.
 *
 * RULE: null means "we don't have real data yet".
 *   - Live page: the row / sentence / card / FAQ is hidden automatically.
 *   - Preview (?preview=<KCP_PREVIEW_KEY>): shows a yellow [placeholder] instead.
 * Never replace a null with invented text.
 *
 * Keys the agency package has that this site supplies already, so they are dropped here:
 *   site.base_url (SITE_URL), site.site_header_file / site_footer_file (includes/header.php,
 *   includes/footer.php), site.ga4_id (GA4 is loaded globally in includes/layout.php).
 */

return [
    'site' => [
        'brand'      => SITE_NAME,
        'legal_name' => 'Publishing Guru LLC',
        'phone'      => '+1 720-803-4953',
        'whatsapp'   => WHATSAPP_NUMBER,
        'path'       => '/kdp-coaching-program',
        'updated'    => '2026-11-24',          // change on every real content update
    ],

    'seo' => [
        'title'       => 'Amazon KDP Coaching Program: Launch a Book in 45 Days | Publishing Guru',
        'description' => 'Amazon KDP coaching with a done-for-you launch: our team publishes 1 to 3 books on your KDP account in 45 days while you learn Amazon Ads. From $1,150.',
        'og_title'    => 'Amazon KDP Coaching Program: Launch Your Book While You Learn',
        'h1'          => 'Amazon KDP Coaching Program: Launch Your Book While You Learn the Whole Process',
    ],

    'founder' => [
        'name'      => 'Adnan Zaka',
        'job_title' => 'Founder & CEO',
        'photo'     => null,                   // e.g. 'assets/adnan-zaka.webp' (WebP, square)
        'quote'     => null,                   // one sentence in Adnan's own words
        'same_as'   => [
            'https://flippa.com/users/4166582',
            // 'https://www.linkedin.com/in/...',
            // 'https://www.youtube.com/@...',
        ],
    ],

    'proof' => [
        'flippa_url'          => 'https://flippa.com/users/4166582',
        'flippa_transactions' => 13,
        'flippa_value'        => '$33,853',
        'flippa_feedback'     => '100%',
        'flippa_since'        => 'May 2024',
        'flippa_as_of'        => null,         // e.g. 'November 2026'
        'flippa_image'        => 'assets/kcp-flippa-profile.webp',
        'books_launched'      => null,         // one TRUE number, used everywhere
        'videos' => [
            [
                'id' => '5Lk681zoQcI',
                'title' => 'How to Start an Amazon KDP Business as an Investor',
                'alt' => 'Adnan Zaka explains Amazon KDP as an investment',
                'thumb' => 'assets/kcp-video-investor.webp',
                'summary' => null,             // one line of text per video
            ],
            [
                'id' => 'eAOTynlG7vM',
                'title' => 'Amazon Kindle Services: Customer Reviews',
                'alt' => 'Publishing Guru client review of the KDP book launch program',
                'thumb' => 'assets/kcp-video-review.webp',
                'summary' => null,
            ],
        ],
    ],

    'program' => [
        'delivery_days'    => 45,
        'workshop_format'  => null,            // e.g. 'Live on Zoom, 60 minutes each, recorded'
        'book_type'        => null,            // e.g. 'Nonfiction guides of 80 to 150 pages'
        'ai_policy'        => null,            // your exact AI-use policy (one or two sentences)
        'ads_budget_hint'  => null,            // e.g. 'We recommend starting with $10 to $15 per day'
        'payment_terms'    => null,            // e.g. 'Pay in full or in 2 instalments'
        'refund_url'       => null,            // e.g. '/refund-policy'
        'reply_time'       => null,            // e.g. '24 hours'
        'countries'        => null,            // answer for "Do you work outside the US?"
        'webinar_next'     => null,            // e.g. 'Saturday, December 13, 2026, 11:00 AM ET'
    ],

    // Prices: change here only. Cards, compare table, at-a-glance, FAQ and schema all follow.
    'programs' => [
        [
            'key' => 'p1', 'label' => 'Program 1 · Basic', 'name' => 'Program 1: 1 Book Launch', 'title' => '1 Book Launch',
            'price' => 1150, 'books' => 1, 'workshops' => 2, 'featured' => false, 'ads_days' => 0,
            'best_for' => 'First-time authors who want one book done right.',
            'items' => ['1 book launched from A to Z', 'Niche & keyword research', 'Writing, formatting & table of contents', 'Cover design & A+ Content', 'KDP publishing & launch', 'Full process learning, especially Amazon Ads', '2 live training workshops'],
        ],
        [
            'key' => 'p2', 'label' => 'Program 2 · Recommended', 'name' => 'Program 2: 2 Book Launch', 'title' => '2 Book Launch',
            'price' => 1750, 'books' => 2, 'workshops' => 3, 'featured' => true, 'ads_days' => 0,
            'best_for' => 'Side-business builders. Two books let you compare results and learn faster.',
            'items' => ['2 books launched from A to Z', 'Niche & keyword research for each book', 'Writing, formatting, cover & A+ Content', 'KDP publishing & launch', 'Full process learning, especially Amazon Ads', '3 live training workshops'],
        ],
        [
            'key' => 'p3', 'label' => 'Program 3 · Expert Run-Up', 'name' => 'Program 3: 3 Books + Expert Run-Up', 'title' => '3 Books + 60 Days of Ads',
            'price' => 2650, 'books' => 3, 'workshops' => 4, 'featured' => false, 'ads_days' => 60,
            'best_for' => 'Investors and anyone who wants expert ad management in the critical first two months.',
            'items' => ['3 books launched from A to Z', 'Niche & keyword research for each book', 'Writing, formatting, cover & A+ Content', 'KDP publishing & launch', 'Full process learning, especially Amazon Ads', '4 live training workshops', '60 days from launch day: our Ads team keeps managing your ads, with workshops'],
        ],
    ],

    // 45-day timeline. Set to true once your team has agreed the day ranges.
    'timeline_confirmed' => false,
    'timeline' => [
        ['days' => 'Days 1 to 7',   'name' => 'Research',     'text' => 'Niche and keyword research, book concept and outline approved by you. Workshop: how to choose a niche.'],
        ['days' => 'Days 8 to 30',  'name' => 'Create',       'text' => 'Writing, editing, proofreading, formatting and cover design, with your feedback at each milestone.'],
        ['days' => 'Days 31 to 40', 'name' => 'Publish',      'text' => 'Listing, keywords, categories, A+ Content and publishing on your KDP account. Workshop: listing and pricing.'],
        ['days' => 'Days 41 to 45', 'name' => 'Launch & Ads', 'text' => 'Amazon Ads campaigns go live and you learn to manage them. Workshop: Amazon Ads.'],
        ['days' => 'Program 3 only: Days 45 to 105', 'name' => '60 days of ads management', 'text' => 'Our Ads team manages and optimizes your campaigns for 60 days, with ongoing workshops.'],
    ],

    // ONLY with written client permission. Empty array = the section is hidden on the live page.
    'case_studies' => [
        // ['book' => 'Book title', 'amazon_url' => 'https://www.amazon.com/dp/XXXXXXXXXX', 'client' => 'Sarah, USA', 'type' => 'Nonfiction guide', 'days' => 43, 'quote' => '...'],
    ],

    // Internal links. null = the link is hidden until the page exists.
    'links' => [
        'royalties_post'   => '/blog/amazon-kdp-royalties-explained',
        'ads_service'      => '/services/amazon-ads',
        'sell_kdp'         => '/kdp-flipping-web',
        'buy_build_guide'  => null,            // new guide, week 3
        'privacy'          => null,            // e.g. '/privacy-policy'
        'blog'             => '/blog',
        'services'         => '/services',
        'book_call'        => '/book-call',
        'whatsapp_channel' => 'https://whatsapp.com/channel/0029VbCBXSvFnSzB6ckpzM3p',
        'facebook_group'   => null,            // real group URL (the client design had '#')
    ],

    'faqs' => [
        ['q' => 'What is the Action Learning Program?', 'a' => 'A done-for-you KDP launch combined with training. We create and publish your book(s) from A to Z, and you learn the full process, especially Amazon Ads management. Programs cost {p1}, {p2} or {p3} and take {days} days.'],
        ['q' => 'What is KDP coaching?', 'a' => 'KDP coaching is one-to-one or small-group guidance on publishing and selling books through Amazon Kindle Direct Publishing: picking a niche, preparing the book, publishing it and promoting it with Amazon Ads. Our Action Learning Program adds a done-for-you launch, so our team does the work on your real book while you learn each step.'],
        ['q' => 'What does a KDP coach do?', 'a' => 'A KDP coach helps you make the decisions that decide whether a book sells: niche, title, cover, listing, price and ads. A good coach also reviews your work and catches mistakes before they cost you money.'],
        ['q' => 'How much does KDP coaching cost?', 'a' => 'Single coaching calls on freelance marketplaces typically cost $50 to $250, and large programs can cost several thousand dollars. Our program costs {p1} for one book, {p2} for two books and {p3} for three books with 60 days of ads management.'],
        ['q' => 'Is a KDP coach better than a KDP course?', 'a' => 'A course teaches the general process and leaves the work to you. Coaching with a done-for-you launch gives you a live book and personal feedback. If you only want theory and have plenty of time, a course is cheaper.'],
        ['q' => 'How long does it take to publish a book on Amazon KDP?', 'a' => 'Once your files are ready, KDP usually reviews a new book within about 72 hours. Preparing the book takes longer. In our program, research, writing, design, publishing and launch take {days} days from payment.'],
        ['q' => 'Who owns the books and the royalties?', 'a' => 'You do. The books are published on your own KDP account, the copyright stays with you, and Amazon pays royalties directly to your bank account.'],
        ['q' => 'Do I need my own KDP account?', 'a' => 'Yes. A free KDP account in your name is required, because your books and royalties must belong to you. We help you set it up correctly; you enter your own tax and payment details.'],
        ['q' => 'Is the Amazon Ads budget included?', 'a' => 'No. Campaign setup, training and (in Program 3) 60 days of management are included, but the ad spend itself is paid by you directly to Amazon.', 'extra' => 'ads_budget_hint'],
        ['q' => 'What kind of book will you create?', 'a' => null, 'from' => 'book_type'],
        ['q' => 'Do you use AI to write the books?', 'a' => null, 'from' => 'ai_policy', 'suffix' => ' Amazon requires publishers to disclose AI-generated text, images and translations, and we follow that rule for every book.'],
        ['q' => 'What is the 60-day expert run-up in Program 3?', 'a' => 'Starting on your launch day, for 60 days our Ads Expert Team keeps managing your Amazon Ads and continues running workshops with you, so your books keep gaining momentum while you build your skills.'],
        ['q' => 'Can you guarantee I will make money?', 'a' => 'No. No honest provider can guarantee income from Amazon KDP. Results depend on niche, book quality, price, ad spend and market conditions. We give you realistic numbers, not promises.'],
        ['q' => "I'm an investor, not a writer. Is this for me?", 'a' => 'Yes. Many clients want to own a portfolio of books rather than write them. You make the business decisions and learn how the business works; our team handles the production.'],
        ['q' => 'Do I need experience or special skills?', 'a' => 'No. The program is built for beginners. You learn on your own book, one step at a time.'],
        ['q' => 'Do you work with clients outside the United States?', 'a' => null, 'from' => 'countries'],
        ['q' => 'Is there a way to learn more before I decide?', 'a' => 'Yes. Join our free monthly webinar, watch our videos on this page, follow our WhatsApp channel, or book a free strategy call to talk through your goals.'],
        ['q' => 'How do I start?', 'a' => 'Book a free strategy call or send the form on this page. After the call we send a secure payment link, and your {days}-day program starts on payment.'],
    ],

    /**
     * Form options. The key is the ?program= value a "Get Started" button sends, so it
     * preselects without JavaScript; the label is what /admin/queries records.
     */
    'form' => [
        'service_options' => [
            'p1'      => 'Program 1: 1 Book Launch',
            'p2'      => 'Program 2: 2 Book Launch',
            'p3'      => 'Program 3: 3 Books + 60 Days of Ads',
            'webinar' => 'Free monthly webinar',
            'unsure'  => 'Not sure yet: help me choose',
            'general' => 'General inquiry',
        ],
    ],
];
