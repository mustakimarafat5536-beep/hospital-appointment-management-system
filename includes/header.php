<?php
require_once __DIR__ . '/auth.php';
$u = current_user();
$flash = flash();
$current = basename($_SERVER['SCRIPT_NAME']);

if (!function_exists('nav_link')) {
    function nav_link(string $file, string $label, string $current): string {
        $aria = ($file === $current) ? ' aria-current="page"' : '';
        return '<a href="' . e($file) . '"' . $aria . '>' . e($label) . '</a>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'Hospital Appointments') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="index.php"><span class="mark" aria-hidden="true"></span>Hospital Appointments</a>
    <nav aria-label="Main">
      <?php if ($u): ?>
        <?= nav_link('dashboard.php', 'Home', $current) ?>
        <?php if ($u['role'] === 'patient'): ?>
          <?= nav_link('doctors.php', 'Find a doctor', $current) ?>
          <?= nav_link('my_appointments.php', 'My appointments', $current) ?>
          <?= nav_link('profile.php', 'Profile', $current) ?>
        <?php elseif ($u['role'] === 'doctor'): ?>
          <?= nav_link('doctor_schedule.php', 'My schedule', $current) ?>
        <?php elseif ($u['role'] === 'admin'): ?>
          <?= nav_link('admin.php', 'Admin', $current) ?>
        <?php endif; ?>
      <?php else: ?>
        <?= nav_link('login.php', 'Log in', $current) ?>
        <?= nav_link('register.php', 'Register', $current) ?>
      <?php endif; ?>
    </nav>
    <?php if ($u): ?>
      <div class="account">
        <span class="who"><?= e($u['name']) ?> <span class="pill"><?= e($u['role']) ?></span></span>
        <a class="logout" href="change_password.php">Change password</a>
        <a class="logout" href="logout.php">Log out</a>
      </div>
    <?php endif; ?>
  </div>
</header>
<main class="container" id="main">
<?php if ($flash): ?>
  <div class="alert <?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endif; ?>
