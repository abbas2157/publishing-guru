# Connecting Google Analytics and Search Console to /admin

This is the complete, click-by-click setup. It is a one-off job of about
fifteen minutes, and you only ever do it again when you move the site to a new
server.

The admin area has three report screens:

| Screen | URL | Source |
|---|---|---|
| Dashboard | `/admin` | Both, plus contact-form enquiries |
| Traffic | `/admin/analytics` | Google Analytics 4 Data API |
| Search performance | `/admin/search` | Google Search Console Search Analytics API |

They read your real numbers directly from Google using a **service account** —
a robot Google account that you give read-only access to your two properties.
No third-party analytics service is involved, nothing about your visitors is
sent anywhere, and the public pages of the site are unchanged.

Until it is set up, the report screens show a short version of these
instructions and a live checklist of what is still missing.

### What you need before you start

- The Google account that is an **admin on the GA4 property** and an **owner of
  the Search Console property**. If those are two different accounts, you will
  need both — steps 10 and 11 are done in each one.
- Access to the server's files (FTP, cPanel File Manager, SSH — whatever you
  normally use). For local testing, just your own machine.
- Nothing is installed and no money is spent. The Google Cloud project you
  create in step 1 stays on the free tier; these APIs have no cost.

### The five things you are about to do

1. Create a robot account in Google Cloud and download its key *(steps 1–8)*
2. Put that key file on the server *(step 9)*
3. Give the robot read access to Analytics and to Search Console *(steps 10–11)*
4. Tell the site which two properties to read *(steps 12–14)*
5. Check it worked *(step 15)*

---

## Part 1 — Create the service account in Google Cloud

### Step 1. Open Google Cloud and create a project

1. Go to **https://console.cloud.google.com/** and sign in.
2. At the very top of the page, next to the "Google Cloud" logo, there is a
   **project picker** — a dropdown that says *Select a project* or shows a
   project name. Click it.
3. In the dialog that opens, click **New project** (top right).
4. **Project name:** `Publishing Guru Reports` (any name works — it is only a
   label for you).
5. Leave *Location* as **No organisation** unless your Google account belongs to
   a Workspace organisation, in which case leave whatever it pre-fills.
6. Click **Create**. Wait a few seconds — a notification appears when it is
   ready.
7. **Important:** open the project picker again and select the new project, so
   that everything you do next happens inside it. The top bar should now show
   *Publishing Guru Reports*.

> If you already have a Google Cloud project you are happy to use, skip this
> step and just make sure it is the one selected in the top bar.

### Step 2. Enable the Google Analytics Data API

1. In the search box at the top of the Cloud Console, type
   `Google Analytics Data API` and open the result under **Marketplace** /
   **APIs & Services**.
   *(Or navigate manually: hamburger menu ☰ → **APIs & Services** → **Library**
   → search for it.)*
2. You land on the API's page. Click the blue **Enable** button.
3. Wait for it to finish. The button changes to **Manage** — that is how you
   know it worked.

Be careful to pick the right one. There are several similarly named APIs:

| API | Use it? |
|---|---|
| **Google Analytics Data API** | ✅ Yes — this is the one that reads GA4 report numbers |
| Google Analytics Admin API | ❌ No |
| Google Analytics API | ❌ No — that is the old Universal Analytics one |

### Step 3. Enable the Google Search Console API

1. Search again at the top for `Google Search Console API`.
2. Open it and click **Enable**.
3. Again, wait until the button reads **Manage**.

Both APIs must be enabled, in the same project. Missing one of these is the
single most common reason for a `403 PERMISSION_DENIED` later.

### Step 4. Start creating the service account

1. Hamburger menu ☰ → **IAM & Admin** → **Service Accounts**.
   *(Direct link: https://console.cloud.google.com/iam-admin/serviceaccounts)*
2. Check the top bar still shows your project.
3. Click **+ Create service account** at the top.

### Step 5. Name it

1. **Service account name:** `publishing-guru-reports`
2. The **Service account ID** fills in automatically — leave it.
3. The email address underneath is generated for you and looks like:
   ```
   publishing-guru-reports@publishing-guru-reports.iam.gserviceaccount.com
   ```
   **This is the address you will paste into Analytics and Search Console in
   steps 10 and 11.** You do not need to write it down now — the setup screen in
   `/admin` prints it for you once the key file is in place.
4. **Description:** `Read-only GA4 + Search Console reports for the website admin`
5. Click **Create and continue**.

### Step 6. Skip the two optional sections

1. *"Grant this service account access to project"* — **skip this**. Click
   **Continue** without choosing a role. Access is granted inside Analytics and
   Search Console, not here. Adding a Cloud role does nothing useful and widens
   the account's reach for no reason.
2. *"Grant users access to this service account"* — **skip this too**. Click
   **Done**.

You are returned to the service accounts list with your new account in it.

### Step 7. Create the JSON key

1. Click the service account's **email address** in the list to open it.
2. Go to the **Keys** tab along the top.
3. Click **Add key** → **Create new key**.
4. Choose **JSON** (it is the default).
5. Click **Create**.
6. Your browser downloads a file with a name like
   `publishing-guru-reports-3f8a21c9d4e7.json`. It usually lands in your
   **Downloads** folder.

### Step 8. Treat that file as a password

The file you just downloaded grants access to whatever you give the robot
account. There is no way to retrieve it again from Google — if you lose it, you
delete the key and create a new one.

- **Do not** email it, paste it into a chat, or attach it to a ticket.
- **Do not** commit it to git. (`storage/` is already in `.gitignore`, which is
  why step 9 puts it there.)
- **Do not** put it anywhere under a public web folder other than the location
  in step 9, which is blocked from the web.
- If it ever leaks: Cloud Console → your service account → **Keys** → delete the
  key → **Add key** → create a fresh one → repeat step 9. Nothing else needs
  changing.

---

## Part 2 — Put the key on the server

### Step 9. Save it as `storage/google-service-account.json`

Rename the downloaded file to **`google-service-account.json`** and put it in
the **`storage/`** folder at the project root.

**On this machine (XAMPP on Windows)** the final path is:

```
C:\xampp\htdocs\publishing-guru\storage\google-service-account.json
```

In PowerShell, adjusting the downloaded filename:

```powershell
New-Item -ItemType Directory -Force C:\xampp\htdocs\publishing-guru\storage
Move-Item "$env:USERPROFILE\Downloads\publishing-guru-reports-3f8a21c9d4e7.json" `
          C:\xampp\htdocs\publishing-guru\storage\google-service-account.json
```

**On the live server**, the same path relative to the project root:

```
/path/to/publishinguru.com/storage/google-service-account.json
```

Create the `storage` folder if it is not there. If you upload by FTP, use
**binary** mode and double-check the filename has no `.txt` appended by Windows
or by your FTP client.

Notes:

- The exact absolute path for *this* installation is printed on the setup screen
  at `/admin/analytics`, so you can copy it rather than typing it.
- `storage/` is git-ignored and the site's `.htaccess` blocks it from the web
  (`RewriteRule ^(includes|pages|storage)(/|$) - [F,L]`), so the key is not
  downloadable. You can confirm by visiting
  `https://publishinguru.com/storage/google-service-account.json` — it must
  return **403 Forbidden**, never the file.
- **Each environment needs its own copy.** The file is git-ignored on purpose,
  so deploying the code does not carry it across. The *same* key file can be
  used on your local machine and the live server — you do not need two keys.
- Permissions: the file only has to be readable by the web-server user. On
  Linux, `chmod 640` and group-owned by the web-server group is plenty; `644`
  is acceptable since the web path is blocked. Do not make it `777`.

> **Prefer a different location?** Set `GOOGLE_SERVICE_ACCOUNT_FILE` in
> `config.local.php` (step 14). A relative path resolves from the project root;
> an absolute path is used as-is. Putting the key *above* the web root — e.g.
> `/home/you/secrets/google-key.json` — is the most robust option on a shared
> host.

---

## Part 3 — Give the robot read access

The service account can currently see nothing. These two steps are what actually
grant it your data.

### Step 10. Google Analytics 4 → Viewer

1. Go to **https://analytics.google.com/** and make sure the property selector
   at the top shows the **Publishing Guru** property.
2. Click **Admin** — the gear icon at the bottom of the left-hand sidebar.
3. The Admin page has two columns, *Account* and *Property*. In the **Property**
   column, click **Property access management**.
   *(Use the Property column, not Account. Account-level access works too but
   grants more than this needs.)*
4. Click the blue **+** button at the top right → **Add users**.
5. **Email addresses:** paste the service-account address from step 5, the one
   ending in `.iam.gserviceaccount.com`.
6. **Untick "Notify new users by email."** A robot account has no inbox and the
   notification will bounce.
7. Under *Direct roles and data restrictions*, choose **Viewer**.
   Viewer is read-only — it can see reports and nothing else. Do not pick Editor
   or Administrator.
8. Click **Add** (top right).

The address now appears in the list with the Viewer role.

### Step 11. Search Console → Full

1. Go to **https://search.google.com/search-console/** and select the
   **publishinguru.com** property in the picker at the top left.
2. In the left-hand sidebar, scroll to the bottom and click **Settings**.
3. Click **Users and permissions**.
4. Click **Add user** (top right).
5. **Email address:** the same service-account address.
6. **Permission:** choose **Full**.
7. Click **Add**.

> **"Restricted" does not work.** The Search Analytics API rejects a restricted
> user, and you get `403 User does not have sufficient permission for site`. It
> has to be **Full**. Full is still read-only as far as your search data is
> concerned — it does not let the robot change settings or remove URLs on its
> own behalf.

> **Only an owner can add users.** If the *Add user* button is greyed out or
> missing, you are signed in as a Full/Restricted user rather than an owner. Ask
> whoever verified the property to do this step, or have them make you an owner
> first.

---

## Part 4 — Tell the site which properties to read

### Step 12. Find the GA4 numeric property ID

1. In Google Analytics, go to **Admin** again.
2. In the **Property** column, click **Property details**
   *(on some accounts it is labelled "Property settings")*.
3. At the **top right** of that page is a box labelled **PROPERTY ID** with a
   number in it, such as `480123456`. Copy that number.

This is **not** the same as `G-21QZP3CCHC`. That one is the *measurement ID*
used by the tracking tag in the page's `<head>`, and the reporting API rejects
it with a `400` error. You want the plain number with no `G-` in front.

### Step 13. Find the exact Search Console property string

Search Console has two kinds of property and the string differs. Look at the
property picker at the top left:

| What the picker shows | What to use |
|---|---|
| `publishinguru.com` with a **Domain** label | `sc-domain:publishinguru.com` |
| `https://publishinguru.com/` as a full URL | `https://publishinguru.com/` — **with the trailing slash** |

It has to match exactly, character for character. A URL-prefix property for
`https://publishinguru.com/` is a *different* property from
`https://www.publishinguru.com/`, and getting it wrong gives you a `404`.

Since this site canonicalises to the non-`www` host, a **Domain** property
(`sc-domain:publishinguru.com`) is the better choice if you have one, because it
covers both hosts and both `http`/`https`.

### Step 14. Put both values in `config.local.php`

`config.local.php` sits in the project root next to `config.php`. It is
git-ignored, so it holds the settings that differ per server.

**If the file already exists**, open it and add the two lines before the closing
of the file:

```php
define('GA4_PROPERTY_ID', '480123456');
define('GSC_SITE_URL', 'sc-domain:publishinguru.com');
```

**If it does not exist yet** — which is the case on this machine right now —
copy `config.local.example.php` to `config.local.php` and edit it. In
PowerShell:

```powershell
Copy-Item C:\xampp\htdocs\publishing-guru\config.local.example.php `
          C:\xampp\htdocs\publishing-guru\config.local.php
```

Then open it and make sure the database block matches this machine. For a stock
XAMPP install that means:

```php
<?php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'publishing_guru');
define('DB_USER', 'root');
define('DB_PASS', '');

define('GA4_PROPERTY_ID', '480123456');
define('GSC_SITE_URL', 'sc-domain:publishinguru.com');
```

Substitute your own two values. Things to watch:

- Both values are **strings in quotes**, including the numeric property ID.
- There is no closing `?>` tag and nothing — not even a blank line — after the
  last line. A stray space there breaks the page headers.
- Save as **UTF-8 without BOM**. A BOM has the same effect as a stray space.
- You can set either one on its own. Leave `GSC_SITE_URL` out and the Traffic
  screen still works while Search performance shows setup instructions, and
  vice versa.

Two more optional settings, both with sensible defaults:

```php
// Somewhere other than storage/ for the key. Relative = from the project root.
define('GOOGLE_SERVICE_ACCOUNT_FILE', '/home/you/secrets/google-key.json');

// Seconds a report is cached before the next page load re-reads Google.
// Default 1800 (30 minutes). Lower it while testing if you like.
define('GOOGLE_CACHE_TTL', 1800);
```

---

## Part 5 — Check it worked

### Step 15. Open the admin reports

1. Go to **`/admin`** and log in.
2. In the sidebar, under **Reports**, click **Traffic**.

**If you see numbers and charts — you are done.** Click **Search performance**
to confirm the second one too, then open the Dashboard to see both together.

**If you still see the setup screen**, read the *"What is still missing"*
checklist on it. It tells you which of the pieces is absent — the key file, the
property ID, the site URL — rather than making you guess.

**If you see a red error band**, the text of Google's own error is printed
underneath it. Match it against the table below.

Give it a moment before concluding something is broken: new permissions in
Analytics and Search Console can take a couple of minutes to take effect, and a
freshly enabled Cloud API sometimes takes two or three minutes before it stops
returning `403`. Wait, then hit **Refresh** on the screen.

---

## How it behaves day to day

**Caching.** Report responses are cached on disk under `storage/cache/google/`
for 30 minutes, so opening the dashboard does not call Google every time. The
**Refresh** button forces one re-read and then drops the flag, so reloading
afterwards uses the new cache rather than hitting Google again. Change the
window with `GOOGLE_CACHE_TTL`. To clear the cache by hand, delete the files in
`storage/cache/google/` — they are rebuilt on the next page load.

**When Google is unreachable**, the screen keeps showing the last numbers that
loaded, with a "couldn't refresh" note, rather than going blank. The underlying
error is written to the PHP error log as well as shown on screen.

**Search Console data lags.** Google finalises search data two to three days
late, so those charts end two days before today and say so on the screen. This
is Google's behaviour, not a bug — Search Console's own interface does the same.
Analytics, by contrast, is near real-time, and the Dashboard shows a live
visitor count from the realtime API.

**Date ranges.** Last 7 / 28 / 90 days and last 12 months, chosen in the filter
row at the top. The choice scopes every stat, chart and table on the screen, and
each stat is compared against the equivalent period immediately before it.

**Requirements.** PHP 8 with OpenSSL, plus either the cURL extension or
`allow_url_fopen`. cURL is preferred because it fetches the reports in parallel;
without it they are fetched one after another and the page is a little slower.
A stock XAMPP Apache often fails to load `php_curl.dll` even though `php.ini`
enables it — that is the case on this machine, and the fallback covers it.

**Nothing is sent to Google except the report request.** No visitor data leaves
the site, and the service account is read-only at both ends.

## Troubleshooting

| Message or symptom | What it means |
|---|---|
| `403 … PERMISSION_DENIED` | Either the service-account address was never added to that property (steps 10/11), or the API is not enabled in the Cloud project (steps 2/3). Both are required. Also check you enabled the APIs in the *same* project the service account lives in. |
| `403 User does not have sufficient permission for site …` | In Search Console the user was added as **Restricted**. Change it to **Full** (step 11). |
| `404` | `GA4_PROPERTY_ID` or `GSC_SITE_URL` does not match a property this service account can see. For Search Console, re-check the format in step 13 — `sc-domain:` prefix, or the trailing slash on a URL-prefix property. |
| `400 … property ID` or `400 … Invalid` | A `G-` measurement ID was used instead of the numeric property ID (step 12). |
| `401 … invalid_grant` | The key was deleted or disabled in Google Cloud, or the **server clock is wrong**. JWT signing is time-sensitive — more than a few minutes of clock drift breaks it. Check the server time. |
| "No HTTPS transport available" | Neither cURL nor `allow_url_fopen` is available in PHP. Enable one of them in `php.ini`. |
| Setup screen still showing after everything | PHP cached the old `config.local.php` via OPcache, or the file has a syntax error. Restart Apache and reload. |
| Key file "not found" but it is clearly there | Filename typo, a `.txt` extension added on download, or a path that resolves somewhere else. The setup screen prints the exact absolute path it looked at — compare it character by character. |
| `Could not create a service account key` in Cloud Console | A Workspace organisation policy blocks key creation (`iam.disableServiceAccountKeyCreation`). Your Google Workspace admin has to grant an exception for this project. |
| Numbers differ slightly from the Google UI | GA4 applies data thresholds and sampling, and both products keep adjusting recent days. Small differences on recent dates are normal; large ones usually mean the wrong property. |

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
| `includes/admin/views/_report-setup.php` | The short version of these instructions, in the UI |
| `assets/js/charts.js` | Hover crosshair and tooltip |
| `config.local.php` | Your two property values (git-ignored, per server) |
| `storage/google-service-account.json` | The key (git-ignored, blocked from the web, per server) |
