<?php
/** @var string $path */
$kind = $_GET['kind'] ?? '';
$items = [
    'Overview' => [
        ['admin', 'Dashboard', 'bi-grid', $path === '/admin'],
    ],
    'Directory records' => [
        ['admin/faculty', 'Faculty', 'bi-person-vcard', str_starts_with($path, '/admin/faculty')],
    ],
    'University structure' => [
        ['admin/universities', 'Universities', 'bi-bank', str_starts_with($path, '/admin/universities')],
        ['admin/departments', 'Departments', 'bi-diagram-3', str_starts_with($path, '/admin/departments')],
        ['admin/courses', 'Courses', 'bi-journal-text', str_starts_with($path, '/admin/courses')],
    ],
    'Labels' => [
        ['admin/labels?kind=expertise', 'Areas of expertise', 'bi-lightbulb', str_starts_with($path, '/admin/labels') && $kind !== 'interest'],
        ['admin/labels?kind=interest', 'Professional interests', 'bi-bookmark', str_starts_with($path, '/admin/labels') && $kind === 'interest'],
    ],
];
?>
<aside class="sidebar" aria-label="Administration">
  <?php foreach ($items as $section => $links): ?>
    <div class="section-label"><?= e($section) ?></div>
    <?php foreach ($links as [$href, $label, $icon, $active]): ?>
      <a href="<?= url($href) ?>" class="<?= $active ? 'active' : '' ?>" <?= $active ? 'aria-current="page"' : '' ?>>
        <i class="bi <?= $icon ?>" aria-hidden="true"></i><?= e($label) ?>
      </a>
    <?php endforeach; ?>
  <?php endforeach; ?>
</aside>
