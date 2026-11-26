<?php
/**
 * Google Analytics 4 traffic report. Expects $range, $ga.
 */
if (!empty($ga['setup'])) {
    $setupProduct = 'analytics';
    include __DIR__ . '/_report-setup.php';
    return;
}

$data = $ga['data'];
$toolbarBase = '/admin/analytics';
$toolbarNote = 'Compared with the ' . $range['days'] . ' days before.';
include __DIR__ . '/_report-toolbar.php';
?>

<?php if ($ga['error']): ?>
<div class="alert report-alert">
    <?= admin_icon('alert', 'icon icon-sm') ?>
    <?= $ga['stale'] ? 'Showing the last numbers that loaded — Google could not be reached just now.' : 'Analytics could not be loaded.' ?>
    <span class="report-alert-detail"><?= e($ga['error']) ?></span>
</div>
<?php endif; ?>

<?php if (!$data): ?>
    <?php $setupProduct = 'analytics'; include __DIR__ . '/_report-setup.php'; ?>
<?php else:
$t = $data['totals'];
$p = $data['previous'];
$daily = $data['daily'];
$dates = array_column($daily, 'date');

$tiles = [
    ['label' => 'Users', 'metric' => 'activeUsers', 'format' => 'count', 'hint' => 'People who visited', 'spark' => 'users'],
    ['label' => 'New users', 'metric' => 'newUsers', 'format' => 'count', 'hint' => 'First-time visitors', 'spark' => null],
    ['label' => 'Sessions', 'metric' => 'sessions', 'format' => 'count', 'hint' => 'Visits to the site', 'spark' => 'sessions'],
    ['label' => 'Page views', 'metric' => 'screenPageViews', 'format' => 'count', 'hint' => 'Pages opened', 'spark' => 'views'],
    ['label' => 'Engagement rate', 'metric' => 'engagementRate', 'format' => 'percent', 'hint' => 'Sessions that went somewhere', 'spark' => null],
    ['label' => 'Avg. session', 'metric' => 'averageSessionDuration', 'format' => 'duration', 'hint' => 'Time spent per visit', 'spark' => null],
];
?>

<section class="stats stats-6">
<?php foreach ($tiles as $tile):
    $value = (float) ($t[$tile['metric']] ?? 0);
    $display = $tile['format'] === 'percent' ? num_percent($value) : ($tile['format'] === 'duration' ? num_duration($value) : num_compact($value));
    echo stat_tile([
        'label' => $tile['label'],
        'value' => $display,
        'hint' => $tile['hint'],
        'delta' => report_delta($value, $p[$tile['metric']] ?? 0),
        'spark' => $tile['spark'] ? array_column($daily, $tile['spark']) : [],
    ]);
endforeach; ?>
</section>

<section class="card chart-card">
    <div class="card-head">
        <h3>Traffic over time</h3>
        <p class="muted"><?= e($range['label']) ?> · <?= e(date('j M', strtotime($range['start']))) ?> – <?= e(date('j M Y', strtotime($range['end']))) ?></p>
    </div>
    <div class="chart-body">
        <?= chart_timeseries([
            'id' => 'ga-traffic',
            'title' => 'Users, sessions and page views per day',
            'labels' => $dates,
            'series' => [
                ['name' => 'Users', 'values' => array_column($daily, 'users')],
                ['name' => 'Sessions', 'values' => array_column($daily, 'sessions')],
                ['name' => 'Page views', 'values' => array_column($daily, 'views')],
            ],
        ]) ?>
    </div>
    <details class="chart-table">
        <summary>Show the daily numbers</summary>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th class="num">Users</th><th class="num">Sessions</th><th class="num">Page views</th></tr></thead>
                <tbody>
<?php foreach (array_reverse($daily) as $row): ?>
                    <tr>
                        <td class="nowrap"><?= e(date('D, j M Y', strtotime($row['date']))) ?></td>
                        <td class="num"><?= number_format($row['users']) ?></td>
                        <td class="num"><?= number_format($row['sessions']) ?></td>
                        <td class="num"><?= number_format($row['views']) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
</section>

<section class="grid-3">
    <div class="card">
        <div class="card-head"><h3>Where visitors came from</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_map(fn($r) => [
                'label' => $r['label'],
                'value' => $r['values'][0] ?? 0,
                'display' => num_compact($r['values'][0] ?? 0) . ' sessions',
            ], $data['channels']), ['share' => true]) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Devices</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_map(fn($r) => [
                'label' => ucfirst($r['label']),
                'value' => $r['values'][0] ?? 0,
                'display' => num_compact($r['values'][0] ?? 0) . ' sessions',
            ], $data['devices']), ['share' => true]) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Countries</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_map(fn($r) => [
                'label' => $r['label'],
                'value' => $r['values'][0] ?? 0,
                'display' => num_compact($r['values'][0] ?? 0) . ' users',
            ], $data['countries']), ['share' => true]) ?>
        </div>
    </div>
</section>

<section class="grid-2 report-grid">
    <div class="card">
        <div class="card-head"><h3>Most-read pages</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Page</th><th class="num">Views</th><th class="num hide-sm">Users</th></tr></thead>
                <tbody>
<?php if (!$data['pages']): ?>
                    <tr><td colspan="3" class="muted">No page views in this period.</td></tr>
<?php endif; ?>
<?php foreach ($data['pages'] as $row): ?>
                    <tr>
                        <td class="page-cell">
                            <strong><?= e($row['dimensions'][1] ?? $row['label']) ?></strong>
                            <small><a href="<?= e(rtrim(SITE_URL, '/') . $row['label']) ?>" target="_blank" rel="noopener"><?= e($row['label']) ?></a></small>
                        </td>
                        <td class="num"><?= number_format($row['values'][0] ?? 0) ?></td>
                        <td class="num hide-sm"><?= number_format($row['values'][1] ?? 0) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Top sources</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_map(fn($r) => [
                'label' => $r['label'],
                'value' => $r['values'][0] ?? 0,
                'display' => num_compact($r['values'][0] ?? 0),
            ], $data['sources']), ['share' => true]) ?>
        </div>
    </div>
</section>

<section class="grid-2 report-grid">
    <div class="card">
        <div class="card-head"><h3>Landing pages</h3><p class="muted">Where visits started</p></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Landing page</th><th class="num">Sessions</th><th class="num hide-sm">Users</th></tr></thead>
                <tbody>
<?php if (!$data['landing']): ?>
                    <tr><td colspan="3" class="muted">No sessions in this period.</td></tr>
<?php endif; ?>
<?php foreach ($data['landing'] as $row): ?>
                    <tr>
                        <td class="mono-cell"><?= e($row['label']) ?></td>
                        <td class="num"><?= number_format($row['values'][0] ?? 0) ?></td>
                        <td class="num hide-sm"><?= number_format($row['values'][1] ?? 0) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Events</h3><p class="muted">What visitors did</p></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Event</th><th class="num">Count</th></tr></thead>
                <tbody>
<?php if (!$data['events']): ?>
                    <tr><td colspan="2" class="muted">No events in this period.</td></tr>
<?php endif; ?>
<?php foreach ($data['events'] as $row): ?>
                    <tr>
                        <td class="mono-cell"><?= e($row['label']) ?></td>
                        <td class="num"><?= number_format($row['values'][0] ?? 0) ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<p class="report-foot">
    <?= e(report_freshness($ga)) ?> · Data from Google Analytics property <?= e(ga_property_id()) ?>.
    <a class="link" href="https://analytics.google.com/" target="_blank" rel="noopener">Open Google Analytics <?= admin_icon('external', 'icon icon-sm') ?></a>
</p>
<?php endif; ?>
