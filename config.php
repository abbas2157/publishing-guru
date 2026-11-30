<?php
/**
 * Site configuration.
 */

// Base path the site is served from. Detected automatically so the same code
// works at a domain root (https://publishinguru.com/) and in a sub-folder
// (http://localhost/publishing-guru/). Override here if detection is wrong.
define('BASE_PATH', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));

// Canonical production origin (used for canonical links and structured data).
define('SITE_URL', 'https://publishinguru.com');

define('SITE_NAME', 'Publishing Guru');

// Default meta used by pages that don't set their own.
define('DEFAULT_TITLE', 'Publishing Guru - Build & Scale Your KDP Publishing Business');
define('DEFAULT_DESCRIPTION', 'Learn proven strategies to build, launch & scale your KDP publishing business with confidence. Expert guidance, training & tools from Publishing Guru.');
// Social share image (1200x630), relative to the site root.
define('DEFAULT_OG_IMAGE', 'assets/og-image.jpg');

// Facebook Pixel.
define('FB_PIXEL_ID', '1365172541683278');

// Google Analytics 4 and Microsoft Clarity (both load only after cookie consent, like the Pixel).
define('GA_MEASUREMENT_ID', 'G-21QZP3CCHC');
define('CLARITY_PROJECT_ID', 'z15aqxrqir');

// Server-specific settings (git-ignored). Loaded first so anything below can be overridden
// per server: the admin login, the database credentials and the Google reporting keys.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

// Admin dashboard login (/admin). Store only a password_hash() — never the plain password.
// Generate a new hash with: php -r "echo password_hash('new-password', PASSWORD_DEFAULT);"
defined('ADMIN_USERNAME') || define('ADMIN_USERNAME', 'admin');
defined('ADMIN_PASSWORD_HASH') || define('ADMIN_PASSWORD_HASH', '$2y$10$CzBIDTIDEOVWP9ISu0Z74.9DW7vFkQK0j.fR8Rbxsj5ePxIkREcyO');
defined('ADMIN_DISPLAY_NAME') || define('ADMIN_DISPLAY_NAME', 'Publishing Guru Admin');

// New enquiries are emailed here as well as stored for /admin/queries. QUERY_NOTIFY_EMAIL
// takes one address, or several separated by commas; set it to '' to turn the emails off.
// QUERY_NOTIFY_FROM must be an address on this domain, or the mail is likely to be rejected
// or spam-filed; it is the sender, not a second recipient. The visitor goes in Reply-To.
defined('QUERY_NOTIFY_EMAIL') || define('QUERY_NOTIFY_EMAIL', 'abbas8156@gmail.com');
defined('QUERY_NOTIFY_FROM') || define('QUERY_NOTIFY_FROM', 'website@publishinguru.com');

// MySQL / MariaDB: contact queries, page meta & content edits, FAQs and the blog.
// Put each server's credentials in config.local.php (git-ignored, see config.local.example.php);
// the defaults below match a stock XAMPP install. Tables are created on first use (includes/db.php).
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_PORT') || define('DB_PORT', 3306);
defined('DB_NAME') || define('DB_NAME', 'publishing_guru');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');

// --- Traffic reports in /admin (Analytics + Search Console) ------------------
// Read-only reporting through a Google service account. Put the real values in
// config.local.php; see docs/google-reporting-setup.md for the ten-minute setup.
//
//   GA4_PROPERTY_ID  the numeric GA4 property ID (Admin -> Property details),
//                    e.g. '480123456' — NOT the G- measurement ID above.
//   GSC_SITE_URL     the Search Console property exactly as it is listed there:
//                    'sc-domain:publishinguru.com' for a domain property, or
//                    'https://publishinguru.com/' for a URL-prefix property.
// Leave either empty and that report shows setup instructions instead of numbers.
defined('GA4_PROPERTY_ID') || define('GA4_PROPERTY_ID', '');
defined('GSC_SITE_URL') || define('GSC_SITE_URL', '');
// Service-account JSON key. Relative paths resolve from the project root; the
// default lives in storage/, which is git-ignored and blocked from the web.
defined('GOOGLE_SERVICE_ACCOUNT_FILE') || define('GOOGLE_SERVICE_ACCOUNT_FILE', 'storage/google-service-account.json');
// How long a report stays cached before the next page load re-reads Google.
defined('GOOGLE_CACHE_TTL') || define('GOOGLE_CACHE_TTL', 1800);

// Google Search Console "HTML tag" verification: paste only the content="..." value.
// (Not needed if the domain is verified with a DNS TXT record instead.)
defined('GOOGLE_SITE_VERIFICATION') || define('GOOGLE_SITE_VERIFICATION', 'kcIWJ-3vgNVpJjABtSiiPCOEEnC1fb9AI2KGSMe3LaQ');

// Keep development/staging copies out of search engines: every page gets a noindex
// meta tag and X-Robots-Tag header unless it is served from the production host.
// Force it either way with define('NOINDEX', true|false) in config.local.php.
defined('NOINDEX') || define('NOINDEX', !in_array(
    strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')),
    [parse_url(SITE_URL, PHP_URL_HOST), preg_replace('/^www\./', '', parse_url(SITE_URL, PHP_URL_HOST))],
    true
));

// Legacy JSON storage from before the database; imported once on first use, then renamed *.imported.
define('LEGACY_STORAGE', __DIR__ . '/storage');

// Uploaded blog images (public, relative to the site root).
define('BLOG_UPLOADS', 'uploads/blog');
define('BLOG_PER_PAGE', 9);
define('BLOG_DEFAULT_AUTHOR', 'Publishing Guru Team');

// Services offered in the contact form (value => label); also used to label queries in /admin.
const INQUIRY_SERVICES = [
    'niche-keyword' => 'Niche & Keyword Research',
    'book-formatting' => 'Book Formatting',
    'amazon-ads' => 'Amazon Ads Management',
    'toc-creation' => 'Professional TOC Creation',
    'book-cover' => 'Book Cover Design',
    'a-content' => 'A+ Content Design',
    'success-accelerator' => 'A-to-Z Book Creation Services',
    'review-management' => 'Review Management Services',
    'kdp-coaching-program' => 'KDP Coaching Program (Action Learning Program)',
    'kdp-flipping-web' => 'Sell Your KDP Business (KDP Flipping)',
    'general' => 'General Inquiry',
];

define('CALENDLY_URL', 'https://calendly.com/publishinguru/free-consultancy-amazon-kdp');
define('WHATSAPP_NUMBER', '17208034953');
define('CONTACT_EMAIL', 'publishingurullc@gmail.com');
