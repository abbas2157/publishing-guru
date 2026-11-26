<?php
/**
 * Small server-rendered SVG chart kit for the admin reports.
 *
 * No charting library: every chart is plain SVG in the page, so it draws
 * instantly, prints, and still shows real numbers with JavaScript off. The hover
 * crosshair and tooltip are layered on by assets/js/charts.js, and every chart is
 * paired with a table in the view, so no value is reachable only by hovering.
 *
 * Marks follow one fixed spec: 2px lines, 10% area wash, 8px end markers with a
 * 2px surface ring, hairline solid gridlines, bars capped at 8px with a 4px
 * rounded data-end. Series colours are the fixed categorical order below —
 * assigned by slot, never cycled, never by rank.
 */

/** Categorical slots, validated for the admin's cream card surface (#f8f5f2). */
const CHART_SERIES_COLORS = ['#257de0', '#f47230', '#00b894', '#6a4ce2'];

/** Single hue used wherever bars encode magnitude rather than identity. */
const CHART_HUE = '#257de0';

/** Chart chrome. The surface colour is what the end-marker rings are drawn in. */
const CHART_SURFACE = '#f8f5f2';
const CHART_GRID = '#e2dcd4';
const CHART_AXIS = '#c9c0b5';

/**
 * A round-number axis maximum at or above $max, plus the tick step.
 *
 * $integer forces whole-number steps: counts have no "2.5 users" tick, and a
 * fractional step would render as a repeated label once the text is rounded.
 */
function chart_nice_scale(float $max, int $ticks = 4, bool $integer = false): array
{
    if ($max <= 0) {
        return $integer ? [(float) $ticks, 1.0] : [1.0, 1.0 / $ticks];
    }
    $rough = $max / $ticks;
    $magnitude = 10 ** floor(log10($rough));
    $normalised = $rough / $magnitude;
    $step = ($normalised <= 1 ? 1 : ($normalised <= 2 ? 2 : ($normalised <= 2.5 ? 2.5 : ($normalised <= 5 ? 5 : 10)))) * $magnitude;
    if ($integer) {
        $step = max(1.0, ceil($step));
    }
    return [$step * $ticks, $step];
}

/**
 * Axis tick text. $axisMax decides the number style for the whole axis — mixing
 * "5,000" and "10K" down one axis is exactly what the one-style-per-axis rule
 * is there to prevent.
 */
function chart_tick_label(float $value, string $format, ?float $axisMax = null): string
{
    if ($format === 'percent') {
        return rtrim(rtrim(number_format($value * 100, 1), '0'), '.') . '%';
    }
    if ($format === 'duration') {
        return num_duration($value);
    }
    if ($format === 'position') {
        return rtrim(rtrim(number_format($value, 1), '0'), '.');
    }
    return ($axisMax ?? $value) >= 10000 ? num_compact($value) : number_format($value);
}

/**
 * A line / area chart over a date axis.
 *
 * @param array $opts labels[], series[{name,values[],color?}], height, width,
 *                    format (number|percent|duration|position), invert (low is good, e.g. position)
 */
function chart_timeseries(array $opts): string
{
    $labels = $opts['labels'] ?? [];
    $series = $opts['series'] ?? [];
    $count = count($labels);
    if ($count === 0 || !$series) {
        return '<p class="viz-empty">No data for this period yet.</p>';
    }

    $w = (float) ($opts['width'] ?? 1000);
    $h = (float) ($opts['height'] ?? 300);
    $format = $opts['format'] ?? 'number';
    $invert = !empty($opts['invert']);
    $padL = (float) ($opts['pad_left'] ?? 56);
    $padR = 18.0;
    $padT = 16.0;
    $padB = 30.0;
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;

    $allValues = array_merge(...array_map(fn($s) => $s['values'], $series));
    $max = (float) (max($allValues) ?: 0);
    $axisMin = 0.0;

    // "Average position" counts down: 1 is best, so the axis runs the other way.
    if ($invert) {
        $axisMax = max(4.0, ceil(($max + 1) / 4) * 4);
        $step = $axisMax / 4;
    } else {
        [$axisMax, $step] = chart_nice_scale(max($max, 0.0), 4, $format === 'number');
    }
    $span = max($axisMax - $axisMin, 1e-9);

    $x = fn(int $i) => $padL + ($count > 1 ? $i / ($count - 1) * $plotW : $plotW / 2);
    $y = function (float $v) use ($padT, $plotH, $axisMin, $span, $invert) {
        $t = ($v - $axisMin) / $span;
        return $invert ? $padT + $t * $plotH : $padT + (1 - $t) * $plotH;
    };

    $id = 'viz' . substr(md5(json_encode([$labels, array_column($series, 'name'), $opts['id'] ?? ''])), 0, 8);
    $svg = [];

    // --- Gridlines and y-axis ticks (recessive, hairline, solid).
    for ($t = 0; $t <= 4; $t++) {
        $value = $axisMin + $step * $t;
        $gy = round($y($value), 2);
        $svg[] = '<line x1="' . $padL . '" y1="' . $gy . '" x2="' . ($w - $padR) . '" y2="' . $gy . '" stroke="' . ($t === 0 && !$invert ? CHART_AXIS : CHART_GRID) . '" stroke-width="1" vector-effect="non-scaling-stroke"/>';
        $svg[] = '<text x="' . ($padL - 10) . '" y="' . ($gy + 4) . '" text-anchor="end" class="viz-tick">' . e(chart_tick_label($value, $format, $axisMax)) . '</text>';
    }

    // --- X-axis ticks: about six dates, never crowded.
    $every = max(1, (int) ceil($count / 6));
    for ($i = 0; $i < $count; $i += $every) {
        $ts = strtotime((string) $labels[$i]);
        $text = $ts ? date($count > 120 ? 'M Y' : 'j M', $ts) : (string) $labels[$i];
        // Anchor the end ticks inward so the first and last dates aren't clipped.
        $tx = $x($i);
        $anchor = $tx <= $padL + 1 ? 'start' : ($tx >= $padL + $plotW - 1 ? 'end' : 'middle');
        $svg[] = '<text x="' . round($tx, 2) . '" y="' . ($h - 10) . '" text-anchor="' . $anchor . '" class="viz-tick">' . e($text) . '</text>';
    }

    // --- Marks.
    $single = count($series) === 1;
    foreach ($series as $index => $s) {
        $color = $s['color'] ?? CHART_SERIES_COLORS[$index % count(CHART_SERIES_COLORS)];
        $points = [];
        foreach ($s['values'] as $i => $v) {
            $points[] = round($x($i), 2) . ',' . round($y((float) $v), 2);
        }
        // No wash on an inverted axis: the fill would sit above the line and read
        // as if the shaded band were the measured quantity.
        if ($single && $count > 1 && !$invert) {
            $baseline = $padT + $plotH;
            $svg[] = '<polygon points="' . $padL . ',' . $baseline . ' ' . implode(' ', $points) . ' ' . ($padL + $plotW) . ',' . $baseline . '" fill="' . $color . '" fill-opacity="0.1"/>';
        }
        $svg[] = '<polyline points="' . implode(' ', $points) . '" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>';

        // End marker: >=8px, with a 2px surface ring so it stays legible where lines cross.
        $lastIndex = $count - 1;
        $lastValue = (float) ($s['values'][$lastIndex] ?? 0);
        $svg[] = '<circle cx="' . round($x($lastIndex), 2) . '" cy="' . round($y($lastValue), 2) . '" r="4.5" fill="' . $color . '" stroke="' . CHART_SURFACE . '" stroke-width="2"/>';
    }

    // --- Hover layer: a crosshair line and per-point hit targets, positioned by JS.
    $svg[] = '<line class="viz-crosshair" x1="0" y1="' . $padT . '" x2="0" y2="' . ($padT + $plotH) . '" stroke="' . CHART_AXIS . '" stroke-width="1" vector-effect="non-scaling-stroke" opacity="0"/>';
    $svg[] = '<g class="viz-dots"></g>';
    $svg[] = '<rect class="viz-hit" x="' . $padL . '" y="' . $padT . '" width="' . $plotW . '" height="' . $plotH . '" fill="transparent"/>';

    // Data for the tooltip. Values are also in the table beside every chart.
    $payload = [
        'labels' => array_map(fn($l) => ($ts = strtotime((string) $l)) ? date('D, j M Y', $ts) : (string) $l, $labels),
        'series' => array_map(fn($s, $i) => [
            'name' => $s['name'],
            'color' => $s['color'] ?? CHART_SERIES_COLORS[$i % count(CHART_SERIES_COLORS)],
            // Exact figures in the tooltip: 15,000 reads better there than "15K".
            'values' => array_map(fn($v) => chart_tick_label((float) $v, $format, 0.0), $s['values']),
            'points' => array_map(fn($v, $j) => [round($x($j), 2), round($y((float) $v), 2)], $s['values'], array_keys($s['values'])),
        ], $series, array_keys($series)),
        'geometry' => ['padLeft' => $padL, 'plotWidth' => $plotW, 'count' => $count, 'viewWidth' => $w],
    ];

    $legend = '';
    if (count($series) > 1) {
        $items = '';
        foreach ($series as $index => $s) {
            $color = $s['color'] ?? CHART_SERIES_COLORS[$index % count(CHART_SERIES_COLORS)];
            $items .= '<li><span class="viz-key" style="background:' . e($color) . '"></span>' . e($s['name']) . '</li>';
        }
        $legend = '<ul class="viz-legend">' . $items . '</ul>';
    }

    return '<figure class="viz" id="' . $id . '" data-viz="' . e(json_encode($payload, JSON_UNESCAPED_SLASHES)) . '">'
        . $legend
        . '<div class="viz-scroll">'
        . '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" class="viz-svg">'
        . '<title>' . e($opts['title'] ?? 'Trend over time') . '</title>'
        . implode('', $svg)
        . '</svg>'
        . '</div>'
        . '<div class="viz-tooltip" hidden></div>'
        . '</figure>';
}

/**
 * A ranked horizontal bar list — magnitude, so one hue throughout (colour here
 * would encode rank, which it must never do).
 *
 * @param array $rows  [['label' => string, 'value' => float, 'display' => string, 'sub' => string, 'href' => string], ...]
 */
function chart_bar_list(array $rows, array $opts = []): string
{
    if (!$rows) {
        return '<p class="viz-empty">No data for this period yet.</p>';
    }
    $max = max(array_map(fn($r) => (float) $r['value'], $rows)) ?: 1;
    $total = array_sum(array_map(fn($r) => (float) $r['value'], $rows));
    $showShare = !empty($opts['share']) && $total > 0;

    $html = '<ul class="viz-bars">';
    foreach ($rows as $row) {
        $value = (float) $row['value'];
        $name = e($row['label']);
        if (!empty($row['href'])) {
            $name = '<a href="' . e($row['href']) . '" target="_blank" rel="noopener">' . $name . '</a>';
        }
        $sub = $row['sub'] ?? ($showShare ? number_format($value / $total * 100, 1) . '% of total' : '');
        $html .= '<li>'
            . '<div class="viz-bar-top"><span class="viz-bar-name" title="' . e($row['label']) . '">' . $name . '</span>'
            . '<span class="viz-bar-value">' . e($row['display'] ?? num_compact($value)) . '</span></div>'
            . '<div class="viz-bar-track"><span class="viz-bar-fill" style="width:' . round(max($value, 0) / $max * 100, 2) . '%"></span></div>'
            . ($sub !== '' ? '<div class="viz-bar-sub">' . e($sub) . '</div>' : '')
            . '</li>';
    }
    return $html . '</ul>';
}

/** A 12-point sparkline for a stat tile: the trend, no axes, no labels. */
function chart_sparkline(array $values, string $color = CHART_HUE): string
{
    $values = array_values(array_map('floatval', $values));
    if (count($values) < 2) {
        return '';
    }
    // Keep the tile light: sample down to at most 24 points, always keeping the last.
    if (count($values) > 24) {
        $step = count($values) / 24;
        $sampled = [];
        for ($i = 0; $i < 24; $i++) {
            $sampled[] = $values[(int) floor($i * $step)];
        }
        $sampled[23] = end($values);
        $values = $sampled;
    }
    $w = 96.0;
    $h = 28.0;
    $max = max($values);
    $min = min($values);
    $span = max($max - $min, 1e-9);
    $points = [];
    foreach ($values as $i => $v) {
        $points[] = round($i / (count($values) - 1) * $w, 2) . ',' . round($h - 3 - ($v - $min) / $span * ($h - 6), 2);
    }
    return '<svg class="viz-spark" viewBox="0 0 ' . $w . ' ' . $h . '" width="' . $w . '" height="' . $h . '" aria-hidden="true" focusable="false">'
        . '<polyline points="' . implode(' ', $points) . '" fill="none" stroke="' . e($color) . '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>'
        . '</svg>';
}

/**
 * A stat tile: label, value, optional delta against the previous period, optional sparkline.
 *
 * @param array $opts label, value, hint, delta (from report_delta), spark[], good ('up'|'down'), icon
 */
function stat_tile(array $opts): string
{
    $delta = $opts['delta'] ?? null;
    $deltaHtml = '';
    if ($delta && $delta['pct'] !== null) {
        // "Up" is good for traffic but bad for average position, so the caller says which.
        $goodDirection = $opts['good'] ?? 'up';
        $tone = $delta['direction'] === 'flat' ? 'flat' : ($delta['direction'] === $goodDirection ? 'good' : 'bad');
        $arrow = $delta['direction'] === 'up' ? '↑' : ($delta['direction'] === 'down' ? '↓' : '→');
        $deltaHtml = '<span class="viz-delta viz-delta-' . $tone . '"><span aria-hidden="true">' . $arrow . '</span> ' . e($delta['label']) . '</span>';
    } elseif ($delta) {
        $deltaHtml = '<span class="viz-delta viz-delta-flat">' . e($delta['label']) . '</span>';
    }

    return '<div class="card stat-tile">'
        . '<div class="stat-tile-head">'
        . '<p class="stat-label">' . e($opts['label']) . '</p>'
        . (!empty($opts['icon']) ? '<span class="stat-tile-icon">' . admin_icon($opts['icon']) . '</span>' : '')
        . '</div>'
        . '<p class="stat-value">' . e($opts['value']) . '</p>'
        . '<div class="stat-tile-foot">'
        . $deltaHtml
        . '<span class="stat-hint">' . e($opts['hint'] ?? '') . '</span>'
        . '</div>'
        . (!empty($opts['spark']) ? '<div class="stat-tile-spark">' . chart_sparkline($opts['spark'], $opts['spark_color'] ?? CHART_HUE) . '</div>' : '')
        . '</div>';
}
