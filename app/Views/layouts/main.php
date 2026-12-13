<?php
/** @var string $content */
use App\Core\Session;
use App\Services\AuthService;

$admin = (new AuthService())->currentAdmin();
$path = current_path();
$inAdmin = $admin !== null && str_starts_with($path, '/admin') && $path !== '/admin/login';
$flash = Session::takeFlash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Faculty Directory') ?> · Faculty Directory</title>
  <meta name="description" content="Find faculty members across several universities by name, department, course, expertise or interest.">
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<?php require BASE_PATH . '/app/Views/partials/topbar.php'; ?>

<?php if ($inAdmin): ?>
  <div class="admin-shell">
    <?php require BASE_PATH . '/app/Views/partials/sidebar.php'; ?>
    <main class="admin-main" id="main">
      <?php require BASE_PATH . '/app/Views/partials/flash.php'; ?>
      <?= $content ?>
    </main>
  </div>
<?php else: ?>
  <main id="main">
    <?php if ($flash): ?>
      <div class="container pt-4"><?php require BASE_PATH . '/app/Views/partials/flash.php'; ?></div>
    <?php endif; ?>
    <?= $content ?>
  </main>
  <footer class="site-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
      <span>Online Faculty Staff Directory for Multiple Universities</span>
      <span>Software Engineering 1 · Phase 2</span>
    </div>
  </footer>
<?php endif; ?>

<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
