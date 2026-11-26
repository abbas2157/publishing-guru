<?php
/**
 * Traffic reports for the admin dashboard.
 *
 * Turns raw GA4 Data API and Search Console API responses into plain arrays the
 * views render. Every public function here returns the same envelope:
 *
 *   ['data' => array|null, 'error' => string|null, 'fetched_at' => int|null, 'stale' => bool]
 *
 * so a view can always draw something: fresh numbers, the last good numbers with
 * a "couldn't refresh" note, or a setup card.
 */

require_once __DIR__ . '/google.php';

/** Selectable reporting windows, in days. */
const REPORT_RANGES = [
    '7' => 'Last 7 days',
    '28' => 'Last 28 days',
    '90' => 'Last 90 days',
    '365' => 'Last 12 months',
];

const REPORT_DEFAULT_RANGE = '28';

/** Search Console finalises data a couple of days late; don't plot the incomplete tail. */
const GSC_LAG_DAYS = 2;

/**
 * Resolve ?range= into the dates both APIs need.
 *
 * @return array{key:string,days:int,label:string,start:string,end:string,prev_start:string,prev_end:string,
 *               gsc_start:string,gsc_end:string,gsc_prev_start:string,gsc_prev_end:string}
 */
function report_range(?string $key = null): array
{
    $key = (string) ($key ?? ($_GET['range'] ?? REPORT_DEFAULT_RANGE));
    if (!isset(REPORT_RANGES[$key])) {
        $key = REPORT_DEFAULT_RANGE;
    }
    $days = (int) $key;
    $day = 86400;
    $end = time();
    $gscEnd = $end - GSC_LAG_DAYS * $day;

    return [
        'key' => $key,
        'days' => $days,
        'label' => REPORT_RANGES[$key],
        'start' => date('Y-m-d', $end - ($days - 1) * $day),
        'end' => date('Y-m-d', $end),
        'prev_start' => date('Y-m-d', $end - (2 * $days - 1) * $day),
        'prev_end' => date('Y-m-d', $end - $days * $day),
        'gsc_start' => date('Y-m-d', $gscEnd - ($days - 1) * $day),
        'gsc_end' => date('Y-m-d', $gscEnd),
        'gsc_prev_start' => date('Y-m-d', $gscEnd - (2 * $days - 1) * $day),
        'gsc_prev_end' => date('Y-m-d', $gscEnd - $days * $day),
    ];
}

/** True when the admin asked for fresh numbers with the Refresh button. */
function report_force_refresh(): bool
{
    return isset($_GET['refresh']);
}

// ---------------------------------------------------------------------------
// Google Analytics 4
// ---------------------------------------------------------------------------

/** One GA4 report request body. */
function ga_request(array $dateRanges, array $dimensions, array $metrics, array $extra = []): array
{
    return $extra + [
        'dateRanges' => $dateRanges,
        'dimensions' => array_map(fn($d) => ['name' => $d], $dimensions),
        'metrics' => array_map(fn($m) => ['name' => $m], $metrics),
        'keepEmptyRows' => true,
    ];
}

/** Rows of a GA4 report as ['dimensions' => [...], 'metrics' => [floats]]. */
function ga_rows(array $report): array
{
    $out = [];
    foreach ($report['rows'] ?? [] as $row) {
        $out[] = [
            'dimensions' => array_column($row['dimensionValues'] ?? [], 'value'),
            'metrics' => array_map('floatval', array_column($row['metricValues'] ?? [], 'value')),
        ];
    }
    return $out;
}

/** A GA4 dimension/metric table as [label => [metric0, metric1, ...]]. */
function ga_table(array $report, int $labelIndex = 0): array
{
    $out = [];
    foreach (ga_rows($report) as $row) {
        $label = $row['dimensions'][$labelIndex] ?? '';
        if ($label === '' || $label === '(not set)') {
            $label = 'Not set';
        }
        $out[] = ['label' => $label, 'values' => $row['metrics'], 'dimensions' => $row['dimensions']];
    }
    return $out;
}

/**
 * The full Analytics report for a range.
 *
 * data: totals, previous, deltas, daily[], channels[], pages[], countries[],
 *       devices[], sources[], events[]
 */
function ga_overview(array $range, bool $refresh = false): array
{
    if (!ga_ready()) {
        return ['data' => null, 'error' => null, 'fetched_at' => null, 'stale' => false, 'setup' => true];
    }

    $key = 'report-ga-' . substr(sha1(ga_property_id()), 0, 8) . '-' . $range['key'] . '-' . $range['end'];
    return google_cached($key, function () use ($range) {
        $property = 'properties/' . ga_property_id();
        $url = 'https://analyticsdata.googleapis.com/v1beta/' . $property . ':batchRunReports';
        $current = [['startDate' => $range['start'], 'endDate' => $range['end']]];
        $both = [
            ['startDate' => $range['start'], 'endDate' => $range['end']],
            ['startDate' => $range['prev_start'], 'endDate' => $range['prev_end']],
        ];
        $summaryMetrics = ['activeUsers', 'newUsers', 'sessions', 'screenPageViews', 'engagementRate', 'averageSessionDuration', 'bounceRate'];
        $byDesc = fn(string $metric) => [['metric' => ['metricName' => $metric], 'desc' => true]];

        $batches = [
            'a' => ['url' => $url, 'body' => ['requests' => [
                ga_request($both, [], $summaryMetrics),
                ga_request($current, ['date'], ['activeUsers', 'sessions', 'screenPageViews'], [
                    'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
                    'limit' => 400,
                ]),
                ga_request($current, ['sessionDefaultChannelGroup'], ['sessions', 'activeUsers'], ['orderBys' => $byDesc('sessions'), 'limit' => 10]),
                ga_request($current, ['pagePath', 'pageTitle'], ['screenPageViews', 'activeUsers'], ['orderBys' => $byDesc('screenPageViews'), 'limit' => 15]),
                ga_request($current, ['country'], ['activeUsers', 'sessions'], ['orderBys' => $byDesc('activeUsers'), 'limit' => 10]),
            ]]],
            'b' => ['url' => $url, 'body' => ['requests' => [
                ga_request($current, ['deviceCategory'], ['sessions', 'activeUsers'], ['orderBys' => $byDesc('sessions')]),
                ga_request($current, ['sessionSourceMedium'], ['sessions', 'activeUsers'], ['orderBys' => $byDesc('sessions'), 'limit' => 10]),
                ga_request($current, ['eventName'], ['eventCount'], ['orderBys' => $byDesc('eventCount'), 'limit' => 10]),
                ga_request($current, ['landingPage'], ['sessions', 'activeUsers'], ['orderBys' => $byDesc('sessions'), 'limit' => 10]),
            ]]],
        ];

        $responses = google_post_many($batches, GOOGLE_SCOPE_ANALYTICS);
        $a = $responses['a']['reports'] ?? [];
        $b = $responses['b']['reports'] ?? [];

        // --- Summary: one row per date range, tagged by the dateRange dimension GA4 adds.
        $totals = $previous = array_fill_keys($summaryMetrics, 0.0);
        foreach (ga_rows($a[0] ?? []) as $row) {
            $values = array_combine($summaryMetrics, array_pad(array_slice($row['metrics'], 0, count($summaryMetrics)), count($summaryMetrics), 0.0));
            if (($row['dimensions'][0] ?? 'date_range_0') === 'date_range_1') {
                $previous = $values;
            } else {
                $totals = $values;
            }
        }

        // --- Daily series, gap-filled so the x-axis has one point per day.
        $byDate = [];
        foreach (ga_rows($a[1] ?? []) as $row) {
            $byDate[$row['dimensions'][0] ?? ''] = $row['metrics'];
        }
        $daily = [];
        for ($d = strtotime($range['start']); $d <= strtotime($range['end']); $d += 86400) {
            $metrics = $byDate[date('Ymd', $d)] ?? [0, 0, 0];
            $daily[] = [
                'date' => date('Y-m-d', $d),
                'users' => (int) ($metrics[0] ?? 0),
                'sessions' => (int) ($metrics[1] ?? 0),
                'views' => (int) ($metrics[2] ?? 0),
            ];
        }

        return [
            'totals' => $totals,
            'previous' => $previous,
            'daily' => $daily,
            'channels' => ga_table($a[2] ?? []),
            'pages' => ga_table($a[3] ?? []),
            'countries' => ga_table($a[4] ?? []),
            'devices' => ga_table($b[0] ?? []),
            'sources' => ga_table($b[1] ?? []),
            'events' => ga_table($b[2] ?? []),
            'landing' => ga_table($b[3] ?? []),
        ];
    }, $refresh);
}

/** Users on the site in the last 30 minutes. Cheap, cached for a minute. */
function ga_realtime(bool $refresh = false): array
{
    if (!ga_ready()) {
        return ['data' => null, 'error' => null, 'fetched_at' => null, 'stale' => false, 'setup' => true];
    }
    return google_cached('report-ga-realtime', function () {
        $url = 'https://analyticsdata.googleapis.com/v1beta/properties/' . ga_property_id() . ':runRealtimeReport';
        $responses = google_post_many([
            'rt' => ['url' => $url, 'body' => ['metrics' => [['name' => 'activeUsers']]]],
        ], GOOGLE_SCOPE_ANALYTICS);
        $rows = ga_rows($responses['rt'] ?? []);
        return ['active' => (int) ($rows[0]['metrics'][0] ?? 0)];
    }, $refresh, 60);
}

// ---------------------------------------------------------------------------
// Search Console
// ---------------------------------------------------------------------------

/** Normalise a searchAnalytics response into rows with a label and the four metrics. */
function gsc_table(array $response): array
{
    $out = [];
    foreach ($response['rows'] ?? [] as $row) {
        $out[] = [
            'label' => (string) ($row['keys'][0] ?? ''),
            'clicks' => (int) round($row['clicks'] ?? 0),
            'impressions' => (int) round($row['impressions'] ?? 0),
            'ctr' => (float) ($row['ctr'] ?? 0),
            'position' => (float) ($row['position'] ?? 0),
        ];
    }
    return $out;
}

function gsc_totals(array $response): array
{
    $row = $response['rows'][0] ?? [];
    return [
        'clicks' => (int) round($row['clicks'] ?? 0),
        'impressions' => (int) round($row['impressions'] ?? 0),
        'ctr' => (float) ($row['ctr'] ?? 0),
        'position' => (float) ($row['position'] ?? 0),
    ];
}

/**
 * The full Search Console report for a range.
 *
 * data: totals, previous, daily[], queries[], pages[], countries[], devices[], search_appearance[]
 */
function gsc_overview(array $range, bool $refresh = false): array
{
    if (!gsc_ready()) {
        return ['data' => null, 'error' => null, 'fetched_at' => null, 'stale' => false, 'setup' => true];
    }

    $key = 'report-gsc-' . substr(sha1(gsc_site_url()), 0, 8) . '-' . $range['key'] . '-' . $range['gsc_end'];
    return google_cached($key, function () use ($range) {
        $site = rawurlencode(gsc_site_url());
        $url = 'https://searchconsole.googleapis.com/webmasters/v3/sites/' . $site . '/searchAnalytics/query';
        $window = ['startDate' => $range['gsc_start'], 'endDate' => $range['gsc_end']];
        $prev = ['startDate' => $range['gsc_prev_start'], 'endDate' => $range['gsc_prev_end']];
        $req = fn(array $body) => ['url' => $url, 'body' => $body + ['type' => 'web', 'dataState' => 'final']];

        $responses = google_post_many([
            'totals' => $req($window + ['dimensions' => []]),
            'previous' => $req($prev + ['dimensions' => []]),
            'daily' => $req($window + ['dimensions' => ['date'], 'rowLimit' => 500]),
            'queries' => $req($window + ['dimensions' => ['query'], 'rowLimit' => 25]),
            'pages' => $req($window + ['dimensions' => ['page'], 'rowLimit' => 25]),
            'countries' => $req($window + ['dimensions' => ['country'], 'rowLimit' => 10]),
            'devices' => $req($window + ['dimensions' => ['device'], 'rowLimit' => 5]),
        ], GOOGLE_SCOPE_SEARCHCONSOLE);

        // Gap-fill the daily series so the chart's x-axis is continuous.
        $byDate = [];
        foreach ($responses['daily']['rows'] ?? [] as $row) {
            $byDate[(string) ($row['keys'][0] ?? '')] = $row;
        }
        $daily = [];
        for ($d = strtotime($range['gsc_start']); $d <= strtotime($range['gsc_end']); $d += 86400) {
            $date = date('Y-m-d', $d);
            $row = $byDate[$date] ?? [];
            $daily[] = [
                'date' => $date,
                'clicks' => (int) round($row['clicks'] ?? 0),
                'impressions' => (int) round($row['impressions'] ?? 0),
                'ctr' => (float) ($row['ctr'] ?? 0),
                'position' => (float) ($row['position'] ?? 0),
            ];
        }

        return [
            'totals' => gsc_totals($responses['totals'] ?? []),
            'previous' => gsc_totals($responses['previous'] ?? []),
            'daily' => $daily,
            'queries' => gsc_table($responses['queries'] ?? []),
            'pages' => gsc_table($responses['pages'] ?? []),
            'countries' => gsc_table($responses['countries'] ?? []),
            'devices' => gsc_table($responses['devices'] ?? []),
        ];
    }, $refresh);
}

// ---------------------------------------------------------------------------
// Formatting helpers used by the views
// ---------------------------------------------------------------------------

/** 1284 → "1,284"; 12873 → "12.9K"; 4200000 → "4.2M". */
function num_compact($value): string
{
    $value = (float) $value;
    $abs = abs($value);
    if ($abs >= 1000000) {
        return rtrim(rtrim(number_format($value / 1000000, 1), '0'), '.') . 'M';
    }
    if ($abs >= 10000) {
        return rtrim(rtrim(number_format($value / 1000, 1), '0'), '.') . 'K';
    }
    return number_format($value);
}

function num_percent($fraction, int $decimals = 1): string
{
    return number_format((float) $fraction * 100, $decimals) . '%';
}

/** 184.6 seconds → "3m 05s". */
function num_duration($seconds): string
{
    $seconds = (int) round((float) $seconds);
    if ($seconds < 60) {
        return $seconds . 's';
    }
    return intdiv($seconds, 60) . 'm ' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT) . 's';
}

/**
 * Period-over-period change.
 *
 * @return array{pct:?float, label:string, direction:string} direction: up|down|flat
 */
function report_delta($current, $previous): array
{
    $current = (float) $current;
    $previous = (float) $previous;
    if ($previous <= 0) {
        return ['pct' => null, 'label' => $current > 0 ? 'New' : '—', 'direction' => $current > 0 ? 'up' : 'flat'];
    }
    $pct = ($current - $previous) / $previous * 100;
    $direction = abs($pct) < 0.05 ? 'flat' : ($pct > 0 ? 'up' : 'down');
    return [
        'pct' => $pct,
        'label' => ($pct > 0 ? '+' : ($pct < 0 ? '−' : '')) . number_format(abs($pct), 1) . '%',
        'direction' => $direction,
    ];
}

/** Two-letter ISO country code → a readable name, falling back to the code. */
function country_name(string $code): string
{
    static $names = [
        'US' => 'United States', 'GB' => 'United Kingdom', 'PK' => 'Pakistan', 'IN' => 'India',
        'CA' => 'Canada', 'AU' => 'Australia', 'DE' => 'Germany', 'FR' => 'France',
        'NL' => 'Netherlands', 'ES' => 'Spain', 'IT' => 'Italy', 'BR' => 'Brazil',
        'AE' => 'United Arab Emirates', 'SA' => 'Saudi Arabia', 'ZA' => 'South Africa',
        'NG' => 'Nigeria', 'PH' => 'Philippines', 'ID' => 'Indonesia', 'BD' => 'Bangladesh',
        'MY' => 'Malaysia', 'SG' => 'Singapore', 'IE' => 'Ireland', 'NZ' => 'New Zealand',
        'MX' => 'Mexico', 'JP' => 'Japan', 'KR' => 'South Korea', 'TR' => 'Turkey',
        'EG' => 'Egypt', 'PL' => 'Poland', 'SE' => 'Sweden', 'CH' => 'Switzerland',
    ];
    $upper = strtoupper($code);
    // Search Console returns three-letter codes (usa, gbr, pak); GA4 returns full names.
    static $three = [
        'USA' => 'US', 'GBR' => 'GB', 'PAK' => 'PK', 'IND' => 'IN', 'CAN' => 'CA', 'AUS' => 'AU',
        'DEU' => 'DE', 'FRA' => 'FR', 'NLD' => 'NL', 'ESP' => 'ES', 'ITA' => 'IT', 'BRA' => 'BR',
        'ARE' => 'AE', 'SAU' => 'SA', 'ZAF' => 'ZA', 'NGA' => 'NG', 'PHL' => 'PH', 'IDN' => 'ID',
        'BGD' => 'BD', 'MYS' => 'MY', 'SGP' => 'SG', 'IRL' => 'IE', 'NZL' => 'NZ', 'MEX' => 'MX',
        'JPN' => 'JP', 'KOR' => 'KR', 'TUR' => 'TR', 'EGY' => 'EG', 'POL' => 'PL', 'SWE' => 'SE',
        'CHE' => 'CH',
    ];
    if (isset($three[$upper])) {
        $upper = $three[$upper];
    }
    return $names[$upper] ?? ($code === '' ? 'Unknown' : (strlen($code) > 3 ? $code : $upper));
}

/** Strip the origin from a Search Console page URL so the table stays readable. */
function report_short_url(string $url): string
{
    $path = parse_url($url, PHP_URL_PATH);
    if ($path === null || $path === false) {
        return $url;
    }
    $query = parse_url($url, PHP_URL_QUERY);
    return ($path === '' ? '/' : $path) . ($query ? '?' . $query : '');
}

/** "Updated 4 minutes ago" line under a report. */
function report_freshness(array $report): string
{
    if (empty($report['fetched_at'])) {
        return '';
    }
    $diff = time() - (int) $report['fetched_at'];
    if ($diff < 60) {
        return 'Updated just now';
    }
    if ($diff < 3600) {
        return 'Updated ' . floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return 'Updated ' . floor($diff / 3600) . ' h ago';
    }
    return 'Updated ' . date('M j, H:i', (int) $report['fetched_at']);
}
