<?php /** @var array $columns  @var array $rows  @var string $base  @var array $names  @var array $extraQuery */ $hl = (int) ($_GET['highlight'] ?? 0); ?>
<div class="page-head">
  <div>
    <h1><?= e($names['plural']) ?></h1>
    <p class="tnum"><?= count($rows) ?> in total</p>
  </div>
  <a class="btn btn-primary" href="<?= url($base . '/create', $extraQuery) ?>" data-testid="add-item"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add <?= e($names['singular']) ?></a>
</div>
<div class="panel">
  <?php if (!$rows): ?>
    <div class="empty-state border-0"><i class="bi bi-inbox" aria-hidden="true"></i><h2>Nothing here yet</h2><p>Add the first <?= e($names['singular']) ?>.</p></div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-clean table-responsive-stack" data-testid="catalog-table">
      <thead><tr>
        <?php foreach ($columns as $key => $label): ?>
          <th class="<?= in_array($key, ['departments', 'courses', 'faculty'], true) ? 'num' : '' ?>"><?= e($label) ?></th>
        <?php endforeach; ?>
        <th class="actions"><span class="visually-hidden">Actions</span></th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= (int) $r['id'] === $hl ? 'highlight' : '' ?>" data-testid="catalog-row">
          <?php foreach ($columns as $key => $label): ?>
            <?php $isNum = in_array($key, ['departments', 'courses', 'faculty'], true); ?>
            <td data-label="<?= e($label) ?>" class="<?= $isNum ? 'num' : ($key === 'course_code' ? 'mono' : '') ?>"><?= e($r[$key]) ?></td>
          <?php endforeach; ?>
          <td class="actions">
            <a href="<?= url($base . '/edit', $extraQuery + ['id' => $r['id']]) ?>" class="me-3">Edit</a>
            <?php if ($r['in_use']): ?>
              <span class="text-3 small" title="Still linked to other records, so it cannot be deleted">In use</span>
            <?php else: ?>
              <a href="<?= url($base . '/delete', $extraQuery + ['id' => $r['id']]) ?>" class="text-danger">Delete</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
