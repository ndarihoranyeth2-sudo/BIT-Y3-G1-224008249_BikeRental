<?php /** @var array $bikeCounts $active $ready $today */
$pageTitle = 'Staff dashboard | Bike Rental';
$name = \App\Support\Auth::user()['username'];
$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<div class="page-head">
    <div>
        <h1><?= e($greet) ?>, <?= e($name) ?></h1>
        <p class="lead">Your front desk at a glance: who is out, what is due back and what is ready to go.</p>
    </div>
    <a class="btn btn-primary btn-lg" href="<?= e(url('rental-form')) ?>"><?= icon('plus') ?> New rental</a>
</div>

<div class="kpi-grid kpi-4">
    <div class="kpi kpi-good"><span class="kpi-icon"><?= icon('check', 20) ?></span>
        <span class="kpi-value"><?= (int)$bikeCounts['available'] ?></span><span class="kpi-label">Ready to rent</span></div>
    <div class="kpi kpi-info"><span class="kpi-icon"><?= icon('bike', 20) ?></span>
        <span class="kpi-value"><?= count($active) ?></span><span class="kpi-label">Out on rental</span></div>
    <div class="kpi kpi-warn"><span class="kpi-icon"><?= icon('wrench', 20) ?></span>
        <span class="kpi-value"><?= (int)$bikeCounts['maintenance'] ?></span><span class="kpi-label">In maintenance</span></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('clock', 20) ?></span>
        <span class="kpi-value"><?= (int)$today['started'] ?><small> / <?= (int)$today['returned'] ?></small></span>
        <span class="kpi-label">Started / returned today</span></div>
</div>

<div class="quick-actions">
    <a class="quick" href="<?= e(url('rental-form')) ?>"><?= icon('receipt', 20) ?><span><strong>Start a rental</strong><small>Pick a bike and customer</small></span></a>
    <a class="quick" href="<?= e(url('customer-form')) ?>"><?= icon('user', 20) ?><span><strong>Register customer</strong><small>Add a walk-in</small></span></a>
    <a class="quick" href="<?= e(url('bikes', ['status' => 'available'])) ?>"><?= icon('search', 20) ?><span><strong>Find a bike</strong><small>Search the fleet</small></span></a>
</div>

<div class="two-col staff-split">
    <section class="panel">
        <div class="panel-head"><h2>Currently out <span class="count"><?= count($active) ?></span></h2>
            <a class="link-more" href="<?= e(url('rentals', ['status' => 'active'])) ?>">All active</a></div>
        <?php if (!$active): ?>
            <p class="empty-inline">No bikes are out right now. Start a rental to see it here.</p>
        <?php else: ?>
        <div class="table-wrap"><table class="data-table">
            <thead><tr><th>Bike</th><th>Customer</th><th>Out for</th><th>Cost so far</th><th class="right">Action</th></tr></thead>
            <tbody>
            <?php foreach ($active as $r):
                $secs = time() - strtotime($r['start_time']);
                $est  = \App\Models\Rental::cost($r['start_time'], date('Y-m-d H:i:s'), (float)$r['hourly_rate']);
                $long = $secs > 4 * 3600; ?>
                <tr>
                    <td><a class="strong" href="<?= e(url('rental-show', ['id' => $r['rental_id']])) ?>"><?= e($r['bike_code']) ?></a>
                        <span class="sub"><?= e($r['bike_model']) ?></span></td>
                    <td><?= e($r['customer_name']) ?><span class="sub"><?= e($r['customer_phone']) ?></span></td>
                    <td><span class="pill <?= $long ? 'pill-warn' : 'pill-soft' ?>" title="Started <?= e($r['start_time']) ?>"><?= e(duration_label($secs)) ?></span></td>
                    <td><?= e(money($est)) ?><span class="sub">so far</span></td>
                    <td class="right"><?= post_button('rental-return', (int)$r['rental_id'], 'Return', 'btn btn-small btn-primary', 'Return ' . $r['bike_code'] . ' now and calculate the cost?') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Ready to rent <span class="count"><?= count($ready) ?></span></h2>
            <a class="link-more" href="<?= e(url('bikes', ['status' => 'available'])) ?>">Fleet</a></div>
        <?php if (!$ready): ?>
            <p class="empty-inline">Every bike is out or in maintenance.</p>
        <?php else: ?>
        <ul class="bike-list">
            <?php foreach (array_slice($ready, 0, 7) as $b): ?>
            <li>
                <span class="bike-ico"><?= icon('bike', 18) ?></span>
                <span class="bike-info"><strong><?= e($b['code']) ?></strong><small><?= e($b['model']) ?> &middot; <?= e(money($b['hourly_rate'])) ?>/h</small></span>
                <a class="btn btn-small" href="<?= e(url('rental-form', ['bike_id' => $b['bike_id']])) ?>">Rent</a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php if (count($ready) > 7): ?><p class="muted more-note">+ <?= count($ready) - 7 ?> more in the fleet list</p><?php endif; ?>
        <?php endif; ?>
    </section>
</div>
