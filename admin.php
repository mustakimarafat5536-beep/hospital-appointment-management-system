<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
$user = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_doctor') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $spec = trim($_POST['specialization'] ?? '');
        $pass = $_POST['password'] ?? '';
        if ($name === '' || $spec === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            flash('Fill all fields (password min 8 characters).', 'error');
        } elseif (find_user_by_email($email)) {
            flash('Email already in use.', 'error');
        } else {
            create_doctor($name, $email, $pass, $spec);
            flash('Doctor added.', 'success');
            audit($user, 'doctor_added', $name . ' (' . $spec . ')');
        }
    } elseif ($action === 'delete_user') {
        $id = (int)($_POST['user_id'] ?? 0);
        if ($id === $user['id']) {
            flash('You cannot delete your own account.', 'error');
        } else {
            $target = get_user($id);
            delete_user($id);
            audit($user, 'user_deleted', $target ? ($target['email'] . ' (' . $target['role'] . ')') : ('user #' . $id));
            flash('User deleted.', 'success');
        }
    } elseif ($action === 'cancel') {
        if (cancel_appointment((int)($_POST['appointment_id'] ?? 0), $user)) {
            flash('Appointment cancelled.', 'success');
            audit($user, 'appointment_cancelled_by_admin', 'appointment #' . (int)($_POST['appointment_id'] ?? 0));
        } else {
            flash('Could not cancel.', 'error');
        }
    }
    redirect('admin.php');
}
$users = list_users();
$appointments = all_appointments();
$auditRows = list_audit(50);
$page_title = 'Admin';
include 'includes/header.php';
?>
<div class="card">
  <h1>Add doctor</h1>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_doctor">
    <label>Name</label><input name="name" required>
    <label>Email</label><input type="email" name="email" required>
    <label>Specialization</label><input name="specialization" required>
    <label>Temporary password (min 8)</label><input type="password" name="password" required>
    <button type="submit">Add doctor</button>
  </form>
</div>

<div class="card">
  <h2>Users</h2>
  <table>
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th></th></tr>
    <?php foreach ($users as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td><td><?= e($r['name']) ?></td>
        <td><?= e($r['email']) ?></td><td><?= e($r['role']) ?></td>
        <td>
          <?php if ((int)$r['id'] !== $user['id']): ?>
            <form method="post" class="inline" onsubmit="return confirm('Delete this user?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_user">
              <input type="hidden" name="user_id" value="<?= (int)$r['id'] ?>">
              <button class="small danger" type="submit">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="card">
  <h2>All appointments</h2>
  <table>
    <tr><th>Date</th><th>Time</th><th>Patient</th><th>Doctor</th><th>Status</th><th></th></tr>
    <?php foreach ($appointments as $a): ?>
      <tr>
        <td><?= e(fmt_date($a['slot_date'])) ?></td>
        <td><?= e(fmt_time($a['slot_time'])) ?></td>
        <td><?= e($a['patient_name']) ?></td>
        <td><?= e($a['doctor_name']) ?></td>
        <td><span class="badge <?= e($a['status']) ?>"><?= e($a['status']) ?></span></td>
        <td>
          <?php if ($a['status'] === 'confirmed'): ?>
            <form method="post" class="inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
              <button class="small danger" type="submit">Cancel</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?><tr><td colspan="6">No appointments yet.</td></tr><?php endif; ?>
  </table>
</div>

<div class="card">
  <h2>Activity log</h2>
  <table>
    <tr><th>When</th><th>Who</th><th>Action</th><th>Details</th></tr>
    <?php foreach ($auditRows as $r): ?>
      <tr>
        <td><?= e($r['created_at']) ?></td>
        <td><?= e($r['user_name']) ?> <span class="pill"><?= e($r['role']) ?></span></td>
        <td><?= e(str_replace('_', ' ', $r['action'])) ?></td>
        <td><?= e($r['details']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$auditRows): ?><tr><td colspan="4">No activity recorded yet.</td></tr><?php endif; ?>
  </table>
</div>
<?php include 'includes/footer.php'; ?>
