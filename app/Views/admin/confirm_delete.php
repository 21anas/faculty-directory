<?php /** @var string $what  @var string $details  @var string $action  @var string $cancel */ ?>
<div class="page-head"><div><h1><?= e($title) ?></h1></div></div>
<div class="panel" style="max-width: 640px" data-testid="confirm-delete">
  <div class="panel-pad">
    <div class="notice notice-danger mb-3"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
      <div>Delete <strong class="fw-medium"><?= e($what) ?></strong>? This cannot be undone.</div>
    </div>
    <p class="text-2 mb-0"><?= e($details) ?></p>
  </div>
  <form method="post" action="<?= e($action) ?>" class="form-actions">
    <?= csrf_field() ?>
    <a href="<?= e($cancel) ?>" class="btn btn-quiet" data-testid="cancel-delete">Cancel</a>
    <button type="submit" class="btn btn-danger" data-testid="confirm-delete-btn">Delete</button>
  </form>
</div>
