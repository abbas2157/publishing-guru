<?php
/**
 * /services/review-management — book review management services.
 *
 * Fill these in before/after launch. Empty values keep the related block hidden,
 * so no placeholder text ever reaches visitors.
 */
$rmTestimonials = [
    // ['quote' => '2–3 sentence testimonial (real, with permission)', 'name' => 'Full Name', 'book' => 'Book Title'],
];
$rmAuthor = [
    'name' => '',      // e.g. 'Jane Doe'
    'role' => '',      // e.g. 'Head of Book Marketing'
    'bio' => '',       // 1–2 sentences
    'linkedin' => '',  // full LinkedIn profile URL
];
$rmUpdated = '2026-11-05';
// Prices for the plan cards; '' shows "Ask for a quote".
$rmPlans = [
    ['name' => 'Launch Review Plan', 'price' => '', 'unit' => '', 'text' => 'For new releases: ARC team, launch timing and editorial review submissions.'],
    ['name' => 'Monthly Review Management', 'price' => '', 'unit' => 'per book', 'text' => 'For authors with several published books: monitoring, reporting and ongoing outreach.'],
    ['name' => 'Author Growth Bundle', 'price' => 'Custom quote', 'unit' => '', 'text' => 'Review management with editorial reviews, Amazon Ads and A+ Content.'],
];
$rmFaqs = require __DIR__ . '/../../includes/review-management-faq.php';

$rmIcon = fn(string $paths, string $class = 'rm-icon') => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $class . '" aria-hidden="true">' . $paths . '</svg>';
$check = $rmIcon('<path d="M20 6 9 17l-5-5"></path>', 'rm-check');
$cross = $rmIcon('<path d="M18 6 6 18"></path><path d="m6 6 12 12"></path>', 'rm-cross');
$arrow = '<img src="' . asset('assets/Arrow-dH2l6ufH.svg') . '" width="37" height="9" alt="" class="rm-btn-arrow">';
$link = fn(string $path, string $text) => '<a href="' . url($path) . '">' . $text . '</a>';

$services = [
    ['ARC Reader Team Building', '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>',
        'We build a team of genuine readers who love your genre and send them advance review copies of your book before or during publication. Readers are never required to post a review and are never asked for a positive one. The result is honest early feedback from real readers of your category.'],
    ['Book Launch Review Strategy', '<rect width="18" height="18" x="3" y="4" rx="2"></rect><path d="M16 2v4"></path><path d="M8 2v4"></path><path d="M3 10h18"></path>',
        'Every publishing launch needs a calendar. We plan when ARCs go out, when reminders are sent and how reviews will arrive at a steady, natural pace across your eBook, paperback and hardcover editions. Your review plan connects to your publication date, your book description and your marketing.'],
    ['Editorial Review Submissions', '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>',
        'Editorial reviews from established book review publications give your book literary credibility. We prepare your manuscript and submit it to respected services such as Kirkus Reviews, Midwest Book Review and Readers’ Favorite, then add approved quotes to the Editorial Reviews section of your book page in KDP Author Central.'],
    ['Goodreads and BookBub Author Presence', '<circle cx="12" cy="8" r="5"></circle><path d="M20 21a8 8 0 0 0-16 0"></path>',
        'Serious readers use Goodreads and BookBub to discover new authors. We set up and polish your author profiles, plan Goodreads giveaways and help readers find your series and your backlist.'],
    ['Review Monitoring and Reporting', '<path d="M3 3v18h18"></path><path d="m19 9-5 5-4-4-3 3"></path>',
        'We track new, removed and critical reviews for each of your published books across Amazon marketplaces and Goodreads. Every month you receive a clear report on your ratings, review growth and the next steps for your publishing catalog.'],
    ['Critical Review and Guideline Reporting', '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path><line x1="4" x2="4" y1="22" y2="15"></line>',
        'Some negative reviews are part of publishing, and no honest agency can make them disappear. When a review clearly breaks Amazon’s Community Guidelines, for example spam, abuse or comments about delivery instead of the book, we report it through the correct channel. Amazon makes the final decision.'],
    ['Back Matter Review Requests', '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>',
        'We write a short, compliant review request for the back matter of your eBook and paperback, plus optional messages for your author newsletter. It invites honest feedback from readers who finished your book, without offering anything in return.'],
];
?>
<main class="rm-page">
    <!-- Section 1: Hero -->
    <section class="rm-hero">
        <div class="container mx-auto px-4 sm:px-6">
            <nav class="blog-crumbs" aria-label="Breadcrumb">
                <a href="<?= url('/') ?>">Home</a><span aria-hidden="true">›</span><a href="<?= url('/services') ?>">Services</a><span aria-hidden="true">›</span><a href="<?= url('/services/review-management') ?>" aria-current="page">Review Management Services</a>
            </nav>
            <div class="rm-hero-grid">
                <div>
                    <h1 class="rm-h1">Amazon Book Review Management Services for KDP Authors</h1>
                    <p class="rm-lead">Publishing a book is only half the journey. The other half is getting readers to talk about it. Publishing Guru offers review management services for self-published authors who want honest reader reviews, respected editorial reviews and a strong reputation for every title they publish on Amazon KDP, Kindle and Goodreads. We are a book publishing agency, so every review plan is built around your manuscript, your genre and your publishing schedule, and it follows Amazon’s rules for authors from the first ARC to the final report.</p>
                    <ul class="rm-trust">
                        <li><?= $check ?>Amazon-compliant review plans for authors</li>
                        <li><?= $check ?>ARC reader teams and book launch planning</li>
                        <li><?= $check ?>Editorial reviews, monitoring and reporting</li>
                    </ul>
                    <div class="rm-actions">
                        <a class="rm-btn rm-btn-primary" href="<?= url('/book-call') ?>">Book Your Free Strategy Call<?= $arrow ?></a>
                        <a class="rm-btn rm-btn-secondary" href="<?= url('/contact?service=review-management') ?>">Submit a Service Request</a>
                    </div>
                    <p class="rm-entity">Publishing Guru is a US-based Amazon KDP publishing agency that offers compliant book review management services for self-published authors and independent publishers.</p>
                </div>
                <div class="rm-hero-art" aria-hidden="true">
                    <div class="rm-hero-card">
                        <div class="rm-stars"><?= str_repeat($rmIcon('<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>', 'rm-star'), 5) ?></div>
                        <p class="rm-hero-card-title">Honest reviews, real readers</p>
                        <ul>
                            <li><?= $check ?>ARC team</li>
                            <li><?= $check ?>Editorial reviews</li>
                            <li><?= $check ?>Monthly reports</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 2: Definition -->
    <section class="rm-section">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>What Are Book Review Management Services?</h2>
                <p class="rm-snippet">Book review management services help authors and publishers build, monitor and protect the reviews of their published books on Amazon, Goodreads and other book platforms. A publishing team handles advance review copies, ARC reader teams, editorial review submissions, launch timing and ongoing monitoring, so the author can keep writing the next book.</p>
                <p>This is different from the review management offered by local marketing agencies. Book publishing has its own rules. Amazon treats authors, publishers and their readers differently from other sellers, and one mistake, such as a review swap between authors or a review from a family member, can remove reviews from your book page. Our reviews management is designed only for books and the people who write and publish them.</p>
            </div>
        </div>
    </section>

    <!-- Section 3: Why reviews matter -->
    <section class="rm-section rm-section-alt">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>Why Reviews Matter After You Publish</h2>
                <p>Readers judge a new book by its cover, its description and its reviews. A self-published book with no reviews looks untested, even when the writing is excellent. Reviews give readers confidence, help your Kindle and paperback editions earn attention in your category, and make your book marketing and <?= $link('/services/amazon-ads', 'Amazon Ads management') ?> work harder.</p>
                <h3>Publishing problems we solve</h3>
                <ul>
                    <li>A book launch that brings sales but no reviews in the first month.</li>
                    <li>A backlist of published titles with only a handful of reviews each.</li>
                    <li>Reviews that vanish because Amazon linked them to friends, family or author groups.</li>
                    <li>One harsh review that pulls down the rating of a new release.</li>
                    <li>Authors who would rather spend their time writing the next manuscript.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Section 4: Services -->
    <section class="rm-section" id="services-list">
        <div class="container mx-auto px-4 sm:px-6">
            <h2 class="rm-h2 rm-center">Our Review Management Services for Authors</h2>
            <div class="rm-cards">
<?php foreach ($services as [$name, $paths, $text]): ?>
                <div class="rm-card">
                    <span class="rm-card-icon"><?= $rmIcon($paths) ?></span>
                    <h3><?= e($name) ?></h3>
                    <p><?= e($text) ?></p>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Section 5: Editorial vs reader reviews -->
    <section class="rm-section rm-section-alt">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>Editorial Reviews vs Reader Reviews: Why Your Book Needs Both</h2>
                <p>Reader reviews and editorial reviews do different jobs on your book page. Reader reviews appear under the star rating and come from people who read your book. They show other readers what the reading experience feels like. Editorial reviews come from professional book reviewers, publications and established authors. They appear in the Editorial Reviews section and in your book description, and they tell readers that your book has passed a professional reading.</p>
                <p>A new self-published title usually needs both. Editorial quotes give a debut book authority before reader reviews arrive, and they work well on your cover, in your <?= $link('/services/a-content-design', 'A+ Content') ?> and in your launch emails. Reader reviews then build trust over time and keep your book visible as your publishing catalog grows. We plan the two together, so editorial quotes are ready on publication day and reader reviews follow in the weeks after launch.</p>
            </div>
        </div>
    </section>

    <!-- Section 6: How an ARC team works -->
    <section class="rm-section">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>How an ARC Team Works for a Self-Published Book</h2>
                <p>An ARC team is a group of readers who receive an advance copy of your book, usually two to four weeks before publication. We recruit readers who already enjoy your genre, so their feedback is relevant to the readers you want to reach.</p>
                <p>Each reader receives a secure digital copy of your manuscript in the format they prefer, such as Kindle, ePub or PDF, through a delivery service like BookFunnel. Readers are told clearly that a review is welcome but not required, and that honest opinions are expected. We send a short reminder around publication day and track who has read and reviewed the book. After launch, the best readers join your long-term ARC team for your next book or series.</p>
            </div>
        </div>
    </section>

    <!-- Section 7: Common mistakes -->
    <section class="rm-section rm-section-alt">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>Review Mistakes Self-Published Authors Should Avoid</h2>
                <p>Many authors lose reviews, or put their KDP account at risk, without meaning to. These are the mistakes we see most often:</p>
                <ul>
                    <li><strong>Review swaps with other authors.</strong> Agreeing to review each other’s books is against Amazon’s rules, even inside friendly author groups.</li>
                    <li><strong>Reviews from family and friends.</strong> Amazon can detect personal connections and often removes these reviews.</li>
                    <li><strong>A sudden spike on launch day.</strong> Dozens of reviews in a few hours look unnatural. A steady pace is safer.</li>
                    <li><strong>Asking only for 5-star reviews.</strong> Requests must invite honest opinions, not a set rating.</li>
                    <li><strong>Giving gifts for reviews.</strong> Gift cards, refunds or free books in exchange for a review break the guidelines.</li>
                    <li><strong>Buying review packages.</strong> Paid “customer” reviews can lead to removed reviews and account action.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Section 8: Compliance -->
    <section class="rm-section">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow">
                <div class="blog-content">
                    <h2>Reviews Management Built Around Amazon’s Rules for Authors</h2>
                    <p>Amazon has a zero-tolerance policy for review manipulation, and it holds authors and publishers responsible even when a third party breaks the rules. Our principle is simple: we help more real readers discover and read your book, and they decide what to write.</p>
                </div>
                <div class="rm-table-wrap">
                    <table class="rm-table">
                        <thead>
                            <tr><th scope="col"><?= $check ?>What we do</th><th scope="col"><?= $cross ?>What we never do</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>Recruit genuine ARC readers in your genre</td><td>Pay for reader reviews</td></tr>
                            <tr><td>Submit your book to professional editorial reviewers</td><td>Arrange review swaps between authors</td></tr>
                            <tr><td>Plan review timing around your publication date</td><td>Ask friends, family or editors to review your book</td></tr>
                            <tr><td>Report reviews that break Amazon’s guidelines</td><td>Create fake reviewer profiles</td></tr>
                            <tr><td>Add honest review requests to your back matter</td><td>Ask readers for 5-star reviews only</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="rm-note blog-content">Read <a href="https://www.amazon.com/gp/help/customer/display.html?nodeId=GLHXEX85MENUE4XF" target="_blank" rel="noopener">Amazon’s official Community Guidelines</a>.</p>
            </div>
        </div>
    </section>

    <!-- Section 9: Process -->
    <section class="rm-section rm-section-dark">
        <div class="container mx-auto px-4 sm:px-6">
            <h2 class="rm-h2 rm-center">How Our Review Management Process Works</h2>
            <ol class="rm-steps">
                <li><strong>Free strategy call.</strong> Tell us about your book, genre, publication date and publishing goals.</li>
                <li><strong>Book audit.</strong> We study your book page, ratings, categories, keywords and comparable titles in your genre.</li>
                <li><strong>Review plan.</strong> You receive a written plan for ARC readers, editorial reviews, timing and reporting.</li>
                <li><strong>Launch and outreach.</strong> We send advance copies, submit editorial reviews and manage reader reminders.</li>
                <li><strong>Monitoring.</strong> Monthly reports keep every published title on track.</li>
            </ol>
        </div>
    </section>

    <!-- Section 10: Who it's for -->
    <section class="rm-section">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>Who Our Review Management Services Are For</h2>
                <ul>
                    <li>First-time authors self-publishing a debut novel or nonfiction book on Amazon KDP.</li>
                    <li>Experienced indie authors with a series or backlist that needs more reviews.</li>
                    <li>Small presses and independent publishers managing many titles and pen names.</li>
                    <li>KDP publishers preparing a catalog for sale through our <?= $link('/kdp-flipping-web', 'KDP account flipping') ?> support.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Section 11: Why choose us -->
    <section class="rm-section rm-section-alt">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>Why Authors Choose Publishing Guru</h2>
                <p>We publish, launch and grow books on Amazon every day, so your review strategy fits into the rest of your publishing plan, from niche research and <?= $link('/services/book-cover-design', 'book cover design') ?> to A+ Content and Amazon Ads.</p>
                <ul>
                    <li>100+ books launched across multiple Amazon KDP niches</li>
                    <li>25+ KDP publishing accounts sold through Escrow and Flippa</li>
                    <li>Full self-publishing support from manuscript to marketing</li>
                    <li>An ethical, long-term approach that protects your author reputation</li>
                </ul>
<?php if ($rmTestimonials): ?>
                <h3>What Authors Say</h3>
<?php foreach ($rmTestimonials as $t): ?>
                <blockquote>
                    <p>“<?= e($t['quote']) ?>”</p>
                    <footer class="rm-quote-by">— <?= e($t['name']) ?>, author of <cite><?= e($t['book']) ?></cite></footer>
                </blockquote>
<?php endforeach; ?>
<?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Section 12: Plans -->
    <section class="rm-section">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>Review Management Plans</h2>
                <p>Our Launch Review Plan is built for new releases, our Monthly Review Management plan supports authors with several published books, and our Author Growth Bundle combines review management with editorial reviews, Amazon Ads and A+ Content. Every plan covers our publishing team’s time and expertise, never the reviews themselves.</p>
            </div>
            <div class="rm-plans">
<?php foreach ($rmPlans as $plan): ?>
                <div class="rm-plan">
                    <h3><?= e($plan['name']) ?></h3>
                    <p class="rm-plan-price"><?= e($plan['price'] !== '' ? $plan['price'] : 'Ask for a quote') ?><?php if ($plan['price'] !== '' && $plan['unit'] !== ''): ?> <span><?= e($plan['unit']) ?></span><?php endif; ?></p>
                    <p><?= e($plan['text']) ?></p>
                </div>
<?php endforeach; ?>
            </div>
            <div class="rm-center">
                <a class="rm-btn rm-btn-primary" href="<?= url('/book-call') ?>">Get Your Review Plan<?= $arrow ?></a>
            </div>
        </div>
    </section>

    <!-- Section 13: Related services -->
    <section class="rm-section rm-section-alt">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-narrow blog-content">
                <h2>Complete Your Book’s Publishing Journey</h2>
                <p>Review management works best alongside our other self-publishing services: Amazon Ads management, A+ Content design, book cover design, <?= $link('/services/book-formatting', 'book formatting') ?> and full <?= $link('/services/success-accelerator', 'A-to-Z book creation') ?> from idea to launch. Explore <?= $link('/services', 'all self-publishing services') ?>.</p>
            </div>
        </div>
    </section>

    <!-- Section 14: FAQ (same list as the FAQPage schema in routes.php) -->
    <section class="faq-section" id="faq" aria-labelledby="rm-faq-title">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="faq-head">
                <img src="<?= asset('assets/petals-ByR-N01G.svg') ?>" width="81" height="84" loading="lazy" decoding="async" alt="" class="faq-mark">
                <h2 id="rm-faq-title" class="faq-title">Review Management Services FAQs</h2>
            </div>
            <div class="faq-list">
<?php foreach ($rmFaqs as $i => $item): ?>
                <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
                    <summary class="faq-q"><h3 class="rm-faq-q"><?= e($item['q']) ?></h3><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="faq-icon" aria-hidden="true"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg></summary>
                    <div class="faq-a"><p><?= e($item['a']) ?></p></div>
                </details>
<?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Section 15: Final call to action + Get in Touch form -->
    <section class="rm-section rm-section-dark" id="get-in-touch">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-cta">
                <div>
                    <h2 class="rm-h2">Ready to Build Honest Reviews for Your Book?</h2>
                    <p>Your book deserves readers who talk about it. Book a free strategy call with Publishing Guru and get a review plan that supports your launch, strengthens your author brand and keeps your KDP publishing account safe.</p>
                    <div class="rm-actions">
                        <a class="rm-btn rm-btn-accent" href="<?= url('/book-call') ?>">Book a FREE Call<?= $arrow ?></a>
                        <a class="rm-btn rm-btn-outline" href="https://wa.me/<?= e(WHATSAPP_NUMBER) ?>" target="_blank" rel="noopener noreferrer">Chat on WhatsApp</a>
                    </div>
                </div>
                <div class="rm-form-card">
                    <h3 class="rm-form-title">Get in Touch</h3>
                    <form class="space-y-6" data-contact-form="review-management">
<input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">
                        <div class="space-y-2"><label class="text-sm font-medium leading-none" for="rm-name">Name *</label><input type="text" class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:text-sm" id="rm-name" name="name" placeholder="Your name" autocomplete="name" required="" value=""></div>
                        <div class="space-y-2"><label class="text-sm font-medium leading-none" for="rm-phone">Phone</label><input type="tel" class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:text-sm" id="rm-phone" name="phone" placeholder="Your phone number" autocomplete="tel" value=""></div>
                        <div class="space-y-2"><label class="text-sm font-medium leading-none" for="rm-email">Email *</label><input type="email" class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 md:text-sm" id="rm-email" name="email" placeholder="Your email address" autocomplete="email" required="" value=""></div>
                        <div class="space-y-2"><label class="text-sm font-medium leading-none" id="rm-interests-label">Interests:</label><button type="button" role="combobox" aria-labelledby="rm-interests-label" aria-controls="select-content" aria-expanded="false" aria-autocomplete="none" dir="ltr" data-state="closed" class="flex h-10 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 [&amp;&gt;span]:line-clamp-1"><span style="pointer-events: none;">Review Management</span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down h-4 w-4 opacity-50" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg></button><select aria-hidden="true" tabindex="-1" data-placeholder-text="Select your interest..." style="position: absolute; border: 0px; width: 1px; height: 1px; padding: 0px; margin: -1px; overflow: hidden; clip: rect(0px, 0px, 0px, 0px); white-space: nowrap; overflow-wrap: normal;">
                                <option value="review-management" selected>Review Management</option>
                                <option value="ebook-formatting">Ebook Formatting</option>
                                <option value="proofreading-editing">Proofreading or editing</option>
                                <option value="print-formatting">Print Formatting</option>
                                <option value="cover-design">Cover Design</option>
                                <option value="general">General Inquiry</option>
                            </select></div>
                        <div class="space-y-2"><label class="sr-only" for="rm-message">Message</label><textarea class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 min-h-[100px] resize-none" id="rm-message" name="message" placeholder="Tell us about your book and publication date" required=""></textarea></div><button class="inline-flex items-center justify-center gap-2 whitespace-nowrap text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-11 rounded-md w-full sm:w-auto px-8" type="submit">Get in Touch</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Author box -->
    <section class="rm-section rm-author-section">
        <div class="container mx-auto px-4 sm:px-6">
            <div class="rm-author">
<?php if ($rmAuthor['name'] !== ''): ?>
                <p><strong>Written by <?= e($rmAuthor['name']) ?></strong><?= $rmAuthor['role'] !== '' ? ', ' . e($rmAuthor['role']) . ' at Publishing Guru' : '' ?>.<?= $rmAuthor['bio'] !== '' ? ' ' . e($rmAuthor['bio']) : '' ?><?php if ($rmAuthor['linkedin'] !== ''): ?> <a href="<?= e($rmAuthor['linkedin']) ?>" target="_blank" rel="noopener">LinkedIn</a><?php endif; ?></p>
<?php else: ?>
                <p><strong>Written by the Publishing Guru team</strong>, Amazon KDP publishing specialists.</p>
<?php endif; ?>
                <p class="rm-updated">Last updated: <time datetime="<?= e($rmUpdated) ?>"><?= e(date('F j, Y', strtotime($rmUpdated))) ?></time></p>
            </div>
        </div>
    </section>
</main>
