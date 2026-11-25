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
 * Optional. Lets the team preview /kdp-coaching-program?preview=<this value> and see a
 * yellow [placeholder] wherever content is still missing, plus the implementation notes.
 * Leave it out and preview mode is off, so the live page can never show a placeholder.
 */
// define('KCP_PREVIEW_KEY', 'a-long-random-string');
