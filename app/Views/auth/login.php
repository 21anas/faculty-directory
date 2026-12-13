<?php /** @var string $username  @var string|null $error */ ?>
<div class="auth-wrap">
  <div class="auth-card">
    <h1>Administrator sign-in</h1>
    <p class="text-2 mb-4">Sign in to add, update or delete faculty records.</p>
    <?php if ($error): ?>
      <div class="notice notice-danger mb-3" role="alert" data-testid="login-error">
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i><div><?= e($error) ?></div>
      </div>
    <?php endif; ?>
    <form method="post" action="<?= url('admin/login') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="username">Username</label>
        <input class="form-control" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required data-testid="login-username">
      </div>
      <div class="mb-4">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required data-testid="login-password">
      </div>
      <button class="btn btn-primary w-100" type="submit" data-testid="login-submit">Sign in</button>
    </form>
  </div>
</div>
