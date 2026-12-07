<?php /** @var array $errors @var array $old */ $pageTitle = 'Login | Bike Rental'; ?>
<section class="auth-card">
    <h1>Welcome back</h1>
    <p class="lead">Sign in to your admin or staff console.</p>
    <?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('login')) ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required autocomplete="username" autofocus
                   value="<?= old($old, 'username') ?>" class="form-control<?= err_class($errors, 'username') ?>">
            <?= field_error($errors, 'username') ?>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="form-control<?= err_class($errors, 'password') ?>">
            <?= field_error($errors, 'password') ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Log in</button>
    </form>
    <p class="auth-alt">New to the team? <a href="<?= e(url('register')) ?>">Create a staff account</a></p>
</section>
