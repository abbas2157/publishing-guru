<?php
/**
 * /kdp-coaching-program — the Action Learning Program (KDP coaching + done-for-you launch).
 *
 * Section order, ids and copy follow the agency handoff (DEVELOPER-HANDOFF, section 2); the
 * visual design follows the client's Main.dc.html. Prices, facts and FAQs come from
 * includes/kcp-config.php, which also feeds the JSON-LD, so the two can never disagree.
 *
 * Everything is wrapped in .kcp: the page's CSS is scoped to that class so its generic
 * class names (.card, .btn, .grid) cannot collide with the site's Tailwind utilities.
 */
require_once __DIR__ . '/../includes/kcp-helpers.php';

$c = kcp_cfg();
$s = $c['site'];
$p = $c['program'];
$pr = $c['proof'];
$L = $c['links'];
$progs = $c['programs'];
$faqs = kcp_faqs();

$days = (int) $p['delivery_days'];
$min = min(array_column($progs, 'price'));
$max = max(array_column($progs, 'price'));
$priceList = implode(', ', array_map(fn($x) => kcp_money($x['price']), array_slice($progs, 0, -1)))
    . ' or ' . kcp_money(end($progs)['price']);
$updatedHuman = date('F j, Y', strtotime($s['updated']));

// "Get Started" sends ?program=p2, so the form opens with that program already chosen.
$chosen = isset($_GET['program'], $c['form']['service_options'][$_GET['program']]) ? $_GET['program'] : 'unsure';
?>
<div class="kcp">

<?php if (kcp_show($p['webinar_next'])): ?>
    <!-- Announcement bar: only ever shown when a real webinar date is set. -->
    <p class="announce"><span class="pill sm">Free</span> Join our monthly webinar and see the Action Learning Program live. Next session: <?= kcp_val($p['webinar_next'], 'date, time ET') ?> <a href="<?= url('/kdp-coaching-program') ?>?program=webinar#contact">Reserve your seat</a></p>
<?php endif; ?>

    
    <!-- 3. HERO -->
    <section id="hero" class="wrap hero">
        <div class="hero-copy">
            <?= kcp_note('Hero', 'Targets "amazon kdp coaching program" and "kdp coaching". The first paragraph is a complete answer that search engines and AI tools can quote.') ?>
            
            <h1><?= e($c['seo']['h1']) ?></h1>
            <p class="lead">The Action Learning Program by <?= e($s['brand']) ?> is Amazon KDP coaching with a done-for-you launch. Our team researches, writes, designs and publishes 1, 2 or 3 books on your own KDP account within <?= $days ?> days, while you learn every step in live workshops, with special focus on Amazon Ads. Programs cost <?= e($priceList) ?>.</p>
            <div class="row">
                <a class="btn gold" href="#programs">View Programs</a>
                <a class="btn" href="<?= url($L['book_call']) ?>">Book Your Free Strategy Call</a>
            </div>
            <p class="byline">By <a href="#founder"><?= e($c['founder']['name']) ?></a>, <?= e($c['founder']['job_title']) ?>, <?= e($s['brand']) ?> · Updated <time datetime="<?= e($s['updated']) ?>"><?= e($updatedHuman) ?></time></p>
        </div>
        <div class="hero-form" id="contact">
            <p class="hero-form-title">Book your free strategy call</p>
            <p class="small">No payment before the call. Tell us your goal and we'll help you choose the right program.</p>
            <form class="card kcp-form space-y-6" data-contact-form="kdp-coaching">
<input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">
                <div class="space-y-2"><label for="kcp-name">Name *</label><input type="text" id="kcp-name" name="name" placeholder="Your name" autocomplete="name" required value=""></div>
                <div class="space-y-2"><label for="kcp-email">Email *</label><input type="email" id="kcp-email" name="email" placeholder="your.email@example.com" autocomplete="email" required value=""></div>
                <div class="space-y-2"><label for="kcp-phone">Phone / WhatsApp</label><input type="tel" id="kcp-phone" name="phone" placeholder="Your phone number" autocomplete="tel" value=""></div>
                <div class="space-y-2"><label id="kcp-service-label">I'm interested in</label><button type="button" role="combobox" aria-labelledby="kcp-service-label" aria-controls="select-content" aria-expanded="false" aria-autocomplete="none" dir="ltr" data-state="closed" class="flex h-10 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"><span style="pointer-events: none;"><?= e($c['form']['service_options'][$chosen]) ?></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-down h-4 w-4 opacity-50" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg></button><select aria-hidden="true" tabindex="-1" data-placeholder-text="Choose an option..." style="position: absolute; border: 0px; width: 1px; height: 1px; padding: 0px; margin: -1px; overflow: hidden; clip: rect(0px, 0px, 0px, 0px); white-space: nowrap; overflow-wrap: normal;">
<?php foreach ($c['form']['service_options'] as $key => $label):
    $priceTxt = '';
    foreach ($progs as $x) {
        if ($x['key'] === $key) { $priceTxt = ' · ' . kcp_money($x['price']); }
    } ?>
                    <option value="<?= e($key) ?>"<?= $chosen === $key ? ' selected' : '' ?>><?= e($label . $priceTxt) ?></option>
<?php endforeach; ?>
                </select></div>
                <div class="space-y-2"><label for="kcp-message">Your goal (optional)</label><textarea id="kcp-message" name="message" rows="3" placeholder="Tell us about your book idea, your budget or what you want to learn"></textarea></div>
                <div class="space-y-2"><label for="kcp-consent" style="display:flex;gap:10px;align-items:flex-start;font-weight:400"><input type="checkbox" id="kcp-consent" name="consent" value="1" style="width:auto;min-height:0;margin-top:5px"><span>I agree to be contacted by Publishing Guru about my request.</span></label></div>
                <button class="btn primary" type="submit">Send My Request</button>
            </form>
        </div>
    </section>

    <!-- 4. AT A GLANCE -->
    <section id="at-a-glance" class="wrap pt0">
        <?= kcp_note('At a glance', 'Use the same wording on Google Business Profile, LinkedIn, YouTube and the WhatsApp channel.') ?>
        <h2>The Program at a Glance</h2>
        <div class="glance">
            <div class="glance-panel">
                <p class="glance-kicker">Key numbers</p>
                <div class="glance-stats">
                    <div><span class="glance-num"><?= e(kcp_money($min)) ?></span><span class="glance-label">Programs from, one-time</span></div>
                    <div><span class="glance-num"><?= $days ?> days</span><span class="glance-label">From payment to launch</span></div>
                    <div><span class="glance-num">1&ndash;3</span><span class="glance-label">Books launched for you</span></div>
                    <div><span class="glance-num"><?= (int) $pr['flippa_transactions'] ?></span><span class="glance-label">Verified Flippa deals</span></div>
                </div>
                <p class="glance-note">Your KDP account, your copyright, your royalties.</p>
                <a class="btn gold" href="#programs">Compare programs</a>
            </div>
        <dl class="facts">
            <div><dt>What it is</dt><dd>Amazon KDP coaching combined with a done-for-you book launch</dd></div>
            <div><dt>Provider</dt><dd><?= e($s['legal_name']) ?>, <?= e(parse_url(SITE_URL, PHP_URL_HOST)) ?></dd></div>
            <div><dt>Coach</dt><dd><?= e($c['founder']['name']) ?>, <?= e($c['founder']['job_title']) ?>, 5+ years in Amazon KDP and self-publishing</dd></div>
            <div><dt>Prices</dt><dd><?php foreach ($progs as $i => $x) {
                echo ($i ? ' · ' : '') . e(kcp_money($x['price'])) . ' (' . (int) $x['books'] . ' book' . ($x['books'] > 1 ? 's' : '')
                    . ($x['ads_days'] ? ' + ' . (int) $x['ads_days'] . ' days of ads management' : '') . ')';
            } ?></dd></div>
            <div><dt>Delivery time</dt><dd><?= $days ?> days from payment to delivery</dd></div>
            <div><dt>Workshops</dt><dd><?= e(implode(', ', array_column(array_slice($progs, 0, -1), 'workshops'))) ?> or <?= (int) end($progs)['workshops'] ?> live training workshops depending on the program<?= kcp_has($p['workshop_format']) ? '; ' . e($p['workshop_format']) : ' ' . kcp_val(null, 'workshop format') ?></dd></div>
            <div><dt>Done for you</dt><dd>Niche and keyword research, writing, editing, proofreading, formatting, cover, A+ Content, KDP publishing, launch</dd></div>
            <div><dt>You learn</dt><dd>The full KDP process, with special focus on Amazon Ads</dd></div>
<?php if (kcp_show($p['book_type'])): ?>
            <div><dt>Book type</dt><dd><?= kcp_val($p['book_type'], 'book type and length') ?></dd></div>
<?php endif; ?>
            <div><dt>Not included</dt><dd>Your Amazon Ads budget (paid by you directly to Amazon)</dd></div>
            <div><dt>Ownership</dt><dd>Published on your KDP account; copyright and royalties are 100% yours</dd></div>
            <div><dt>Track record</dt><dd>Verified Flippa seller since <?= e($pr['flippa_since']) ?>: <?= (int) $pr['flippa_transactions'] ?> transactions, <?= e($pr['flippa_value']) ?> total, <?= e($pr['flippa_feedback']) ?> positive feedback<?= kcp_has($pr['flippa_as_of']) ? ' (as of ' . e($pr['flippa_as_of']) . ')' : ' ' . kcp_val(null, 'as of date') ?></dd></div>
            <div><dt>Contact</dt><dd><?= e($s['phone']) ?> (call or WhatsApp) · free strategy call</dd></div>
        </dl>
        </div>
    </section>

    <!-- 7. WHAT IS KDP COACHING -->
    <section id="what-is-kdp-coaching" class="wrap narrow">
        <?= kcp_note('Definition block', 'Targets "what is kdp coaching" and "what does a kdp coach do".') ?>
        <h2>What Is KDP Coaching?</h2>
        <p><b>KDP coaching is personal guidance on publishing and selling books through Amazon Kindle Direct Publishing (KDP).</b> A KDP coach helps you choose a profitable niche, prepare a book readers want, publish it correctly and promote it with Amazon Ads, and answers your questions along the way.</p>
        <p>Most KDP coaching falls into one of three types:</p>
        <ul>
            <li><b>Advice-only coaching:</b> calls or chat sessions where a coach reviews your plan. You do all the work yourself.</li>
            <li><b>Courses:</b> recorded lessons that cover the process in general. Nobody works on your actual book.</li>
            <li><b>Done-with-you coaching:</b> a team does the work on your real book while you learn. The Action Learning Program is this type.</li>
        </ul>
        <h3>Why “learn while we launch” works better for most beginners</h3>
        <p>Most beginners get stuck in the same places: choosing a niche, formatting the file, writing a listing that converts and, above all, running Amazon Ads without losing money. A course explains these steps; it does not catch your mistakes. In this program you see each step done correctly on your own book, then repeat it yourself in the workshops. At the end you have a live book on Amazon <i>and</i> the skill to publish the next one.</p>
    </section>

    <!-- 5. VIDEOS -->
    <section id="videos" class="band"><div class="wrap">
        <?= kcp_note('Video library', 'Click-to-load: no YouTube request until the visitor presses play. Add a one-line summary per video in kcp-config.php.') ?>
        <p class="eyebrow">Video library</p>
        <h2>Watch Before You Choose</h2>
        <p class="lead">Learn how the KDP business works and hear from people who've worked with us.</p>
        <div class="grid">
<?php foreach ($pr['videos'] as $v): ?>
            <div class="card video">
                <button class="yt" type="button" data-yt="<?= e($v['id']) ?>" aria-label="Play video: <?= e($v['title']) ?>">
                    <img src="<?= asset($v['thumb']) ?>" alt="<?= e($v['alt']) ?>" width="1280" height="720" loading="lazy" decoding="async">
                    <span class="yt-play" aria-hidden="true"></span>
                </button>
                <div class="vbody">
                    <h3><?= e($v['title']) ?></h3>
<?php if (kcp_show($v['summary'])): ?>
                    <p class="small"><?= kcp_val($v['summary'], 'one-line summary') ?></p>
<?php endif; ?>
                    <p class="yt-fallback"><a href="https://www.youtube.com/watch?v=<?= e($v['id']) ?>" target="_blank" rel="noopener">Watch on YouTube ↗</a></p>
                </div>
            </div>
<?php endforeach; ?>
        </div>
    </div></section>

    <!-- 6. FOUNDER -->
    <section id="founder" class="wrap">
        <?= kcp_note('Meet the founder + Flippa', 'Verifiable proof only. Fill flippa_as_of, the founder photo, a quote and the extra same_as links in kcp-config.php.') ?>
        <div class="founder">
            <figure class="proof-shot">
                <img src="<?= asset($pr['flippa_image']) ?>" alt="Verified Flippa seller profile of <?= e($c['founder']['name']) ?>, <?= e($s['legal_name']) ?>, United States: <?= (int) $pr['flippa_transactions'] ?> transactions totalling <?= e($pr['flippa_value']) ?>, member since <?= e($pr['flippa_since']) ?>" width="780" height="284" loading="lazy" decoding="async">
                <span class="verified">Verified on Flippa</span>
                <figcaption>Screenshot of our public seller profile on Flippa.<?= kcp_show($pr['flippa_as_of']) ? ' Figures as of ' . kcp_val($pr['flippa_as_of'], 'as of date') . '.' : '' ?></figcaption>
            </figure>
            <div>
                <p class="eyebrow">Meet the founder</p>
                <h2>Learn from a Proven KDP Professional</h2>
<?php if (kcp_show($c['founder']['photo'])): ?>
                <p><?php if (kcp_has($c['founder']['photo'])): ?><img src="<?= asset($c['founder']['photo']) ?>" alt="<?= e($c['founder']['name']) ?>, <?= e($c['founder']['job_title']) ?> of <?= e($s['brand']) ?>" width="480" height="480" loading="lazy" decoding="async"><?php else: ?><?= kcp_val(null, 'founder photo (WebP, square)') ?><?php endif; ?></p>
<?php endif; ?>
                <p><?= e($c['founder']['name']) ?>, <?= e($c['founder']['job_title']) ?> of <?= e($s['legal_name']) ?>, brings 5+ years of Amazon KDP and self-publishing experience, covering research, book creation, Amazon Ads and the sale of established KDP businesses. That track record is public and verified on Flippa, the marketplace for buying and selling online businesses.</p>
<?php if (kcp_show($c['founder']['quote'])): ?>
                <p><i>“<?= kcp_val($c['founder']['quote'], 'one sentence from Adnan') ?>”</i> — <?= e($c['founder']['name']) ?></p>
<?php endif; ?>
                <ul class="stats">
                    <li><div class="stat"><?= (int) $pr['flippa_transactions'] ?></div><p>Verified transactions</p></li>
                    <li><div class="stat"><?= e($pr['flippa_value']) ?></div><p>Total transaction value</p></li>
                    <li><div class="stat"><?= e($pr['flippa_feedback']) ?></div><p>Positive feedback</p></li>
                    <li><div class="stat"><?= e($pr['flippa_since']) ?></div><p>Flippa member since</p></li>
<?php if (kcp_show($pr['books_launched'])): ?>
                    <li><div class="stat"><?= kcp_val($pr['books_launched'], 'N') ?></div><p>Books launched for clients</p></li>
<?php endif; ?>
                </ul>
                <a class="btn" href="<?= e($pr['flippa_url']) ?>" rel="noopener" target="_blank">View Profile on Flippa</a>
<?php if ($c['founder']['same_as'] && count($c['founder']['same_as']) > 1): ?>
                <p class="small mt">Verified profiles: <?php foreach ($c['founder']['same_as'] as $i => $u):
                    $host = preg_replace('/^www\./', '', (string) parse_url($u, PHP_URL_HOST)); ?><?= $i ? ' · ' : '' ?><a href="<?= e($u) ?>" rel="noopener me" target="_blank"><?= e(ucfirst(strtok($host, '.'))) ?></a><?php endforeach; ?></p>
<?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 8. PATHS -->
    <section id="paths" class="band"><div class="wrap">
        <h2>Who the Program Is For: Which One Are You?</h2>
        <div class="grid">
            <div class="card outline"><h3>“I have a book idea”</h3><p>You want your first book on Amazon without the beginner mistakes. We build it with you and you learn every step, so book two is yours alone.</p><a href="#programs">See the programs →</a></div>
            <div class="card outline"><h3>“I want a side business”</h3><p>You want income from books, but first you want honest numbers on costs, royalties and how long sales take.</p><a href="#kdp-numbers">See the real KDP numbers →</a></div>
            <div class="card outline"><h3>“I'm an investor”</h3><p>You want to own a portfolio of books, or you are thinking of buying an existing KDP account. We have done both sides.</p><a href="#investors">Buy or build? →</a></div>
            <div class="card outline"><h3>“My book is live but not selling”</h3><p>Usually the problem is the listing, the categories or the ads. You learn to fix them with our Ads team on your own campaigns.</p><a href="#amazon-ads">Amazon Ads, done with you →</a></div>
        </div>
    </div></section>

    <!-- 9. WHAT'S INCLUDED -->
    <section id="included" class="wrap">
        <h2>What's Included: The Full KDP Process, A to Z</h2>
        <p class="lead">Every program covers the same seven steps for each book. Our team does the work; you learn why each decision is made.</p>
        <div class="grid">
            <div class="card"><h3>1. Niche &amp; keyword research</h3><p><b>We do:</b> find a topic with steady buyer demand and competition a new book can beat, and pick the keywords shoppers actually type.</p><p><b>You learn:</b> how to judge demand from Best Sellers Rank, reviews and competing titles, so you never pick a niche on gut feeling.</p></div>
            <div class="card"><h3>2. Writing &amp; editing</h3><p><b>We do:</b> outline, write, edit and proofread the manuscript.<?= kcp_has($p['book_type']) ? ' ' . e($p['book_type']) . '.' : ' ' . kcp_val(null, 'length / who writes') ?></p><p><b>You learn:</b> how a book is structured so readers finish it and leave good reviews.</p></div>
            <div class="card"><h3>3. Formatting &amp; table of contents</h3><p><b>We do:</b> format the eBook and print interior to KDP's specifications, with a working table of contents.</p><p><b>You learn:</b> trim sizes, margins, bleed and the errors that make KDP reject files.</p></div>
            <div class="card"><h3>4. Cover design</h3><p><b>We do:</b> design a cover that fits your genre and reads clearly at thumbnail size.</p><p><b>You learn:</b> what makes shoppers click in search results.</p></div>
            <div class="card"><h3>5. Listing &amp; A+ Content</h3><p><b>We do:</b> write the title, subtitle, description, seven keyword slots and categories, and design A+ Content images.</p><p><b>You learn:</b> how listing choices decide where Amazon shows your book.</p></div>
            <div class="card"><h3>6. KDP publishing &amp; launch</h3><p><b>We do:</b> publish on your KDP account, set prices in the right royalty band and run the launch plan with you.</p><p><b>You learn:</b> pricing rules, AI-content disclosure and launch-week priorities.</p></div>
            <div class="card dark"><h3>7. Amazon Ads (special focus)</h3><p><b>We do:</b> build your Sponsored Products campaigns and show you every setting.</p><p><b>You learn:</b> keyword and product targeting, bids, ACoS and how to scale what works. This is the skill most authors lack.</p></div>
        </div>
    </section>

    <!-- 10. AMAZON ADS -->
    <section id="amazon-ads" class="band"><div class="wrap">
        <h2>Amazon Ads for Your Books, Learned on Your Own Campaigns</h2>
        <p class="lead">Most books on Amazon are found through search and ads, and most new authors lose money on their first campaigns. Free courses explain the buttons. In this program you set up and adjust real campaigns for your own book next to our Ads team.</p>
        <div class="grid">
            <div class="card"><h3>Set up the right campaigns</h3><p>Sponsored Products with automatic targeting, keyword targeting and product (ASIN) targeting, each with a clear job and budget.</p></div>
            <div class="card"><h3>Know your break-even ACoS</h3><p>ACoS is ad spend divided by ad sales. Your break-even ACoS is your royalty divided by your price. Example: a $9.99 eBook earning about $6.89 can spend up to about 69% of its price on ads before it loses money. A $9.99 paperback earning $1.39 can spend only about 14%.</p></div>
            <div class="card"><h3>Cut waste and scale</h3><p>Read the search-term report, add negative keywords, lower bids on terms that do not sell and move budget to the ones that do.</p></div>
        </div>
        <p class="mt"><b>Program 3</b> includes 60 days of ad management by our team starting on launch day, the period when most budgets are wasted.<?php if (kcp_has($L['ads_service'])): ?> <a href="<?= url($L['ads_service']) ?>">Only need ads management? See Amazon Ads Management for Authors →</a><?php endif; ?></p>
    </div></section>

    <!-- 11. EVERY BIG QUESTION (client copy, unchanged) -->
    <section id="big-questions" class="band dark"><div class="wrap">
        <?= kcp_note('Every Big Question, Answered with Data', 'Client copy, kept word for word.') ?>
        <div class="center">
            <p class="eyebrow">All in one program</p>
            <h2>Every Big Question, Answered with Data</h2>
            <p class="lead" style="margin-inline:auto">You won't just get a book. You'll understand the reasoning behind every decision, so you can repeat it on your own.</p>
        </div>
        <div class="grid mt" style="--kcp-min:480px">
            <div class="card"><div class="qhead"><span class="num">01</span><h3>Why this niche?</h3></div><p>We show you the data behind the pick: buyer demand, competition levels, what top sellers charge, and whether there's real room for a new book.</p><p class="got"><b>You get:</b> a niche &amp; keyword research report</p></div>
            <div class="card"><div class="qhead"><span class="num">02</span><h3>Why this type of book?</h3></div><p>Learn why a format fits the niche: eBook or paperback, book type, length and price point, all matched to what buyers in that market actually purchase.</p><p class="got"><b>You get:</b> a book blueprint for your title</p></div>
            <div class="card"><div class="qhead"><span class="num">03</span><h3>What is the return?</h3></div><p>See the real math: list price, KDP royalty rate (35% or 70% for eBooks), printing costs, ad spend and your break-even point, before you invest a single ad dollar.</p><p class="got"><b>You get:</b> a royalty &amp; break-even breakdown</p></div>
            <div class="card gold"><div class="qhead"><span class="num">04</span><h3>The science of a successful launch</h3></div><p>How the pieces work together on launch day: a keyword-optimized listing, strong cover and A+ Content, smart pricing, and an ad campaign structure built to gain early momentum.</p><p class="got"><b>You get:</b> a step-by-step launch plan</p></div>
        </div>
        <div class="row" style="justify-content:space-between;align-items:center">
            <p class="small" style="max-width:640px;margin:0">Returns depend on your niche, pricing, ad spend and market conditions. We share realistic projections, not guaranteed income.</p>
            <a class="btn gold" href="#contact">Get All the Answers</a>
        </div>
    </div></section>

    <!-- 12. PROGRAMS &amp; PRICES -->
    <section id="programs" class="band"><div class="wrap">
        <?= kcp_note('Programs &amp; prices', 'Rendered from kcp-config.php → programs. The same array builds the Offer schema.') ?>
        <h2>KDP Coaching Programs &amp; Prices</h2>
        <p class="lead">Three programs, one method: we launch your books and teach you the process. All prices are one-time, in US dollars, and every program is delivered in <?= $days ?> days.</p>
        <div class="programs">
<?php foreach ($progs as $x): $perBook = (int) round($x['price'] / $x['books']); ?>
            <div class="card<?= $x['featured'] ? ' dark featured' : '' ?>">
<?php if ($x['featured']): ?>
                <span class="ribbon">Recommended</span>
<?php endif; ?>
                <div>
                    <span class="tier"><?= e($x['label']) ?></span>
                    <h3><?= e($x['title']) ?></h3>
                </div>
                <p><span class="price"><?= e(kcp_money($x['price'])) ?></span> <span class="small">one-time</span></p>
                <p class="best-for"><b>Best for:</b> <?= e($x['best_for']) ?></p>
                <ul class="check"><?php foreach ($x['items'] as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
                <p class="foot"><?= $days ?> days from payment to delivery<?= $x['ads_days'] ? ' · ' . (int) $x['ads_days'] . ' days of ads management' : '' ?><?= $x['books'] > 1 ? ' · about ' . e(kcp_money($perBook)) . ' per book' : '' ?></p>
                <a class="btn<?= $x['featured'] ? ' primary' : '' ?>" href="<?= url('/kdp-coaching-program') ?>?program=<?= e($x['key']) ?>#contact" data-program="<?= e($x['key']) ?>">Get Started</a>
            </div>
<?php endforeach; ?>
        </div>
        <p class="small mt">Your Amazon Ads budget is paid by you directly to Amazon and is not part of the program price.<?= kcp_has($p['payment_terms']) ? ' ' . e($p['payment_terms']) . '.' : '' ?><?php if (kcp_has($p['refund_url'])): ?> <a href="<?= url($p['refund_url']) ?>">Refund policy</a>.<?php endif; ?></p>
    </div></section>

    <!-- 13. COMPARE PROGRAMS -->
    <section id="compare-programs" class="wrap">
        <?= kcp_note('Compare Programs', 'Generated from the same config as the cards and the schema, so the three always match.') ?>
        <h2>Compare Programs</h2>
        <div class="table-scroll"><table>
            <thead><tr><th scope="col">What's included</th><?php foreach ($progs as $x): ?><th scope="col"><?= e(explode(':', $x['name'])[0]) ?> · <?= e(kcp_money($x['price'])) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
                <tr><th scope="row">Books launched</th><?php foreach ($progs as $x): ?><td><?= (int) $x['books'] ?></td><?php endforeach; ?></tr>
                <tr><th scope="row">Price per book</th><?php foreach ($progs as $x): ?><td><?= ($x['price'] % $x['books']) ? 'about ' : '' ?><?= e(kcp_money((int) round($x['price'] / $x['books']))) ?></td><?php endforeach; ?></tr>
                <tr><th scope="row">A-to-Z creation (niche, writing, design, publishing)</th><?php foreach ($progs as $x): ?><td>Included</td><?php endforeach; ?></tr>
                <tr><th scope="row">Complete process learning &amp; Amazon Ads training</th><?php foreach ($progs as $x): ?><td>Included</td><?php endforeach; ?></tr>
                <tr><th scope="row">Training workshops</th><?php foreach ($progs as $x): ?><td><?= (int) $x['workshops'] ?></td><?php endforeach; ?></tr>
                <tr><th scope="row">60-day expert run-up from launch (ads services + workshops)</th><?php foreach ($progs as $x): ?><td><?= $x['ads_days'] ? 'Included' : 'Not included' ?></td><?php endforeach; ?></tr>
                <tr><th scope="row">Payment to delivery</th><?php foreach ($progs as $x): ?><td><?= $days ?> days</td><?php endforeach; ?></tr>
            </tbody>
        </table></div>
    </section>

    <!-- 14. COST -->
    <section id="cost" class="wrap">
        <h2>How Much Does KDP Coaching Cost?</h2>
        <p class="lead">KDP coaching costs anywhere from about $50 for a single call to several thousand dollars for a large program. The real question is what you get for the money: advice only, or a finished book plus the skill to repeat it.</p>
        <div class="table-scroll"><table>
            <thead><tr><th scope="col">Option</th><th scope="col">Typical price</th><th scope="col">Book created for you?</th><th scope="col">You learn the process?</th><th scope="col">Amazon Ads help?</th></tr></thead>
            <tbody>
                <tr><td>Single coaching call (freelance marketplaces)</td><td>$50 to $250 per session</td><td>No</td><td>Partly</td><td>Advice only</td></tr>
                <tr><td>Hiring separate freelancers for one book</td><td>$2,940 to $5,660 per book</td><td>Yes</td><td>No</td><td>No</td></tr>
                <tr><td>Large self-publishing coaching programs</td><td>$6,000 to $28,000</td><td>You write it</td><td>Yes</td><td>Varies</td></tr>
                <tr class="us"><td><b><?= e($s['brand']) ?> Action Learning Program</b></td><td><b><?= e(kcp_money($min)) ?> to <?= e(kcp_money($max)) ?></b></td><td><b>Yes, 1 to 3 books</b></td><td><b>Yes, in live workshops</b></td><td><b>Yes, hands-on; 60 days managed in Program 3</b></td></tr>
            </tbody>
        </table></div>
        <p class="sources">Sources: session prices from public Fiverr KDP coaching listings (November 2026); per-book freelancer costs from Reedsy's cost data as reported by publishing.co.uk; program prices as reported by chapter.pub for Self-Publishing School (2026).</p>
        <h3>Is KDP coaching worth it?</h3>
        <p>It is worth it if the coaching saves you more than it costs: a wrong niche, a rejected file or a month of unprofitable ads can easily cost more than the program. It is not worth it if you enjoy figuring things out alone and have time to make mistakes, or if you expect a guaranteed income. No coach can promise sales.</p>
    </section>

    <!-- 15. HOW IT WORKS -->
    <section id="how-it-works" class="band dark"><div class="wrap">
        <h2>How It Works: From First Call to Launch in <?= $days ?> Days</h2>
        <p class="lead">No upfront payment. You pay only after we agree on your program on a free call.</p>
        <ol class="steps">
            <li><h3>Send a request</h3><p>Tell us your goal and which program interests you, using the form or WhatsApp.</p></li>
            <li><h3>Free discovery call</h3><p>We discuss your goals, budget and topic ideas, and recommend a program. No pressure to buy.</p></li>
            <li><h3>Secure payment link</h3><p>Once you decide, we send a secure link. Your <?= $days ?> days start on payment.</p></li>
            <li><h3>Build, launch &amp; learn</h3><p>We create and publish your books while you join the workshops. Program 3 continues with 60 days of ads management.</p></li>
        </ol>
<?php if ($c['timeline_confirmed'] || kcp_preview()): ?>
        <h3 class="mt">The <?= $days ?>-day timeline<?= $c['timeline_confirmed'] ? '' : ' ' . kcp_val(null, 'confirm the day ranges, then set timeline_confirmed = true') ?></h3>
        <div class="timeline"><?php foreach ($c['timeline'] as $t): ?><div><b><?= e($t['days']) ?>: <?= e($t['name']) ?></b><?= e($t['text']) ?></div><?php endforeach; ?></div>
<?php endif; ?>
    </div></section>

    <!-- 16. KDP NUMBERS -->
    <section id="kdp-numbers" class="wrap narrow">
        <?= kcp_note('KDP numbers', 'Re-check every 90 days on kdp.amazon.com/help, then update site.updated in kcp-config.php.') ?>
        <h2>Amazon KDP Numbers Every New Author Should Know (2026)</h2>
        <p>Before you spend money on any program, know how KDP pays. These are Amazon's current rules, checked on <?= e($updatedHuman) ?>:</p>
        <ul>
            <li><b>eBook royalties:</b> 70% for eBooks priced $2.99 to $12.99 on Amazon.com (the upper limit rose from $9.99 on July 7, 2026), otherwise 35%. A small delivery fee based on file size is deducted at 70%.</li>
            <li><b>Paperback royalties:</b> 60% of list price minus printing cost for books priced $9.99 or more on Amazon.com, but only 50% for books priced $9.98 or less (since June 10, 2025).</li>
            <li><b>Example:</b> Amazon's own example is a 300-page black-ink paperback at $9.99 with $4.60 printing cost: 0.60 × $9.99 − $4.60 = <b>$1.39 royalty per sale</b>. A $9.99 eBook at 70% with a 1 MB file earns about <b>$6.89</b>.</li>
            <li><b>AI disclosure:</b> KDP requires you to disclose AI-generated text, images or translations when you publish. AI-assisted editing does not need disclosure.</li>
            <li><b>Publishing limit:</b> KDP limits how many new titles an account can create per day (widely reported as three).</li>
        </ul>
        <p class="note"><b>What this means for you:</b> price and format decide most of your profit before a single ad runs. In the program we set every book's price in the right royalty band and calculate your break-even ad cost before launch.</p>
        <p class="sources">Sources: KDP Help: eBook List Price Requirements, Paperback Royalty, Print Book Royalty Calculation, Content Guidelines; Publishers Weekly and The Guardian reporting on KDP daily title limits.</p>
<?php if (kcp_has($L['royalties_post'])): ?>
        <p><a href="<?= url($L['royalties_post']) ?>">Read our full guide to Amazon KDP royalties →</a></p>
<?php endif; ?>
    </section>

    <!-- 17. INVESTORS -->
    <section id="investors" class="wrap">
        <?= kcp_note('Investors', 'The biggest gap in search results: only marketplaces rank for "buy kdp account".') ?>
        <h2>For Investors: Buy a KDP Business or Build One?</h2>
        <p class="lead">There are two ways to own a KDP book business: buy an existing account with sales history, or build a new portfolio. We have done both. Our Flippa record shows <?= (int) $pr['flippa_transactions'] ?> completed KDP and online-business transactions.</p>
        <div class="table-scroll"><table>
            <thead><tr><th scope="col">&nbsp;</th><th scope="col">Buy an existing KDP business</th><th scope="col">Build with the Action Learning Program</th></tr></thead>
            <tbody>
                <tr><th scope="row">Typical cost</th><td>About 1.6x to 2.5x annual net profit (Empire Flippers)</td><td><?= e(kcp_money($min)) ?> to <?= e(kcp_money($max)) ?> plus your ad budget</td></tr>
                <tr><th scope="row">Income starts</th><td>From transfer, if sales hold</td><td>After launch; takes time to build</td></tr>
                <tr><th scope="row">Main risks</th><td>Declining sales, account-health issues, unclear content rights, AI-disclosure problems</td><td>Niche choice and ad performance</td></tr>
                <tr><th scope="row">Control</th><td>You inherit someone else's decisions</td><td>Every title and niche chosen with you</td></tr>
                <tr><th scope="row">Skills gained</th><td>Few, unless you learn separately</td><td>The full process, including Amazon Ads</td></tr>
            </tbody>
        </table></div>
        <h3 class="mt">Before buying any KDP account, check these five things</h3>
        <ol>
            <li>At least 12 months of royalty reports, matched to the KDP dashboard on a live screen share.</li>
            <li>Ad spend versus ad sales, so you know the profit is not bought with ads.</li>
            <li>Account health and any past content warnings from Amazon.</li>
            <li>Proof that the seller owns the rights to all text, images and covers.</li>
            <li>Whether AI-generated content was disclosed correctly for every title.</li>
        </ol>
        <p><a href="<?= url($L['sell_kdp']) ?>">Want to sell your KDP account? See our valuation and selling service →</a><?php if (kcp_has($L['buy_build_guide'])): ?> · <a href="<?= url($L['buy_build_guide']) ?>">Read the full buy-or-build guide →</a><?php endif; ?></p>
    </section>

<?php if (kcp_show($c['case_studies'])): ?>
    <!-- 18. CASE STUDIES (hidden until real ones exist) -->
    <section id="case-studies" class="band"><div class="wrap">
        <?= kcp_note('Case studies', 'Hidden on the live page while case_studies is empty. Written client permission only, and no income figures.') ?>
        <h2>Books We've Launched With Our Clients</h2>
        <div class="grid">
<?php if ($c['case_studies']): foreach ($c['case_studies'] as $cs): ?>
            <div class="card"><h3><?= e($cs['book']) ?></h3><p><?= e($cs['client']) ?> · <?= e($cs['type']) ?> · launched in <?= (int) $cs['days'] ?> days</p><p><i>“<?= e($cs['quote']) ?>”</i></p><?php if (!empty($cs['amazon_url'])): ?><p><a href="<?= e($cs['amazon_url']) ?>" rel="noopener" target="_blank">View on Amazon</a></p><?php endif; ?></div>
<?php endforeach; else: ?>
            <div class="card"><p><?= kcp_val(null, 'book, client, type, days, quote, Amazon link') ?></p></div>
<?php endif; ?>
        </div>
    </div></section>
<?php endif; ?>

    <!-- 19. FIT -->
    <section id="fit" class="band"><div class="wrap">
        <h2>Is This KDP Coaching Program Right for You?</h2>
        <div class="grid">
            <div class="card"><h3>A good fit if you…</h3><ul class="check"><li>Want a real book live on Amazon and the skills to publish the next one yourself</li><li>Can give feedback on drafts within the <?= $days ?>-day schedule</li><li>Can set aside a separate budget for Amazon Ads</li><li>Want to treat KDP as a business, with numbers, not hype</li></ul></div>
            <div class="card"><h3>Not a fit if you…</h3><ul class="check cross"><li>Expect guaranteed income or “passive income on autopilot”</li><li>Have no budget for Amazon Ads at all</li><li>Want to mass-publish dozens of low-quality books</li><li>Do not want to learn, only to hand everything off</li></ul></div>
        </div>
        <p class="small mt">Results vary. We do not guarantee sales or income. Results depend on niche, book quality, pricing, ad spend, competition and Amazon's policies.</p>
    </div></section>

    <!-- 20. NOT READY YET -->
    <section id="free" class="band dark"><div class="wrap">
        <h2>Not Ready Yet? Start Free</h2>
        <div class="grid">
<?php if (kcp_show($p['webinar_next'])): ?>
            <div class="card dark outline"><h3>Free monthly webinar</h3><p>See how the program works, watch a live Amazon Ads walkthrough and ask questions. Next session: <?= kcp_val($p['webinar_next'], 'date, time ET') ?></p><a class="btn gold" href="<?= url('/kdp-coaching-program') ?>?program=webinar#contact">Reserve my seat</a></div>
<?php endif; ?>
            <div class="card dark outline"><h3>WhatsApp channel</h3><p>Short KDP updates, rule changes and tips from our team.</p><a class="btn gold" href="<?= e($L['whatsapp_channel']) ?>" rel="noopener" target="_blank">Follow the channel</a></div>
            <div class="card dark outline"><h3>Free KDP guides</h3><p>Royalties, costs, formatting errors and KDP rules, explained in plain English.</p><a class="btn gold" href="<?= url($L['blog']) ?>">Read the blog</a></div>
<?php if (kcp_has($L['facebook_group'])): ?>
            <div class="card dark outline"><h3>Facebook community</h3><p>Ask questions and learn with other authors.</p><a class="btn gold" href="<?= e($L['facebook_group']) ?>" rel="noopener" target="_blank">Join the group</a></div>
<?php endif; ?>
        </div>
    </div></section>

    <!-- 21. CLOSING CTA -->
    <section id="closing" class="wrap">
        <div class="closing">
            <h2>Let's Launch Your Publishing Journey the Right Way</h2>
            <p class="lead">Get your books on Amazon and the skills to keep publishing on your own.</p>
            <div class="row"><a class="btn" href="#contact">Submit a Service Request</a><a class="btn primary" href="<?= url($L['book_call']) ?>">Book a FREE call</a></div>
        </div>
    </section>

    <!-- 22. CONTACT FORM (posts to /api/contact, same as every form on the site) -->
    <section id="talk-to-us" class="band"><div class="wrap">
        <?= kcp_note('Form', 'Posts to /api/contact and is stored in pg_queries, so these leads appear in /admin/queries next to every other enquiry.') ?>
        <h2>Book Your Free KDP Strategy Call</h2>
        <p class="lead">Tell us about your goal. We will reply<?= kcp_has($p['reply_time']) ? ' within ' . e($p['reply_time']) : ' quickly' ?> and help you choose the right program, or tell you honestly if KDP is not right for you.</p>
        <div class="row">
            <a class="btn gold" href="#contact">Send Your Request</a>
            <a class="btn" href="<?= url($L['book_call']) ?>">Book a FREE call</a>
            <a class="btn" href="https://wa.me/<?= e($s['whatsapp']) ?>" rel="noopener" target="_blank">WhatsApp <?= e($s['phone']) ?></a>
        </div>
        <p class="small">Your details are only used to answer your request.<?php if (kcp_has($L['privacy'])): ?> <a href="<?= url($L['privacy']) ?>">Privacy policy</a>.<?php endif; ?></p>
    </div></section>

    <!-- 23. FAQ -->
    <section id="faq" class="wrap narrow">
        <?= kcp_note('FAQ', 'From kcp-config.php → faqs. Unanswered questions are hidden on the live page and never enter the schema.') ?>
        <h2>KDP Coaching: Frequently Asked Questions</h2>
<?php foreach ($faqs as $i => $f): ?>
        <details<?= $i === 0 ? ' open' : '' ?>><summary><h3><?= e($f['q']) ?></h3></summary><p><?= $f['a'] !== null ? e($f['a']) : kcp_val(null, 'answer: kcp-config program.' . $f['todo']) ?></p></details>
<?php endforeach; ?>
    </section>

    <!-- Legal line. The site-wide footer still carries only the copyright notice; the
         "not affiliated with Amazon" statement is required on this page because the
         program is sold under Amazon's brand names. -->
    <section class="wrap disclaimer">
        <p class="small">Results vary and no income is guaranteed. Amazon, Kindle, KDP and Kindle Direct Publishing are trademarks of Amazon.com, Inc. or its affiliates. <?= e($s['brand']) ?> is an independent company and is not affiliated with or endorsed by Amazon.</p>
    </section>

    <!-- No floating WhatsApp button here: includes/toasters.php already puts one on every
         page, stacked under the back-to-top control. A second one landed on top of it. -->
    <div class="sticky-cta"><a class="btn gold" href="#contact">Book a Free Strategy Call</a></div>
</div>
<script>
/* Progressive enhancement only. Without JavaScript the videos still link to YouTube and the
   "Get Started" buttons still preselect a program, because ?program= is handled server-side. */
(function () {
    'use strict';
    // Load the YouTube player only once someone presses play, so the page stays fast and
    // no request reaches YouTube before then (youtube-nocookie.com, per the handoff).
    document.querySelectorAll('.kcp .yt[data-yt]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-yt');
            if (!/^[A-Za-z0-9_-]{6,20}$/.test(id)) return;
            var frame = document.createElement('iframe');
            frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0';
            frame.title = btn.getAttribute('aria-label') || 'Video';
            frame.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture';
            frame.allowFullscreen = true;
            btn.replaceChildren(frame);
            var fallback = btn.parentNode.querySelector('.yt-fallback');
            if (fallback) fallback.hidden = true;
        }, { once: true });
    });

    // GA4 events from the handoff. gtag() is queued by includes/layout.php and only reaches
    // Google once the visitor accepts cookies, so this adds no tracking of its own.
    document.addEventListener('click', function (ev) {
        var link = ev.target.closest && ev.target.closest('.kcp a[href]');
        if (!link || typeof gtag !== 'function') return;
        var href = link.getAttribute('href') || '';
        var program = link.getAttribute('data-program');
        if (program) gtag('event', 'select_program', { program: program });
        else if (href.indexOf('wa.me') > -1 || href.indexOf('whatsapp.com') > -1) gtag('event', 'whatsapp_click', { link_url: href });
        else if (href.indexOf('flippa.com') > -1) gtag('event', 'proof_click', { link_url: href });
    });
})();
</script>
