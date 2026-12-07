<?php /** @var array $bikeCounts $stats $series $top $recent $maintenance @var int $customers $admins $staffCount */
$pageTitle = 'Admin dashboard | Bike Rental';
$fleet   = max(1, array_sum($bikeCounts));
$util    = (int)round($bikeCounts['rented'] / $fleet * 100);
$avg     = $stats['completed'] > 0 ? $stats['revenue'] / $stats['completed'] : 0;
$rev30   = array_sum(array_column($series, 'total'));
$peak    = max(1.0, (float)max(array_column($series, 'total')));

// --- revenue chart geometry (inline SVG, no JS library) ---
$W = 640; $H = 220; $padL = 8; $padB = 26; $padT = 14; $n = count($series);
$slot = ($W - $padL) / $n; $bw = max(4, $slot * 0.62);
$plotH = $H - $padB - $padT;
?>
<div class="page-head">
    <div>
        <h1>Business overview</h1>
        <p class="lead">Revenue, fleet performance and team accounts for the whole operation.</p>
    </div>
    <div class="head-actions">
        <a class="btn" href="<?= e(url('user-form')) ?>"><?= icon('shield') ?> Add user</a>
        <a class="btn" href="<?= e(url('bike-form')) ?>"><?= icon('bike') ?> Add bike</a>
        <a class="btn btn-primary" href="<?= e(url('rental-form')) ?>"><?= icon('plus') ?> New rental</a>
    </div>
</div>

<div class="kpi-grid kpi-3">
    <div class="kpi kpi-hero"><span class="kpi-icon"><?= icon('coins', 20) ?></span>
        <span class="kpi-label">Total revenue</span><span class="kpi-value"><?= e(money($stats['revenue'])) ?></span>
        <span class="kpi-foot"><?= (int)$stats['completed'] ?> completed rentals</span></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('trend', 20) ?></span>
        <span class="kpi-label">Last 30 days</span><span class="kpi-value"><?= e(money($rev30)) ?></span>
        <span class="kpi-foot">Avg <?= e(money($avg)) ?> per rental</span></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('bike', 20) ?></span>
        <span class="kpi-label">Fleet utilisation</span><span class="kpi-value"><?= $util ?>%</span>
        <span class="kpi-foot"><?= (int)$bikeCounts['rented'] ?> of <?= array_sum($bikeCounts) ?> bikes out now</span></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('receipt', 20) ?></span>
        <span class="kpi-label">Active rentals</span><span class="kpi-value"><?= (int)$stats['active'] ?></span>
        <span class="kpi-foot">in progress</span></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('users', 20) ?></span>
        <span class="kpi-label">Customers</span><span class="kpi-value"><?= (int)$customers ?></span>
        <span class="kpi-foot">registered</span></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('shield', 20) ?></span>
        <span class="kpi-label">Team accounts</span><span class="kpi-value"><?= (int)($admins + $staffCount) ?></span>
        <span class="kpi-foot"><?= (int)$admins ?> admin &middot; <?= (int)$staffCount ?> staff</span></div>
</div>

<div class="two-col wide-left">
    <section class="panel">
        <div class="panel-head"><h2>Revenue &middot; last 30 days</h2><span class="muted">Completed rentals, RWF</span></div>
        <?php if ($rev30 <= 0): ?>
            <p class="empty-inline">No completed rentals in the last 30 days.</p>
        <?php else: ?>
        <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Daily revenue for the last 30 days">
            <?php foreach ([0.25, 0.5, 0.75, 1] as $g): $y = $padT + $plotH * (1 - $g); ?>
                <line x1="<?= $padL ?>" x2="<?= $W ?>" y1="<?= round($y, 1) ?>" y2="<?= round($y, 1) ?>" class="grid"/>
            <?php endforeach; ?>
            <?php foreach ($series as $i => $d):
                $h = $d['total'] / $peak * $plotH; $x = $padL + $i * $slot + ($slot - $bw) / 2; $y = $padT + $plotH - $h; ?>
                <rect x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= round($bw, 1) ?>" height="<?= round(max($h, $d['total'] > 0 ? 2 : 0), 1) ?>" rx="3" class="bar<?= $d['total'] > 0 ? '' : ' bar-empty' ?>">
                    <title><?= e(date('d M', strtotime($d['date']))) ?>: <?= e(money($d['total'])) ?></title></rect>
                <?php if ($i % 5 === 0 || $i === $n - 1): ?>
                <text x="<?= round($x + $bw / 2, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle" class="axis"><?= e(date('d M', strtotime($d['date']))) ?></text>
                <?php endif; ?>
            <?php endforeach; ?>
        </svg>
        <p class="chart-note">Peak day: <strong><?= e(money($peak)) ?></strong></p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Fleet status</h2><a class="link-more" href="<?= e(url('bikes')) ?>">Manage</a></div>
        <div class="stack-bar" role="img" aria-label="Fleet status split">
            <?php foreach (['available' => 'seg-good', 'rented' => 'seg-info', 'maintenance' => 'seg-warn'] as $k => $cls):
                if ($bikeCounts[$k] > 0): ?>
                <span class="<?= $cls ?>" style="width:<?= round($bikeCounts[$k] / $fleet * 100, 2) ?>%" title="<?= e(ucfirst($k)) ?>: <?= (int)$bikeCounts[$k] ?>"></span>
            <?php endif; endforeach; ?>
        </div>
        <ul class="legend">
            <li><i class="dot seg-good"></i> Available <strong><?= (int)$bikeCounts['available'] ?></strong></li>
            <li><i class="dot seg-info"></i> Rented <strong><?= (int)$bikeCounts['rented'] ?></strong></li>
            <li><i class="dot seg-warn"></i> Maintenance <strong><?= (int)$bikeCounts['maintenance'] ?></strong></li>
        </ul>
        <?php if ($maintenance): ?>
            <h3 class="mini-h">Needs attention</h3>
            <ul class="bike-list compact">
                <?php foreach ($maintenance as $b): ?>
                <li><span class="bike-ico warn"><?= icon('wrench', 16) ?></span>
                    <span class="bike-info"><strong><?= e($b['code']) ?></strong><small><?= e($b['model']) ?></small></span>
                    <a class="btn btn-small" href="<?= e(url('bike-form', ['id' => $b['bike_id']])) ?>">Edit</a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="two-col wide-right">
    <section class="panel">
        <div class="panel-head"><h2>Top earning bikes</h2></div>
        <?php if (!$top): ?><p class="empty-inline">Earnings will appear after the first completed rental.</p><?php else: ?>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Bike</th><th>Trips</th><th class="right">Revenue</th></tr></thead><tbody>
            <?php foreach ($top as $t): ?>
                <tr><td><span class="strong"><?= e($t['code']) ?></span><span class="sub"><?= e($t['model']) ?></span></td>
                    <td><?= (int)$t['trips'] ?></td><td class="right"><?= e(money($t['revenue'])) ?></td></tr>
            <?php endforeach; ?></tbody></table></div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Recent activity</h2><a class="link-more" href="<?= e(url('rentals')) ?>">All rentals</a></div>
        <?php if (!$recent): ?><p class="empty-inline">No rentals yet.</p><?php else: ?>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Bike</th><th>Customer</th><th>Started</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><a class="strong" href="<?= e(url('rental-show', ['id' => $r['rental_id']])) ?>"><?= e($r['bike_code']) ?></a></td>
                    <td><?= e($r['customer_name']) ?></td>
                    <td><?= when($r['start_time']) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                </tr>
            <?php endforeach; ?></tbody></table></div>
        <?php endif; ?>
    </section>
</div>
