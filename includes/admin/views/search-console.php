<?php
/**
 * Google Search Console report. Expects $range, $gsc.
 */
if (!empty($gsc['setup'])) {
    $setupProduct = 'search';
    include __DIR__ . '/_report-setup.php';
    return;
}

$data = $gsc['data'];
$toolbarBase = '/admin/search';
$toolbarNote = 'Search Console finalises data ' . GSC_LAG_DAYS . '–3 days late, so this period ends ' . date('j M', strtotime($range['gsc_end'])) . '.';
include __DIR__ . '/_report-toolbar.php';
?>

<?php if ($gsc['error']): ?>
<div class="alert report-alert">
    <?= admin_icon('alert', 'icon icon-sm') ?>
    <?= $gsc['stale'] ? 'Showing the last numbers that loaded — Google could not be reached just now.' : 'Search Console could not be loaded.' ?>
    <span class="report-alert-detail"><?= e($gsc['error']) ?></span>
</div>
<?php endif; ?>

<?php if (!$data): ?>
    <?php $setupProduct = 'search'; include __DIR__ . '/_report-setup.php'; ?>
<?php else:
$t = $data['totals'];
$p = $data['previous'];
$daily = $data['daily'];
$dates = array_column($daily, 'date');
?>

<section class="stats">
    <?= stat_tile([
        'label' => 'Clicks',
        'value' => num_compact($t['clicks']),
        'hint' => 'Visits from Google search',
        'delta' => report_delta($t['clicks'], $p['clicks']),
        'spark' => array_column($daily, 'clicks'),
    ]) ?>
    <?= stat_tile([
        'label' => 'Impressions',
        'value' => num_compact($t['impressions']),
        'hint' => 'Times you appeared in results',
        'delta' => report_delta($t['impressions'], $p['impressions']),
        'spark' => array_column($daily, 'impressions'),
        'spark_color' => CHART_SERIES_COLORS[1],
    ]) ?>
    <?= stat_tile([
        'label' => 'Average CTR',
        'value' => num_percent($t['ctr']),
        'hint' => 'Clicks per impression',
        'delta' => report_delta($t['ctr'], $p['ctr']),
    ]) ?>
    <?= stat_tile([
        'label' => 'Average position',
        'value' => number_format($t['position'], 1),
        'hint' => 'Lower is better',
        'delta' => report_delta($t['position'], $p['position']),
        'good' => 'down',
    ]) ?>
</section>

<section class="grid-2 equal report-grid">
    <div class="card chart-card">
        <div class="card-head"><h3>Clicks</h3><p class="muted">Visits from search</p></div>
        <div class="chart-body">
            <?= chart_timeseries([
                'id' => 'gsc-clicks',
                'title' => 'Clicks from Google search per day',
                'labels' => $dates,
                'series' => [['name' => 'Clicks', 'values' => array_column($daily, 'clicks'), 'color' => CHART_SERIES_COLORS[0]]],
                'width' => 560,
                'height' => 260,
                'pad_left' => 48,
            ]) ?>
        </div>
    </div>
    <div class="card chart-card">
        <div class="card-head"><h3>Impressions</h3><p class="muted">Times a page was shown</p></div>
        <div class="chart-body">
            <?= chart_timeseries([
                'id' => 'gsc-impressions',
                'title' => 'Search impressions per day',
                'labels' => $dates,
                'series' => [['name' => 'Impressions', 'values' => array_column($daily, 'impressions'), 'color' => CHART_SERIES_COLORS[1]]],
                'width' => 560,
                'height' => 260,
                'pad_left' => 48,
            ]) ?>
        </div>
    </div>
</section>

<section class="grid-2 equal report-grid">
    <div class="card chart-card">
        <div class="card-head"><h3>Click-through rate</h3><p class="muted">Share of impressions that became clicks</p></div>
        <div class="chart-body">
            <?= chart_timeseries([
                'id' => 'gsc-ctr',
                'title' => 'Click-through rate per day',
                'labels' => $dates,
                'series' => [['name' => 'CTR', 'values' => array_column($daily, 'ctr'), 'color' => CHART_SERIES_COLORS[2]]],
                'format' => 'percent',
                'width' => 560,
                'height' => 260,
                'pad_left' => 52,
            ]) ?>
        </div>
    </div>
    <div class="card chart-card">
        <div class="card-head"><h3>Average position</h3><p class="muted">Rank in results — the axis runs 1 at the top</p></div>
        <div class="chart-body">
            <?= chart_timeseries([
                'id' => 'gsc-position',
                'title' => 'Average position in search results per day',
                'labels' => $dates,
                'series' => [['name' => 'Position', 'values' => array_column($daily, 'position'), 'color' => CHART_SERIES_COLORS[3]]],
                'format' => 'position',
                'invert' => true,
                'width' => 560,
                'height' => 260,
                'pad_left' => 48,
            ]) ?>
        </div>
    </div>
</section>

<section class="card report-table-card">
    <div class="card-head">
        <h3>Search queries</h3>
        <p class="muted">What people typed to find you</p>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Query</th><th class="num">Clicks</th><th class="num">Impressions</th><th class="num hide-sm">CTR</th><th class="num hide-sm">Position</th></tr></thead>
            <tbody>
<?php if (!$data['queries']): ?>
                <tr><td colspan="5" class="muted">No search queries in this period.</td></tr>
<?php endif; ?>
<?php $maxClicks = max(1, max(array_column($data['queries'], 'clicks') ?: [1])); ?>
<?php foreach ($data['queries'] as $row): ?>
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

<section class="card report-table-card">
    <div class="card-head">
        <h3>Pages in search</h3>
        <p class="muted">Which pages Google sends traffic to</p>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Page</th><th class="num">Clicks</th><th class="num">Impressions</th><th class="num hide-sm">CTR</th><th class="num hide-sm">Position</th></tr></thead>
            <tbody>
<?php if (!$data['pages']): ?>
                <tr><td colspan="5" class="muted">No pages had impressions in this period.</td></tr>
<?php endif; ?>
<?php foreach ($data['pages'] as $row): ?>
                <tr>
                    <td class="mono-cell"><a href="<?= e($row['label']) ?>" target="_blank" rel="noopener"><?= e(report_short_url($row['label'])) ?></a></td>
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

<section class="grid-2 equal report-grid">
    <div class="card">
        <div class="card-head"><h3>Countries</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_map(fn($r) => [
                'label' => country_name($r['label']),
                'value' => $r['clicks'],
                'display' => num_compact($r['clicks']) . ' clicks',
                'sub' => num_compact($r['impressions']) . ' impressions · ' . num_percent($r['ctr']) . ' CTR',
            ], $data['countries'])) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Devices</h3></div>
        <div class="card-body">
            <?= chart_bar_list(array_map(fn($r) => [
                'label' => ucfirst(strtolower($r['label'])),
                'value' => $r['clicks'],
                'display' => num_compact($r['clicks']) . ' clicks',
                'sub' => num_compact($r['impressions']) . ' impressions · ' . num_percent($r['ctr']) . ' CTR',
            ], $data['devices'])) ?>
        </div>
    </div>
</section>

<p class="report-foot">
    <?= e(report_freshness($gsc)) ?> · Data from Search Console property <?= e(gsc_site_url()) ?>.
    <a class="link" href="https://search.google.com/search-console" target="_blank" rel="noopener">Open Search Console <?= admin_icon('external', 'icon icon-sm') ?></a>
</p>
<?php endif; ?>
