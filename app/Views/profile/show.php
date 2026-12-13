<?php /** @var \App\Models\Faculty $faculty */ $f = $faculty; ?>
<div class="container py-4 py-md-5">
  <nav aria-label="breadcrumb" class="mb-4">
    <a href="javascript:history.length > 1 ? history.back() : location.assign('<?= url('/') ?>')" class="text-2 text-decoration-none small" data-testid="back-link">
      <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to results
    </a>
  </nav>
  <div class="row g-4">
    <div class="col-lg-8">
      <article class="index-card" data-testid="profile">
        <div class="callno-row">
          <span class="callno"><?= e(call_number($f)) ?></span>
          <span class="callno d-none d-sm-inline"><?= e($f->universityName) ?></span>
        </div>
        <div class="card-head">
          <span class="avatar avatar-lg" aria-hidden="true"><?= e($f->initials()) ?></span>
          <div>
            <h1 data-testid="profile-name"><?= e($f->name) ?></h1>
            <div class="role"><?= e($f->title ?? 'Faculty member') ?> · <?= e($f->departmentName) ?></div>
          </div>
        </div>
        <div class="body">
          <div class="field-label">Biography</div>
          <p class="bio"><?= $f->biography ? nl2br(e($f->biography)) : '<span class="text-3">No biography yet.</span>' ?></p>
          <div class="row">
            <div class="col-sm-6">
              <dl>
                <dt>Department</dt><dd><?= e($f->departmentName) ?></dd>
                <dt>University</dt><dd><?= e($f->universityName) ?></dd>
              </dl>
            </div>
            <div class="col-sm-6">
              <dl>
                <dt>Title</dt><dd><?= e($f->title ?? '—') ?></dd>
                <dt>Email</dt>
                <dd><?php if ($f->email): ?><a href="mailto:<?= e($f->email) ?>" class="text-break"><?= e($f->email) ?></a><?php else: ?>—<?php endif; ?></dd>
              </dl>
            </div>
          </div>
        </div>
        <span class="hole" aria-hidden="true"></span>
      </article>
    </div>
    <div class="col-lg-4 d-flex flex-column gap-3">
      <section class="side-panel" data-testid="profile-courses">
        <h2>Courses taught</h2>
        <?php if ($f->courses): ?>
          <ul><?php foreach ($f->courses as $c): ?>
            <li><span><?= e($c->name) ?></span><span class="mono text-3"><?= e($c->courseCode) ?></span></li>
          <?php endforeach; ?></ul>
        <?php else: ?><p class="text-3 small mb-0">No courses listed.</p><?php endif; ?>
      </section>
      <section class="side-panel" data-testid="profile-expertise">
        <h2>Areas of expertise</h2>
        <?php if ($f->expertise): ?>
          <div class="d-flex flex-wrap gap-2"><?php foreach ($f->expertise as $x): ?>
            <a class="tag text-decoration-none" href="<?= url('/', ['expertise' => $x->id]) ?>"><?= e($x->name) ?></a>
          <?php endforeach; ?></div>
        <?php else: ?><p class="text-3 small mb-0">None listed.</p><?php endif; ?>
      </section>
      <section class="side-panel" data-testid="profile-interests">
        <h2>Professional interests</h2>
        <?php if ($f->interests): ?>
          <div class="d-flex flex-wrap gap-2"><?php foreach ($f->interests as $x): ?>
            <a class="tag text-decoration-none" href="<?= url('/', ['interest' => $x->id]) ?>"><?= e($x->name) ?></a>
          <?php endforeach; ?></div>
        <?php else: ?><p class="text-3 small mb-0">None listed.</p><?php endif; ?>
      </section>
    </div>
  </div>
</div>
