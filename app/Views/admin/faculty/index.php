<?php /** @var list<\App\Models\Faculty> $records  @var string $q */ $hl = (int) ($_GET['highlight'] ?? 0); ?>
<div class="page-head">
  <div>
    <h1>Faculty records</h1>
    <p class="tnum"><?= count($records) ?> <?= $q !== '' ? 'matching' : 'in total' ?> · published and hidden</p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <form method="get" action="<?= url('admin/faculty') ?>" class="d-flex gap-2" role="search">
      <label for="admin-q" class="visually-hidden">Filter by name</label>
      <input class="form-control" id="admin-q" name="q" value="<?= e($q) ?>" placeholder="Filter by name" style="min-width: 200px">
      <button class="btn btn-quiet" type="submit">Filter</button>
    </form>
    <a class="btn btn-primary" href="<?= url('admin/faculty/create') ?>" data-testid="add-faculty"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add faculty member</a>
  </div>
</div>

<div class="panel">
  <?php if (!$records): ?>
    <div class="empty-state border-0"><i class="bi bi-person-vcard" aria-hidden="true"></i>
      <h2>No faculty records<?= $q !== '' ? ' match “' . e($q) . '”' : ' yet' ?></h2>
      <p>Add the first faculty member to start the directory.</p>
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-clean table-responsive-stack" data-testid="faculty-table">
      <thead><tr><th>Name</th><th>Title</th><th>Department</th><th>University</th><th>Status</th><th class="actions"><span class="visually-hidden">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($records as $f): ?>
        <tr class="<?= $f->facultyId === $hl ? 'highlight' : '' ?>" data-testid="faculty-row">
          <td data-label="Name"><?= e($f->name) ?></td>
          <td data-label="Title" class="text-2"><?= e($f->title ?? '—') ?></td>
          <td data-label="Department" class="text-2"><?= e($f->departmentName) ?></td>
          <td data-label="University" class="text-2"><?= e($f->universityName) ?></td>
          <td data-label="Status"><span class="status <?= $f->published ? 'on' : '' ?>"><?= $f->published ? 'Published' : 'Hidden' ?></span></td>
          <td class="actions">
            <?php if ($f->published): ?><a href="<?= url('faculty', ['id' => $f->facultyId]) ?>" class="me-3 text-2" target="_blank" rel="noopener">View</a><?php endif; ?>
            <a href="<?= url('admin/faculty/edit', ['id' => $f->facultyId]) ?>" class="me-3" data-testid="edit-link">Edit</a>
            <a href="<?= url('admin/faculty/delete', ['id' => $f->facultyId]) ?>" class="text-danger" data-testid="delete-link">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
