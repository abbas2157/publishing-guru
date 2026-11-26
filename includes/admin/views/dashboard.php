<?php
/**
 * Dashboard overview: traffic, search and enquiries for one period.
 * Expects $queries, $newCount, $range, $ga, $gsc, $realtime.
 */
$periodStart = strtotime($range['start'] . ' 00:00:00');
$periodQueries = array_filter($queries, fn($q) => strtotime($q['created_at'] ?? '') >= $periodStart);
$prevStart = strtotime($range['prev_start'] . ' 00:00:00');
$prevEnd = strtotime($range['prev_end'] . ' 23:59:59');
$prevQueries = array_filter($queries, function ($q) use ($prevStart, $prevEnd) {
    $ts = strtotime($q['created_at'] ?? '');
    return $ts >= $prevStart && $ts <= $prevEnd;
});

$byService = [];
foreach ($periodQueries as $q) {
    $label = service_label($q['service'] ?? null);
    $byService[$label] = ($byService[$label] ?? 0) + 1;
}
arsort($byService);

$gaData = $ga['data'] ?? null;
$gscData = $gsc['data'] ?? null;
$needsSetup = !empty($ga['setup']) || !empty($gsc['setup']);

$rows = array_slice($queries, 0, 6);
$compact = true;
$toolbarBase = '/admin';
?>
<section class="welcome">
    <div>
        <h2>Welcome back</h2>
        <p class="muted">Traffic, search and enquiries for the <?= e(strtolower($range['label'])) ?>.</p>
    </div>
<?php if (!empty($realtime['data'])): ?>
    <div class="live-now" title="Users active on the site in the last 30 minutes">
        <span class="live-dot" aria-hidden="true"></span>
        <strong><?= number_format($realtime['data']['active']) ?></strong>
        <span><?= $realtime['data']['active'] === 1 ? 'person' : 'people' ?> on the site now</span>
    </div>
<?php endif; ?>
</section>

<?php include __DIR__ . '/_report-toolbar.php'; ?>

<?php if ($needsSetup): ?>
<div class="notice notice-info">
    <?= admin_icon('alert', 'icon icon-sm') ?>
    <span>Google Analytics and Search Console aren’t connected yet, so the traffic sections below are empty.</span>
    <a class="btn btn-sm btn-ghost" href="<?= url('/admin/analytics') ?>">Set it up</a>
</div>
<?php endif; ?>

<!-- ------------------------------ Traffic ------------------------------ -->
<?php if ($gaData || $gscData): ?>
<h2 class="section-head">
    <span><?= admin_icon('activity') ?> Traffic</span>
    <a class="link" href="<?= url('/admin/analytics') ?>?range=<?= e($range['key']) ?>">Full analytics report <?= admin_icon('arrow-right', 'icon icon-sm') ?></a>
</h2>

<section class="stats">
<?php if ($gaData):
    $t = $gaData['totals'];
    $p = $gaData['previous'];
    $daily = $gaData['daily'];
    echo stat_tile([
        'label' => 'Users',
        'value' => num_compact($t['activeUsers'] ?? 0),
        'hint' => 'People who visited',
        'delta' => report_delta($t['activeUsers'] ?? 0, $p['activeUsers'] ?? 0),
        'spark' => array_column($daily, 'users'),
    ]);
    echo stat_tile([
        'label' => 'Sessions',
        'value' => num_compact($t['sessions'] ?? 0),
        'hint' => 'Visits to the site',
        'delta' => report_delta($t['sessions'] ?? 0, $p['sessions'] ?? 0),
        'spark' => array_column($daily, 'sessions'),
    ]);
endif; ?>
<?php if ($gscData):
    $st = $gscData['totals'];
    $sp = $gscData['previous'];
    echo stat_tile([
        'label' => 'Search clicks',
        'value' => num_compact($st['clicks']),
        'hint' => 'Visits from Google search',
        'delta' => report_delta($st['clicks'], $sp['clicks']),
        'spark' => array_column($gscData['daily'], 'clicks'),
    ]);
    echo stat_tile([
        'label' => 'Impressions',
        'value' => num_compact($st['impressions']),
        'hint' => 'Times you appeared in results',
        'delta' => report_delta($st['impressions'], $sp['impressions']),
        'spark' => array_column($gscData['daily'], 'impressions'),
        'spark_color' => CHART_SERIES_COLORS[1],
    ]);
endif; ?>
</section>

<?php if ($gaData): ?>
<section class="card chart-card">
    <div class="card-head">
        <h3>Visitors over time</h3>
        <p class="muted"><?= e(date('j M', strtotime($range['start']))) ?> – <?= e(date('j M Y', strtotime($range['end']))) ?></p>
    </div>
    <div class="chart-body">
        <?= chart_timeseries([
            'id' => 'dash-traffic',
            'title' => 'Users, sessions and page views per day',
            'labels' => array_column($gaData['daily'], 'date'),
            'series' => [
                ['name' => 'Users', 'values' => array_column($gaData['daily'], 'users')],
                ['name' => 'Sessions', 'values' => array_column($gaData['daily'], 'sessions')],
                ['name' => 'Page views', 'values' => array_column($gaData['daily'], 'views')],
            ],
        ]) ?>
    </div>
</section>

<section class="grid-3">
    <div class="card">
        <div class="card-head"><h3>Where visitors came from</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_slice(array_map(fn($r) => [
                'label' => $r['label'],
                'value' => $r['values'][0] ?? 0,
                'display' => num_compact($r['values'][0] ?? 0),
            ], $gaData['channels']), 0, 6), ['share' => true]) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Most-read pages</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_slice(array_map(fn($r) => [
                'label' => $r['dimensions'][1] ?? $r['label'],
                'value' => $r['values'][0] ?? 0,
                'display' => num_compact($r['values'][0] ?? 0),
                'sub' => $r['label'],
            ], $gaData['pages']), 0, 6)) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Devices</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_map(fn($r) => [
                'label' => ucfirst($r['label']),
                'value' => $r['values'][0] ?? 0,
                'display' => num_compact($r['values'][0] ?? 0),
            ], $gaData['devices']), ['share' => true]) ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- --------------------------- Google search --------------------------- -->
<?php if ($gscData): ?>
<h2 class="section-head">
    <span><?= admin_icon('search') ?> Google search</span>
    <a class="link" href="<?= url('/admin/search') ?>?range=<?= e($range['key']) ?>">Full search report <?= admin_icon('arrow-right', 'icon icon-sm') ?></a>
</h2>

<section class="grid-2 equal">
    <div class="card chart-card">
        <div class="card-head"><h3>Clicks</h3><p class="muted">to <?= e(date('j M', strtotime($range['gsc_end']))) ?></p></div>
        <div class="chart-body">
            <?= chart_timeseries([
                'id' => 'dash-clicks',
                'title' => 'Clicks from Google search per day',
                'labels' => array_column($gscData['daily'], 'date'),
                'series' => [['name' => 'Clicks', 'values' => array_column($gscData['daily'], 'clicks'), 'color' => CHART_SERIES_COLORS[0]]],
                'width' => 560,
                'height' => 240,
                'pad_left' => 48,
            ]) ?>
        </div>
    </div>
    <div class="card chart-card">
        <div class="card-head"><h3>Impressions</h3><p class="muted">to <?= e(date('j M', strtotime($range['gsc_end']))) ?></p></div>
        <div class="chart-body">
            <?= chart_timeseries([
                'id' => 'dash-impressions',
                'title' => 'Search impressions per day',
                'labels' => array_column($gscData['daily'], 'date'),
                'series' => [['name' => 'Impressions', 'values' => array_column($gscData['daily'], 'impressions'), 'color' => CHART_SERIES_COLORS[1]]],
                'width' => 560,
                'height' => 240,
                'pad_left' => 48,
            ]) ?>
        </div>
    </div>
</section>

<section class="card report-table-card">
    <div class="card-head">
        <h3>Top search queries</h3>
        <a href="<?= url('/admin/search') ?>?range=<?= e($range['key']) ?>" class="link">See all <?= admin_icon('arrow-right', 'icon icon-sm') ?></a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Query</th><th class="num">Clicks</th><th class="num">Impressions</th><th class="num hide-sm">CTR</th><th class="num hide-sm">Position</th></tr></thead>
            <tbody>
<?php $top = array_slice($gscData['queries'], 0, 8); ?>
<?php if (!$top): ?>
                <tr><td colspan="5" class="muted">No search queries in this period.</td></tr>
<?php endif; ?>
<?php $maxClicks = max(1, max(array_column($top, 'clicks') ?: [1])); ?>
<?php foreach ($top as $row): ?>
                <tr>
                    <td>
                        <span class="rank-label"><?= e($row['label']) ?></span>
                        <span class="rank-bar"><span style="width:<?= round($row['clicks'] / $maxClicks * 100, 1) ?>%"></span></span>
                    </td>
                    <td class="num"><strong><?= number_format($row['clicks']) ?></strong></td>
                    <td class="num"><?= number_format($row['impressions']) ?></td>
                    <td class="num hide-sm"><?= num_percent($row['ctr']) ?></td>
                    <td class="num hide-sm"><?= number_format($row['position'], 1) ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php endif; // traffic sections ?>

<!-- ----------------------------- Enquiries ----------------------------- -->
<h2 class="section-head">
    <span><?= admin_icon('inbox') ?> Enquiries</span>
    <a class="link" href="<?= url('/admin/queries') ?>">All queries <?= admin_icon('arrow-right', 'icon icon-sm') ?></a>
</h2>

<section class="stats">
    <?= stat_tile([
        'label' => 'Queries this period',
        'value' => number_format(count($periodQueries)),
        'hint' => strtolower($range['label']),
        'delta' => report_delta(count($periodQueries), count($prevQueries)),
    ]) ?>
    <?= stat_tile([
        'label' => 'Awaiting a reply',
        'value' => number_format($newCount),
        'hint' => $newCount ? 'Open these first' : 'All caught up',
    ]) ?>
    <?= stat_tile([
        'label' => 'All-time queries',
        'value' => number_format(count($queries)),
        'hint' => 'Since the form went live',
    ]) ?>
    <?php
    $conversion = ($gaData && ($gaData['totals']['sessions'] ?? 0) > 0)
        ? num_percent(count($periodQueries) / $gaData['totals']['sessions'])
        : '—';
    echo stat_tile([
        'label' => 'Enquiry rate',
        'value' => $conversion,
        'hint' => $gaData ? 'Queries per session' : 'Needs Analytics',
    ]);
    ?>
</section>

<section class="grid-2">
    <div class="card">
        <div class="card-head">
            <h3>Recent queries</h3>
            <a href="<?= url('/admin/queries') ?>" class="link">See all <?= admin_icon('arrow-right', 'icon icon-sm') ?></a>
        </div>
        <?php include __DIR__ . '/_table.php'; ?>
    </div>

    <div class="card">
        <div class="card-head"><h3>Queries by service</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_map(fn($label, $count) => [
                'label' => $label,
                'value' => $count,
                'display' => $count . ($count === 1 ? ' query' : ' queries'),
            ], array_keys($byService), array_values($byService)), ['share' => true]) ?>
        </div>
    </div>
</section>
