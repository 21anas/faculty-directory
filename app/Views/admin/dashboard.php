<?php /** @var array $stats  @var list<\App\Models\Faculty> $recent  @var array $admin */
$pct = $stats['faculty'] > 0 ? round($stats['published'] / $stats['faculty'] * 100) : 0; ?>
<div class="page-head">
  <div>
    <h1>Dashboard</h1>
    <p>Signed in as <?= e($admin['name']) ?></p>
  </div>
  <a class="btn btn-primary" href="<?= url('admin/faculty/create') ?>" data-testid="dashboard-add"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add faculty member</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6 col-xl-4">
    <div class="stat" data-testid="stat-published">
      <div class="label">Published profiles</div>
      <div class="value"><?= $stats['published'] ?> <span class="text-3 fs-6">of <?= $stats['faculty'] ?></span></div>
      <div class="progress-thin" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Share published"><span style="width: <?= $pct ?>%"></span></div>
      <div class="sub"><?= $pct ?>% visible to the public · <?= $stats['faculty'] - $stats['published'] ?> hidden</div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl-2"><div class="stat"><div class="label">Universities</div><div class="value"><?= $stats['universities'] ?></div></div></div>
  <div class="col-6 col-md-3 col-xl-2"><div class="stat"><div class="label">Departments</div><div class="value"><?= $stats['departments'] ?></div></div></div>
  <div class="col-6 col-md-6 col-xl-2"><div class="stat"><div class="label">Courses</div><div class="value"><?= $stats['courses'] ?></div></div></div>
  <div class="col-6 col-md-6 col-xl-2"><div class="stat"><div class="label">Labels</div><div class="value"><?= $stats['expertise'] + $stats['interests'] ?></div><div class="sub"><?= $stats['expertise'] ?> expertise · <?= $stats['interests'] ?> interests</div></div></div>
</div>

<div class="panel">
  <div class="d-flex justify-content-between align-items-center px-4 pt-4 pb-3">
    <h2 class="h5 mb-0" style="font-family: var(--sans); font-size: 15px; font-weight: 500">Recently changed records</h2>
    <a href="<?= url('admin/faculty') ?>" class="small">All faculty records</a>
  </div>
  <div class="table-responsive">
    <table class="table table-clean table-responsive-stack">
      <thead><tr><th>Name</th><th>Department</th><th>University</th><th>Status</th><th class="actions"><span class="visually-hidden">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($recent as $f): ?>
        <tr>
          <td data-label="Name"><?= e($f->name) ?></td>
          <td data-label="Department" class="text-2"><?= e($f->departmentName) ?></td>
          <td data-label="University" class="text-2"><?= e($f->universityName) ?></td>
          <td data-label="Status"><span class="status <?= $f->published ? 'on' : '' ?>"><?= $f->published ? 'Published' : 'Hidden' ?></span></td>
          <td class="actions"><a href="<?= url('admin/faculty/edit', ['id' => $f->facultyId]) ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
