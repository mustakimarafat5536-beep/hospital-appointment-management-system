<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
$user = require_role('patient');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['appointment_id'] ?? 0);
    if (cancel_appointment($id, $user)) {
        flash('Appointment cancelled.', 'success');
        audit($user, 'appointment_cancelled', 'appointment #' . $id);
    } else {
        flash('Could not cancel this appointment.', 'error');
    }
    redirect('my_appointments.php');
}
$appointments = patient_appointments($user['id']);
$page_title = 'My appointments';
include 'includes/header.php';
?>
<h1>My appointments</h1>
<div class="card">
  <table>
    <tr><th>Date</th><th>Time</th><th>Doctor</th><th>Specialization</th><th>Status</th><th></th></tr>
    <?php foreach ($appointments as $a): ?>
      <tr>
        <td><?= e(fmt_date($a['slot_date'])) ?></td>
        <td><?= e(fmt_time($a['slot_time'])) ?></td>
        <td><?= e($a['doctor_name']) ?></td>
        <td><?= e($a['specialization']) ?></td>
        <td><span class="badge <?= e($a['status']) ?>"><?= e($a['status']) ?></span></td>
        <td>
          <?php if ($a['status'] === 'confirmed'): ?>
            <a class="btn small secondary" href="reschedule.php?id=<?= (int)$a['id'] ?>">Reschedule</a>
            <form method="post" class="inline" onsubmit="return confirm('Cancel this appointment?');">
              <?= csrf_field() ?>
              <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
              <button class="small danger" type="submit">Cancel</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?><tr><td colspan="6">You have no appointments yet. Find a doctor to book your first one.</td></tr><?php endif; ?>
  </table>
</div>
<?php include 'includes/footer.php'; ?>
