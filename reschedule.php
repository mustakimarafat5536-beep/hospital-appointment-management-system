<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
$user = require_role('patient');

$appt_id = (int)($_GET['id'] ?? $_POST['appointment_id'] ?? 0);
$appt = get_patient_appointment($appt_id, $user['id']);
if (!$appt || $appt['status'] !== 'confirmed') {
    flash('That appointment cannot be rescheduled.', 'error');
    redirect('my_appointments.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new_slot = (int)($_POST['slot_id'] ?? 0);
    if (reschedule_appointment($appt_id, $new_slot, $user['id'])) {
        audit($user, 'appointment_rescheduled', 'appointment #' . $appt_id . ' moved to slot #' . $new_slot);
        flash('Appointment rescheduled.', 'success');
        redirect('my_appointments.php');
    }
    flash('That time is no longer available. Please choose another.', 'error');
    redirect('reschedule.php?id=' . $appt_id);
}

$byDate = [];
foreach (available_slots((int)$appt['doctor_id']) as $s) {
    $byDate[$s['slot_date']][] = $s;
}
$page_title = 'Reschedule appointment';
include 'includes/header.php';
?>
<p><a href="my_appointments.php">&larr; My appointments</a></p>
<h1>Reschedule</h1>
<p class="lead"><?= e($appt['doctor_name']) ?>, <?= e($appt['specialization']) ?></p>
<p>Current time: <strong><?= e(fmt_date($appt['slot_date'])) ?> at <?= e(fmt_time($appt['slot_time'])) ?></strong>.
   Your current time stays booked until you choose a new one.</p>

<div class="card">
  <h2>Choose a new time</h2>
  <?php if ($byDate): ?>
    <?php foreach ($byDate as $date => $daySlots): ?>
      <section class="day-group">
        <h3><?= e(fmt_date($date)) ?></h3>
        <div class="chips">
          <?php foreach ($daySlots as $s): ?>
            <form method="post"
                  data-confirm="<?= e('Move your appointment to ' . fmt_date($date) . ' at ' . fmt_time($s['slot_time']) . '?') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="appointment_id" value="<?= (int)$appt_id ?>">
              <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
              <button class="chip" type="submit"><?= e(fmt_time($s['slot_time'])) ?></button>
            </form>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  <?php else: ?>
    <p class="muted">This doctor has no other free times right now. Your current appointment is unchanged.</p>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
