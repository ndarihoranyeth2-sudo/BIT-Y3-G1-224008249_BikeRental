<?php /** @var string $content @var array $flash @var ?array $user */
$isAdmin = $user && ($user['role'] ?? '') === 'admin';
$bodyClass = !$user ? 'guest' : ($isAdmin ? 'app role-admin' : 'app role-staff');
$initial = $user ? strtoupper(substr((string)$user['username'], 0, 1)) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(\App\Support\Csrf::token()) ?>">
    <title><?= e($pageTitle ?? 'Online Bike Rental System') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<?php if ($user): ?>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= e(url('dashboard')) ?>">
            <span class="brand-mark"><?= icon('bike', 22) ?></span>
            <span class="brand-text">Bike Rental<small><?= $isAdmin ? 'Admin console' : 'Staff console' ?></small></span>
        </a>

        <nav class="side-nav" id="main-nav" aria-label="Main">
            <span class="nav-label">Overview</span>
            <a class="nav-link<?= nav_active('dashboard') ?>" href="<?= e(url('dashboard')) ?>"><?= icon('dashboard') ?> Dashboard</a>

            <span class="nav-label"><?= $isAdmin ? 'Operations' : 'Front desk' ?></span>
            <a class="nav-link<?= nav_active('rentals', 'rental-show', 'rental-form') ?>" href="<?= e(url('rentals')) ?>"><?= icon('receipt') ?> Rentals</a>
            <a class="nav-link<?= nav_active('bikes', 'bike-show', 'bike-form') ?>" href="<?= e(url('bikes')) ?>"><?= icon('bike') ?> Bikes</a>
            <a class="nav-link<?= nav_active('customers', 'customer-show', 'customer-form') ?>" href="<?= e(url('customers')) ?>"><?= icon('users') ?> Customers</a>

            <?php if ($isAdmin): ?>
                <span class="nav-label">Administration</span>
                <a class="nav-link<?= nav_active('users', 'user-form') ?>" href="<?= e(url('users')) ?>"><?= icon('shield') ?> Users &amp; roles</a>
            <?php endif; ?>
        </nav>

        <div class="side-foot">
            <div class="user-chip">
                <span class="avatar"><?= e($initial) ?></span>
                <span class="user-meta"><strong><?= e($user['username']) ?></strong><small><?= $isAdmin ? 'Administrator' : 'Staff member' ?></small></span>
            </div>
            <form method="post" action="<?= e(url('logout')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn-logout" title="Log out"><?= icon('logout') ?> Log out</button>
            </form>
        </div>
    </aside>
    <div class="backdrop" data-nav-close></div>

    <div class="main-col">
        <header class="topbar">
            <button class="nav-toggle" type="button" aria-label="Toggle menu" aria-controls="sidebar" aria-expanded="false"><?= icon('menu', 22) ?></button>
            <span class="topbar-title"><?= e(trim(explode('|', $pageTitle ?? 'Bike Rental')[0])) ?></span>
            <span class="topbar-right">
                <span class="role-pill role-pill-<?= $isAdmin ? 'admin' : 'staff' ?>"><?= $isAdmin ? 'Admin' : 'Staff' ?></span>
                <span class="today"><?= e(date('D, d M Y')) ?></span>
            </span>
        </header>

        <main class="content">
            <div id="toast-area" aria-live="polite">
                <?php foreach ($flash as $f): ?>
                    <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
                <?php endforeach; ?>
            </div>
            <?= $content ?>
        </main>

        <footer class="main-footer">&copy; <?= date('Y') ?> Online Bike Rental System &middot; BIT Y3 Web Programming project</footer>
    </div>
</div>
<?php else: ?>
<div class="auth-shell">
    <section class="auth-hero">
        <a class="brand" href="<?= e(url('login')) ?>">
            <span class="brand-mark"><?= icon('bike', 24) ?></span>
            <span class="brand-text">Bike Rental<small>Management system</small></span>
        </a>
        <div class="hero-copy">
            <h2>Run your fleet<br>without the paperwork.</h2>
            <p>Start rentals in seconds, track every bike and see exactly what is earning.</p>
            <ul class="hero-points">
                <li><?= icon('check', 16) ?> Live fleet availability</li>
                <li><?= icon('check', 16) ?> Automatic billing per started hour</li>
                <li><?= icon('check', 16) ?> Role-based admin and staff consoles</li>
            </ul>
        </div>
        <small class="hero-foot">&copy; <?= date('Y') ?> Online Bike Rental System</small>
    </section>
    <main class="auth-panel">
        <div id="toast-area" aria-live="polite">
            <?php foreach ($flash as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <?= $content ?>
    </main>
</div>
<?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
