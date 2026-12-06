<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
$user = require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $row = get_user($user['id']);

    if (!$row || !password_verify($current, $row['password_hash'])) { $errors[] = 'Your current password is incorrect.'; }
    if (strlen($new) < 8) { $errors[] = 'The new password must be at least 8 characters.'; }
    if ($new !== $confirm) { $errors[] = 'The new passwords do not match.'; }

    if (!$errors) {
        change_password($user['id'], $new);
        audit($user, 'password_changed', '');
        flash('Password changed.', 'success');
        redirect('dashboard.php');
    }
}
$page_title = 'Change password';
include 'includes/header.php';
?>
<div class="card narrow">
  <h1>Change password</h1>
  <?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Current password</label><input type="password" name="current" required>
    <label>New password (min 8 characters)</label><input type="password" name="new" required>
    <label>Confirm new password</label><input type="password" name="confirm" required>
    <button type="submit">Change password</button>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
