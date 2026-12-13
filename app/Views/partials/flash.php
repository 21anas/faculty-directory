<?php
/** @var list<array{type:string,message:string}> $flash */
$icons = ['success' => 'bi-check-circle', 'danger' => 'bi-exclamation-circle', 'warning' => 'bi-exclamation-triangle', 'info' => 'bi-info-circle'];
foreach ($flash as $f): ?>
  <div class="notice notice-<?= e($f['type']) ?> mb-4" role="<?= $f['type'] === 'danger' ? 'alert' : 'status' ?>" data-testid="flash-<?= e($f['type']) ?>">
    <i class="bi <?= $icons[$f['type']] ?? 'bi-info-circle' ?>" aria-hidden="true"></i>
    <div><?= e($f['message']) ?></div>
  </div>
<?php endforeach; ?>
