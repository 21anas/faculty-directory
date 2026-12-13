<?php /** @var int|null $id  @var array $fields  @var array $values  @var array $errors  @var string $base  @var array $names  @var array $extraQuery */
$action = url($base . ($id ? '/edit' : '/create'), $extraQuery + ($id ? ['id' => $id] : [])); ?>
<div class="page-head">
  <div>
    <a href="<?= url($base, $extraQuery) ?>" class="small text-2 text-decoration-none"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= e($names['plural']) ?></a>
    <h1 class="mt-2"><?= e(ucfirst($title)) ?></h1>
  </div>
</div>
<?php if ($errors): ?>
  <div class="notice notice-danger mb-4" role="alert" data-testid="form-errors"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div>Nothing was saved. Fix the marked fields and save again.</div></div>
<?php endif; ?>
<form method="post" action="<?= $action ?>" class="panel" style="max-width: 640px" novalidate>
  <?= csrf_field() ?>
  <div class="form-section">
    <?php foreach ($fields as $f): $n = $f['name']; $bad = isset($errors[$n]); ?>
      <div class="mb-3">
        <label class="form-label" for="<?= $n ?>"><?= e($f['label']) ?><?= !empty($f['required']) ? ' <span class="text-danger">*</span>' : '' ?></label>
        <?php if ($f['type'] === 'select'): ?>
          <select class="form-select <?= $bad ? 'is-invalid' : '' ?>" id="<?= $n ?>" name="<?= $n ?>" data-testid="field-<?= $n ?>">
            <option value="">Choose…</option>
            <?php foreach ($f['options'] as $value => $label): ?>
              <option value="<?= $value ?>" <?= (int) ($values[$n] ?? 0) === (int) $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input class="form-control <?= $bad ? 'is-invalid' : '' ?>" id="<?= $n ?>" name="<?= $n ?>" value="<?= e($values[$n] ?? '') ?>" maxlength="<?= (int) ($f['max'] ?? 150) ?>" data-testid="field-<?= $n ?>">
        <?php endif; ?>
        <?php if (!empty($f['hint'])): ?><div class="form-text"><?= e($f['hint']) ?></div><?php endif; ?>
        <?php if ($bad): ?><div class="invalid-feedback d-block" data-testid="error-<?= $n ?>"><?= e($errors[$n]) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="form-actions">
    <a href="<?= url($base, $extraQuery) ?>" class="btn btn-quiet">Cancel</a>
    <button type="submit" class="btn btn-primary" data-testid="save-item"><?= $id ? 'Save changes' : 'Add ' . e($names['singular']) ?></button>
  </div>
</form>
