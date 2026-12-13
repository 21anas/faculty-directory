<?php
/** @var array|null $admin  @var string $path  @var bool $inAdmin */
$adminLinks = [
    ['admin', 'Dashboard', 'bi-grid'],
    ['admin/faculty', 'Faculty', 'bi-person-vcard'],
    ['admin/universities', 'Universities', 'bi-bank'],
    ['admin/departments', 'Departments', 'bi-diagram-3'],
    ['admin/courses', 'Courses', 'bi-journal-text'],
    ['admin/labels?kind=expertise', 'Areas of expertise', 'bi-lightbulb'],
    ['admin/labels?kind=interest', 'Professional interests', 'bi-bookmark'],
];
?>
<header class="topbar sticky-top">
  <nav class="navbar navbar-expand-lg">
    <div class="<?= $inAdmin ? 'container-fluid px-4' : 'container' ?>">
      <a class="brand" href="<?= url('/') ?>">
        <span class="brand-mark" aria-hidden="true">F</span>
        <span>Faculty Directory <small class="d-none d-sm-inline">· multiple universities</small></span>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#topnav" aria-controls="topnav" aria-expanded="false" aria-label="Open menu">
        <i class="bi bi-list fs-4"></i>
      </button>
      <div class="collapse navbar-collapse" id="topnav">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 py-2 py-lg-0">
          <li class="nav-item"><a class="nav-link <?= $path === '/' ? 'active' : '' ?>" href="<?= url('/') ?>">Directory</a></li>
          <?php if ($admin): ?>
            <?php foreach ($adminLinks as [$href, $label]): ?>
              <li class="nav-item d-lg-none"><a class="nav-link" href="<?= url($href) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
            <li class="nav-item d-none d-lg-block"><a class="nav-link <?= $inAdmin ? 'active' : '' ?>" href="<?= url('admin') ?>">Administration</a></li>
            <li class="nav-item">
              <form method="post" action="<?= url('admin/logout') ?>" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="nav-link border-0 bg-transparent" data-testid="logout">
                  Sign out <span class="text-3 d-none d-xl-inline">(<?= e($admin['username']) ?>)</span>
                </button>
              </form>
            </li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link <?= $path === '/admin/login' ? 'active' : '' ?>" href="<?= url('admin/login') ?>">Administrator sign-in</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>
</header>
