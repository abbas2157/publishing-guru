# Connecting Google Analytics and Search Console to /admin

The admin area has three report screens:

| Screen | URL | Source |
|---|---|---|
| Dashboard | `/admin` | Both, plus contact-form enquiries |
| Traffic | `/admin/analytics` | Google Analytics 4 Data API |
| Search performance | `/admin/search` | Google Search Console Search Analytics API |

They read your real numbers directly from Google with a **service account** — a
robot Google account that is given read-only access to the two properties. No
third-party analytics service is involved, nothing is sent anywhere, and the
site's public pages are unchanged. Until it is set up, the report screens show
these same instructions and a checklist of what is still missing.

This is a one-off job of about ten minutes.

---

## 1. Create a service account and enable the two APIs

1. Open the [Google Cloud Console](https://console.cloud.google.com/) and create
   a project (or pick an existing one).
2. Go to **APIs & Services → Library** and enable both:
   - **Google Analytics Data API**
   - **Google Search Console API**
3. Go to **IAM & Admin → Service Accounts** and click **Create service account**.
   Any name will do, e.g. `publishing-guru-reports`. No roles are needed on the
   Cloud project itself — access is granted inside Analytics and Search Console.
4. Open the new service account, go to the **Keys** tab, and choose
   **Add key → Create new key → JSON**. Google downloads a `.json` file.

That file is a credential. Treat it like a password: do not email it, commit it,
or put it anywhere the web can reach.

## 2. Put the key on the server

Save the downloaded file as:

```
storage/google-service-account.json
```

relative to the project root. `storage/` is already in `.gitignore`, and the code
also drops a deny-all `.htaccess` into its cache folder.

To keep it somewhere else, set `GOOGLE_SERVICE_ACCOUNT_FILE` in
`config.local.php` — a relative path resolves from the project root, and an
absolute path is used as-is.

Open the key file and copy the `client_email` value. It looks like
`publishing-guru-reports@your-project.iam.gserviceaccount.com`. Once the file is
in place, the setup screen at `/admin/analytics` prints this address for you.

## 3. Give that address read access to both properties

**Google Analytics 4** — Admin → *Property access management* → **+** → add the
service-account address with the **Viewer** role. Untick "Notify new users by
email" (a robot account has no inbox).

**Search Console** — Settings → *Users and permissions* → **Add user** → add the
same address with **Full** permission. Restricted does not work: the Search
Analytics API rejects it.

## 4. Name the two properties in `config.local.php`

```php
define('GA4_PROPERTY_ID', '480123456');
define('GSC_SITE_URL', 'sc-domain:publishinguru.com');
```

- **`GA4_PROPERTY_ID`** is the *numeric* property ID, from GA4 →
  Admin → **Property details** (top right). It is **not** the `G-21QZP3CCHC`
  measurement ID used by the tracking tag.
- **`GSC_SITE_URL`** must match the property exactly as Search Console lists it:
  - a **domain** property is `sc-domain:publishinguru.com`
  - a **URL-prefix** property is the full address including the trailing slash,
    e.g. `https://publishinguru.com/`

Either constant can be left out — that report then shows setup instructions while
the other keeps working.

Reload `/admin` and the numbers appear.

---

## How it behaves day to day

**Caching.** Report responses are cached on disk under `storage/cache/google/`
for 30 minutes, so opening the dashboard does not call Google every time. The
**Refresh** button on each screen forces one re-read and then drops the flag, so
reloading afterwards uses the new cache. Change the window with
`GOOGLE_CACHE_TTL` (seconds) in `config.local.php`.

**When Google is unreachable**, the screen keeps showing the last numbers that
loaded with a "couldn't refresh" note rather than going blank. The underlying
error is written to the PHP error log and shown under the notice.

**Search Console data lags.** Google finalises search data two to three days
late, so those charts end two days before today and say so. This is Google's
behaviour, not a bug — Search Console's own interface does the same.

**Date ranges.** Last 7 / 28 / 90 days and last 12 months, chosen in the one
filter row at the top. The choice scopes every stat, chart and table on the
screen, and each stat is compared against the equivalent period immediately
before it.

**Requirements.** PHP 8 with OpenSSL, plus either the cURL extension or
`allow_url_fopen`. cURL is preferred because it fetches the reports in parallel;
without it they are fetched one after another and the page is a little slower.
(A stock XAMPP Apache often fails to load `php_curl.dll` even though php.ini
enables it — the fallback covers that case.)

## Troubleshooting

| Message | What it means |
|---|---|
| `403 … PERMISSION_DENIED` | The service-account address has not been added to that property, or the API is not enabled in the Cloud project. Both are needed. |
| `403 User does not have sufficient permission for site …` | In Search Console the user was added as *Restricted*. Change it to **Full**. |
| `404` | `GA4_PROPERTY_ID` or `GSC_SITE_URL` does not match a property this service account can see. Check the format of `GSC_SITE_URL` especially. |
| `400 … property ID` | A `G-` measurement ID was used instead of the numeric property ID. |
| `401 … invalid_grant` | The key was deleted or disabled in Google Cloud, or the server clock is wrong — JWT signing is time-sensitive. |
| Numbers differ slightly from the Google UI | GA4 applies data thresholds and sampling, and both products keep adjusting recent days. Small differences on recent dates are normal. |

## Files involved

| File | Role |
|---|---|
| `includes/admin/google.php` | Service-account JWT auth, HTTPS transport, disk cache |
| `includes/admin/reports.php` | Builds the GA4 / Search Console requests, shapes responses, formatting helpers |
| `includes/admin/charts.php` | Server-rendered SVG charts, bar lists, stat tiles |
| `includes/admin/views/analytics.php` | Traffic screen |
| `includes/admin/views/search-console.php` | Search performance screen |
| `includes/admin/views/dashboard.php` | Combined overview |
| `includes/admin/views/_report-toolbar.php` | Date-range filter row |
| `includes/admin/views/_report-setup.php` | These instructions, in the UI |
| `assets/js/charts.js` | Hover crosshair and tooltip |
