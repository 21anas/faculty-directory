<?php
/**
 * @var \App\Search\SearchCriteria $criteria
 * @var \App\Search\SearchResult|null $result
 * @var array<string,string> $errors
 * @var array $options
 */
$selected = static fn (?int $a, int $b): string => $a === $b ? 'selected' : '';
$nameOf = static function (array $list, ?int $id, callable $idOf, callable $labelOf): ?string {
    foreach ($list as $item) {
        if ($idOf($item) === $id) {
            return $labelOf($item);
        }
    }
    return null;
};
$active = array_filter([
    'q'          => $criteria->name !== '' ? '“' . $criteria->name . '”' : null,
    'university' => $nameOf($options['universities'], $criteria->universityId, fn ($u) => $u->universityId, fn ($u) => $u->name),
    'department' => $nameOf($options['departments'], $criteria->departmentId, fn ($d) => $d->departmentId, fn ($d) => $d->name),
    'course'     => $nameOf($options['courses'], $criteria->courseId, fn ($c) => $c->courseId, fn ($c) => $c->courseCode),
    'expertise'  => $nameOf($options['expertise'], $criteria->expertiseId, fn ($l) => $l->id, fn ($l) => $l->name),
    'interest'   => $nameOf($options['interests'], $criteria->interestId, fn ($l) => $l->id, fn ($l) => $l->name),
]);
$removeLink = static function (string $key) use ($criteria): string {
    $q = $criteria->toQuery(1);
    unset($q[$key]);
    return url('/', $q);
};
?>
<section class="search-hero">
  <div class="container">
    <h1>Find a faculty member</h1>
    <p>Search the published profiles of <?= count($options['universities']) ?> universities by name, or narrow the list by department, course, area of expertise or professional interest.</p>
    <form method="get" action="<?= url('/') ?>" role="search" id="search-form" novalidate>
      <div class="search-box">
        <div class="input-wrap">
          <i class="bi bi-search" aria-hidden="true"></i>
          <label for="q" class="visually-hidden">Faculty name</label>
          <input type="search" id="q" name="q" value="<?= e($criteria->name) ?>" maxlength="100"
                 class="form-control <?= isset($errors['q']) ? 'is-invalid' : '' ?>"
                 placeholder="Name, for example Hassan" autocomplete="off" data-testid="search-input"
                 <?= isset($errors['q']) ? 'aria-describedby="q-error" aria-invalid="true"' : '' ?>>
        </div>
        <button class="btn btn-primary" type="submit" data-testid="search-submit">Search</button>
      </div>
      <?php if (isset($errors['q'])): ?>
        <div class="invalid-feedback d-block mt-2" id="q-error" data-testid="error-q"><?= e($errors['q']) ?></div>
      <?php endif; ?>
      <!-- Filter fields live in the sidebar but submit with this form -->
    </form>
  </div>
</section>

<div class="container">
  <div class="row g-4">
    <div class="col-lg-3">
      <button class="btn btn-quiet w-100 d-lg-none mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#filters" aria-expanded="false" aria-controls="filters">
        <i class="bi bi-sliders me-2" aria-hidden="true"></i>Filters<?= $active ? ' (' . count($active) . ')' : '' ?>
      </button>
      <div class="filters collapse d-lg-block" id="filters">
        <h2>Filters</h2>
        <div class="mb-field">
          <label class="form-label" for="university">University</label>
          <select class="form-select <?= isset($errors['university']) ? 'is-invalid' : '' ?>" id="university" name="university" form="search-form" data-testid="filter-university" data-scope-parent>
            <option value="">All universities</option>
            <?php foreach ($options['universities'] as $u): ?>
              <option value="<?= $u->universityId ?>" <?= $selected($criteria->universityId, $u->universityId) ?>><?= e($u->name) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['university'])): ?><div class="invalid-feedback"><?= e($errors['university']) ?></div><?php endif; ?>
        </div>
        <div class="mb-field">
          <label class="form-label" for="department">Department</label>
          <select class="form-select <?= isset($errors['department']) ? 'is-invalid' : '' ?>" id="department" name="department" form="search-form" data-testid="filter-department" data-scoped
                  <?= isset($errors['department']) ? 'aria-describedby="department-error"' : '' ?>>
            <option value="">All departments</option>
            <?php foreach ($options['departments'] as $d): ?>
              <option value="<?= $d->departmentId ?>" data-university="<?= $d->universityId ?>" <?= $selected($criteria->departmentId, $d->departmentId) ?>><?= e($d->name) ?> · <?= e(initials($d->universityName)) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['department'])): ?><div class="invalid-feedback" id="department-error" data-testid="error-department"><?= e($errors['department']) ?></div><?php endif; ?>
        </div>
        <div class="mb-field">
          <label class="form-label" for="course">Course taught</label>
          <select class="form-select <?= isset($errors['course']) ? 'is-invalid' : '' ?>" id="course" name="course" form="search-form" data-testid="filter-course" data-scoped>
            <option value="">Any course</option>
            <?php foreach ($options['courses'] as $c): ?>
              <option value="<?= $c->courseId ?>" data-university="<?= $c->universityId ?>" <?= $selected($criteria->courseId, $c->courseId) ?>><?= e($c->courseCode) ?> · <?= e($c->name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-field">
          <label class="form-label" for="expertise">Area of expertise</label>
          <select class="form-select" id="expertise" name="expertise" form="search-form" data-testid="filter-expertise">
            <option value="">Any area</option>
            <?php foreach ($options['expertise'] as $l): ?>
              <option value="<?= $l->id ?>" <?= $selected($criteria->expertiseId, $l->id) ?>><?= e($l->name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-field">
          <label class="form-label" for="interest">Professional interest</label>
          <select class="form-select" id="interest" name="interest" form="search-form" data-testid="filter-interest">
            <option value="">Any interest</option>
            <?php foreach ($options['interests'] as $l): ?>
              <option value="<?= $l->id ?>" <?= $selected($criteria->interestId, $l->id) ?>><?= e($l->name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" form="search-form" class="btn btn-primary flex-fill" data-testid="apply-filters">Apply filters</button>
          <?php if (!$criteria->isEmpty()): ?>
            <a href="<?= url('/') ?>" class="btn btn-quiet" data-testid="clear-filters">Clear</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-9">
      <?php if ($errors): ?>
        <div class="notice notice-warning mb-4" role="alert" data-testid="search-guidance">
          <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
          <div><strong class="fw-medium">Please check your search.</strong> <?= e(implode(' ', $errors)) ?></div>
        </div>
      <?php elseif ($result !== null): ?>
        <div class="result-meta">
          <span data-testid="result-count" class="tnum">
            <?php if ($result->total > 0): ?>
              <?= $result->total ?> <?= $result->total === 1 ? 'faculty member' : 'faculty members' ?>
              <?php if ($result->pages() > 1): ?><span class="text-3">· page <?= $result->page ?> of <?= $result->pages() ?></span><?php endif; ?>
            <?php else: ?>
              No faculty members found
            <?php endif; ?>
          </span>
          <span class="text-3 d-none d-md-inline">Sorted by name</span>
        </div>
        <?php if ($active): ?>
          <div class="chips mb-4" aria-label="Active filters">
            <?php foreach ($active as $key => $label): ?>
              <span class="chip"><?= e($label) ?><a href="<?= $removeLink($key) ?>" aria-label="Remove <?= e($label) ?>"><i class="bi bi-x" aria-hidden="true"></i></a></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($result->total === 0): ?>
          <div class="empty-state" data-testid="no-results">
            <i class="bi bi-person-x" aria-hidden="true"></i>
            <h2>No published profiles match your search</h2>
            <p>Try fewer filters, check the spelling of the name, or choose “All universities”.</p>
            <a href="<?= url('/') ?>" class="btn btn-quiet">Show all faculty</a>
          </div>
        <?php else: ?>
          <div class="row g-3" data-testid="results">
            <?php foreach ($result->items as $f): ?>
              <div class="col-md-6">
                <a class="faculty-card" href="<?= url('faculty', ['id' => $f->facultyId]) ?>" data-testid="result-card">
                  <span class="avatar" aria-hidden="true"><?= e($f->initials()) ?></span>
                  <span class="d-block flex-fill min-w-0">
                    <span class="callno d-block mb-1"><?= e(call_number($f)) ?></span>
                    <h3><?= e($f->name) ?></h3>
                    <span class="role d-block"><?= e($f->title ?? 'Faculty member') ?> · <?= e($f->departmentName) ?></span>
                    <span class="where d-block"><i class="bi bi-bank me-1" aria-hidden="true"></i><?= e($f->universityName) ?></span>
                    <?php if ($f->expertise): ?>
                      <span class="tags">
                        <?php foreach (array_slice($f->expertise, 0, 3) as $x): ?><span class="tag"><?= e($x->name) ?></span><?php endforeach; ?>
                      </span>
                    <?php endif; ?>
                  </span>
                </a>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if ($result->pages() > 1): ?>
            <nav class="mt-4" aria-label="Result pages">
              <ul class="pagination justify-content-center">
                <li class="page-item <?= $result->page <= 1 ? 'disabled' : '' ?>">
                  <a class="page-link" href="<?= url('/', $criteria->toQuery($result->page - 1)) ?>" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php for ($p = 1; $p <= $result->pages(); $p++): ?>
                  <li class="page-item <?= $p === $result->page ? 'active' : '' ?>">
                    <a class="page-link tnum" href="<?= url('/', $criteria->toQuery($p)) ?>" <?= $p === $result->page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                  </li>
                <?php endfor; ?>
                <li class="page-item <?= $result->page >= $result->pages() ? 'disabled' : '' ?>">
                  <a class="page-link" href="<?= url('/', $criteria->toQuery($result->page + 1)) ?>" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
                </li>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
