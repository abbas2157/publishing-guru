<?php
/**
 * Shown in place of a report until Google is connected, and as a short notice
 * when a connected report fails to refresh.
 * Expects $setupProduct ('analytics'|'search'|'both').
 */
$problems = google_setup_problems();
$setupProduct ??= 'both';
$serviceEmail = google_service_account_email();
$keyPath = google_key_path();
$relevant = array_merge(
    $problems['shared'],
    $setupProduct === 'search' ? $problems['search'] : ($setupProduct === 'analytics' ? $problems['analytics'] : array_merge($problems['analytics'], $problems['search']))
);
?>
<section class="card setup-card">
    <div class="card-head">
        <h3><?= admin_icon('alert') ?> Connect Google to see traffic reports</h3>
    </div>
    <div class="setup-body">
        <p class="muted">These pages read your real numbers straight from Google — no third-party service in between. It is a one-off setup that takes about ten minutes.</p>

        <ol class="setup-steps">
            <li>
                <h4>Create a service account</h4>
                <p>In <a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener">Google Cloud Console</a> create (or pick) a project, then enable the <strong>Google Analytics Data API</strong> and the <strong>Google Search Console API</strong> under <em>APIs &amp; Services → Library</em>.</p>
                <p>Under <em>IAM &amp; Admin → Service Accounts</em>, create a service account, open its <em>Keys</em> tab and add a key of type <strong>JSON</strong>. Google downloads the key file.</p>
            </li>
            <li>
                <h4>Put the key on the server</h4>
                <p>Save the downloaded JSON file as:</p>
                <p><code class="setup-code"><?= e($keyPath) ?></code></p>
                <p class="muted">That folder is outside version control and already blocked from the web, so the key stays private.</p>
<?php if ($serviceEmail): ?>
                <p class="setup-found"><?= admin_icon('check', 'icon icon-sm') ?> Key found. Its service-account address is <code><?= e($serviceEmail) ?></code> — that is the “email” to share with in the next two steps.</p>
<?php endif; ?>
            </li>
            <li>
                <h4>Give that address read access</h4>
                <p><strong>Analytics:</strong> in GA4 → <em>Admin → Property access management</em>, add the service-account address with the <strong>Viewer</strong> role.</p>
                <p><strong>Search Console:</strong> in <em>Settings → Users and permissions</em>, add the same address with <strong>Full</strong> permission (Search Console does not accept Restricted users for the API).</p>
            </li>
            <li>
                <h4>Name the properties in config.local.php</h4>
                <p>Add these two lines, using your GA4 <em>numeric property ID</em> (Admin → Property details — not the <code>G-</code> measurement ID) and the Search Console property exactly as it is listed there:</p>
                <pre class="setup-pre"><code>define('GA4_PROPERTY_ID', '480123456');
define('GSC_SITE_URL', 'sc-domain:<?= e(parse_url(SITE_URL, PHP_URL_HOST)) ?>');</code></pre>
                <p class="muted">A domain property uses <code>sc-domain:example.com</code>; a URL-prefix property uses the full address with the trailing slash, e.g. <code><?= e(rtrim(SITE_URL, '/')) ?>/</code>.</p>
            </li>
        </ol>

<?php if ($relevant): ?>
        <div class="setup-status">
            <h4>What is still missing</h4>
            <ul>
<?php foreach ($relevant as $problem): ?>
                <li><?= admin_icon('x', 'icon icon-sm') ?> <?= e($problem) ?></li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endif; ?>
        <p class="muted setup-foot">Full walkthrough: <code>docs/google-reporting-setup.md</code> in the project.</p>
    </div>
</section>
