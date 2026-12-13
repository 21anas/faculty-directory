<?php /** @var string $message */ $status = $status ?? 404; ?>
<div class="container py-5">
  <div class="empty-state mx-auto" style="max-width: 560px" data-testid="error-page">
    <i class="bi <?= $status === 404 ? 'bi-search' : ($status === 403 ? 'bi-shield-lock' : 'bi-exclamation-octagon') ?>" aria-hidden="true"></i>
    <h2><?= e($title) ?></h2>
    <p><?= e($message) ?></p>
    <a class="btn btn-quiet" href="<?= url('/') ?>">Back to the directory</a>
  </div>
</div>
