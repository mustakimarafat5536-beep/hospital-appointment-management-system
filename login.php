<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
if (current_user()) { redirect('dashboard.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $user = find_user_by_email($email);
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        audit($_SESSION['user'], 'login');
        redirect('dashboard.php');
    }
    $error = 'Invalid email or password.';
}
$page_title = 'Log in';
include 'includes/header.php';
?>
<div class="card narrow">
  <h1>Log in</h1>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email</label><input type="email" name="email" required>
    <label>Password</label><input type="password" name="password" required>
    <button type="submit">Log in</button>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
