<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
if (current_user()) { redirect('dashboard.php'); }

$errors = [];
$name = $email = $phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '') { $errors[] = 'Name is required.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid email.'; }
    if (strlen($password) < 8) { $errors[] = 'Password must be at least 8 characters.'; }
    if ($password !== $confirm) { $errors[] = 'Passwords do not match.'; }
    if (!$errors && find_user_by_email($email)) { $errors[] = 'This email is already registered.'; }

    if (!$errors) {
        create_user($name, $email, $password, 'patient', $phone !== '' ? $phone : null);
        flash('Registration successful. Please log in.', 'success');
        redirect('login.php');
    }
}
$page_title = 'Register';
include 'includes/header.php';
?>
<div class="card narrow">
  <h1>Create your patient account</h1>
  <?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Full name</label><input name="name" value="<?= e($name) ?>" required>
    <label>Email</label><input type="email" name="email" value="<?= e($email) ?>" required>
    <label>Phone (optional)</label><input name="phone" value="<?= e($phone) ?>">
    <label>Password (min 8 characters)</label><input type="password" name="password" required>
    <label>Confirm password</label><input type="password" name="confirm" required>
    <button type="submit">Create account</button>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
