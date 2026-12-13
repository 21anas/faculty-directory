<?php
/**
 * @var int|null $id  @var array $data  @var array<string,string> $errors
 * @var list<\App\Models\Department> $departments  @var list<\App\Models\Course> $courses
 * @var list<\App\Models\Label> $expertise  @var list<\App\Models\Label> $interests
 */
$v = static fn (string $k) => $data[$k] ?? '';
$err = static fn (string $k) => isset($errors[$k]) ? 'is-invalid' : '';
$msg = static fn (string $k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block" data-testid="error-' . $k . '">' . e($errors[$k]) . '</div>' : '';
$has = static fn (string $k, int $id) => in_array($id, $data[$k] ?? [], true) ? 'checked' : '';
$action = $id ? url('admin/faculty/edit', ['id' => $id]) : url('admin/faculty/create');
?>
<div class="page-head">
  <div>
    <a href="<?= url('admin/faculty') ?>" class="small text-2 text-decoration-none"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Faculty records</a>
    <h1 class="mt-2"><?= e($title) ?></h1>
  </div>
</div>

<?php if ($errors): ?>
  <div class="notice notice-danger mb-4" role="alert" data-testid="form-errors">
    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
    <div>Nothing was saved. Fix the <?= count($errors) === 1 ? 'field' : count($errors) . ' fields' ?> marked below and save again.</div>
  </div>
<?php endif; ?>

<form method="post" action="<?= $action ?>" class="panel" novalidate data-testid="faculty-form">
  <?= csrf_field() ?>
  <div class="form-section">
    <h2>Details</h2>
    <p>Name, title, contact and short biography shown on the public profile.</p>
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label" for="name">Full name <span class="text-danger">*</span></label>
        <input class="form-control <?= $err('name') ?>" id="name" name="name" value="<?= e($v('name')) ?>" maxlength="150" required data-testid="field-name">
        <?= $msg('name') ?>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="title">Title</label>
        <input class="form-control <?= $err('title') ?>" id="title" name="title" value="<?= e($v('title')) ?>" maxlength="80" list="title-options" data-testid="field-title">
        <datalist id="title-options"><option>Professor</option><option>Associate Professor</option><option>Assistant Professor</option><option>Lecturer</option><option>Teaching Assistant</option></datalist>
        <?= $msg('title') ?>
      </div>
      <div class="col-md-8">
        <label class="form-label" for="email">Email</label>
        <input class="form-control <?= $err('email') ?>" id="email" name="email" type="email" value="<?= e($v('email')) ?>" maxlength="150" data-testid="field-email">
        <?= $msg('email') ?>
      </div>
      <div class="col-12">
        <label class="form-label" for="biography">Biography</label>
        <textarea class="form-control <?= $err('biography') ?>" id="biography" name="biography" maxlength="2000" data-testid="field-biography"><?= e($v('biography')) ?></textarea>
        <div class="form-text">Up to 2,000 characters.</div>
        <?= $msg('biography') ?>
      </div>
    </div>
  </div>

  <div class="form-section">
    <h2>Department and courses</h2>
    <p>Courses must belong to the same university as the department.</p>
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label" for="department_id">Department <span class="text-danger">*</span></label>
        <select class="form-select <?= $err('department_id') ?>" id="department_id" name="department_id" required data-testid="field-department">
          <option value="">Choose a department</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= $d->departmentId ?>" data-university="<?= $d->universityId ?>" <?= (int) $v('department_id') === $d->departmentId ? 'selected' : '' ?>><?= e($d->universityName) ?> · <?= e($d->name) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $msg('department_id') ?>
      </div>
      <div class="col-12">
        <span class="form-label d-block" id="courses-label">Courses taught</span>
        <div class="check-list <?= $err('courses') ?>" role="group" aria-labelledby="courses-label" data-course-list data-testid="field-courses">
          <?php foreach ($courses as $c): ?>
            <div class="form-check" data-university="<?= $c->universityId ?>">
              <input class="form-check-input" type="checkbox" name="courses[]" value="<?= $c->courseId ?>" id="course-<?= $c->courseId ?>" <?= $has('courses', $c->courseId) ?>>
              <label class="form-check-label" for="course-<?= $c->courseId ?>"><span class="mono text-2 me-2"><?= e($c->courseCode) ?></span><?= e($c->name) ?> <span class="meta">· <?= e(initials($c->universityName)) ?></span></label>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="form-text" data-course-hint>Choose a department to see its university's courses.</div>
        <?= $msg('courses') ?>
      </div>
    </div>
  </div>

  <div class="form-section">
    <h2>Expertise and interests</h2>
    <p>Visitors can filter the directory by these labels.</p>
    <div class="row g-3">
      <div class="col-md-6">
        <span class="form-label d-block" id="expertise-label">Areas of expertise</span>
        <div class="check-list <?= $err('expertise') ?>" role="group" aria-labelledby="expertise-label" data-testid="field-expertise">
          <?php foreach ($expertise as $l): ?>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="expertise[]" value="<?= $l->id ?>" id="exp-<?= $l->id ?>" <?= $has('expertise', $l->id) ?>><label class="form-check-label" for="exp-<?= $l->id ?>"><?= e($l->name) ?></label></div>
          <?php endforeach; ?>
        </div>
        <?= $msg('expertise') ?>
      </div>
      <div class="col-md-6">
        <span class="form-label d-block" id="interest-label">Professional interests</span>
        <div class="check-list <?= $err('interests') ?>" role="group" aria-labelledby="interest-label" data-testid="field-interests">
          <?php foreach ($interests as $l): ?>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="interests[]" value="<?= $l->id ?>" id="int-<?= $l->id ?>" <?= $has('interests', $l->id) ?>><label class="form-check-label" for="int-<?= $l->id ?>"><?= e($l->name) ?></label></div>
          <?php endforeach; ?>
        </div>
        <?= $msg('interests') ?>
      </div>
    </div>
  </div>

  <div class="form-section">
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" role="switch" id="published" name="published" value="1" <?= !empty($data['published']) ? 'checked' : '' ?> data-testid="field-published">
      <label class="form-check-label" for="published">Published: show this profile in the public directory</label>
    </div>
  </div>

  <div class="form-actions">
    <a href="<?= url('admin/faculty') ?>" class="btn btn-quiet">Cancel</a>
    <button type="submit" class="btn btn-primary" data-testid="save-faculty"><?= $id ? 'Save changes' : 'Add faculty member' ?></button>
  </div>
</form>
