<?php
/**
 * The one filter row that scopes every chart, stat and table below it.
 * Expects $range (from report_range()) and $toolbarBase (the path to link back to).
 */
$toolbarBase ??= '/admin';
$toolbarNote ??= '';
?>
<div class="report-toolbar">
    <div class="range-picker" role="group" aria-label="Reporting period">
<?php foreach (REPORT_RANGES as $key => $label): ?>
<?php // PHP stores '7', '28', ... as integer keys, so compare as strings.
    $active = (string) $key === $range['key']; ?>
        <a href="<?= url($toolbarBase) ?>?range=<?= e($key) ?>" class="range-option<?= $active ? ' is-active' : '' ?>"<?= $active ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
    </div>
<?php if ($toolbarNote !== ''): ?>
    <p class="report-note"><?= e($toolbarNote) ?></p>
<?php endif; ?>
    <a href="<?= url($toolbarBase) ?>?range=<?= e($range['key']) ?>&amp;refresh=1" class="btn btn-ghost btn-sm report-refresh"><?= admin_icon('reset', 'icon icon-sm') ?> Refresh</a>
</div>
