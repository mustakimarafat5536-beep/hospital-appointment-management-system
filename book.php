<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
$user = require_role('patient');

$doctor_id = (int)($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
$doctor = get_doctor($doctor_id);
if (!$doctor) { redirect('doctors.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $slot_id = (int)($_POST['slot_id'] ?? 0);
    if (book_slot($user['id'], $slot_id, $doctor_id)) {
        audit($user, 'appointment_booked', 'with ' . $doctor['name'] . ', slot #' . $slot_id);
        flash('Appointment booked. You can see it in My appointments.', 'success');
        redirect('my_appointments.php');
    }
    flash('That time was just taken. Please choose another.', 'error');
    redirect('book.php?doctor_id=' . $doctor_id);
}

$byDate = [];
foreach (available_slots($doctor_id) as $s) {
    $byDate[$s['slot_date']][] = $s;
}
$page_title = 'Book with ' . $doctor['name'];
include 'includes/header.php';
?>
<p><a href="doctors.php">&larr; All doctors</a></p>
<h1><?= e($doctor['name']) ?></h1>
<p class="lead"><?= e($doctor['specialization']) ?></p>

<div class="card">
  <h2>Choose a time</h2>
  <?php if ($byDate): ?>
    <?php foreach ($byDate as $date => $daySlots): ?>
      <section class="day-group">
        <h3><?= e(fmt_date($date)) ?></h3>
        <div class="chips">
          <?php foreach ($daySlots as $s): ?>
            <form method="post"
                  data-confirm="<?= e('Book ' . $doctor['name'] . ' on ' . fmt_date($date) . ' at ' . fmt_time($s['slot_time']) . '?') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="doctor_id" value="<?= $doctor_id ?>">
              <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
              <button class="chip" type="submit"><?= e(fmt_time($s['slot_time'])) ?></button>
            </form>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  <?php else: ?>
    <p class="muted">There are no free times for this doctor right now. Check again later.</p>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
