<?php
/**
 * Server-specific settings. Copy to config.local.php (git-ignored) and fill in.
 * Anything defined here overrides the defaults in config.php.
 */
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'your_database');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');

/**
 * Traffic reports in /admin (Google Analytics + Search Console).
 * Setup: docs/google-reporting-setup.md. Both are optional — leave a value out
 * and that report shows setup instructions instead of numbers.
 *
 * GA4_PROPERTY_ID: the NUMERIC property ID from GA4 Admin -> Property details.
 * GSC_SITE_URL:    the property exactly as Search Console lists it.
 */
// define('GA4_PROPERTY_ID', '480123456');
// define('GSC_SITE_URL', 'sc-domain:publishinguru.com');
// define('GOOGLE_SERVICE_ACCOUNT_FILE', 'storage/google-service-account.json');
// define('GOOGLE_CACHE_TTL', 1800); // seconds a report is cached before re-reading Google

/**
 * Optional. Lets the team preview /kdp-coaching-program?preview=<this value> and see a
 * yellow [placeholder] wherever content is still missing, plus the implementation notes.
 * Leave it out and preview mode is off, so the live page can never show a placeholder.
 */
// define('KCP_PREVIEW_KEY', 'a-long-random-string');
