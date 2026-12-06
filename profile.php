<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
$user = require_role('patient');
$row = get_user($user['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($name === '') {
        flash('Name cannot be empty.', 'error');
    } else {
        update_profile($user['id'], $name, $phone !== '' ? $phone : null);
        $_SESSION['user']['name'] = $name;
        flash('Profile updated.', 'success');
    }
    redirect('profile.php');
}
$page_title = 'My profile';
include 'includes/header.php';
?>
<div class="card narrow">
  <h1>My profile</h1>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email (cannot be changed)</label><input value="<?= e($row['email']) ?>" disabled>
    <label>Full name</label><input name="name" value="<?= e($row['name']) ?>" required>
    <label>Phone</label><input name="phone" value="<?= e($row['phone'] ?? '') ?>">
    <button type="submit">Save changes</button>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
