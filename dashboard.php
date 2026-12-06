<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
$user = require_login();

$now = date('Y-m-d H:i:s');
$next = null;
$upcoming = 0;

if ($user['role'] === 'patient') {
    foreach (patient_appointments($user['id']) as $a) {
        $when = $a['slot_date'] . ' ' . $a['slot_time'];
        if ($a['status'] === 'confirmed' && $when >= $now) {
            $upcoming++;
            if ($next === null || $when < ($next['slot_date'] . ' ' . $next['slot_time'])) {
                $next = $a;
            }
        }
    }
} elseif ($user['role'] === 'doctor') {
    $doctor = doctor_by_user($user['id']);
    if ($doctor) {
        foreach (doctor_appointments((int)$doctor['id']) as $a) {
            if ($a['status'] === 'confirmed' && ($a['slot_date'] . ' ' . $a['slot_time']) >= $now) {
                $upcoming++;
            }
        }
    }
} else {
    $userCount = count(list_users());
    $doctorCount = count(list_doctors());
    foreach (all_appointments() as $a) {
        if ($a['status'] === 'confirmed') { $upcoming++; }
    }
}

$page_title = 'Home';
include 'includes/header.php';
?>
<h1>Hello, <?= e($user['name']) ?></h1>

<?php if ($user['role'] === 'patient'): ?>
  <?php if ($next): ?>
    <div class="band">
      <div>Your next appointment</div>
      <div class="big"><?= e($next['doctor_name']) ?>, <?= e($next['specialization']) ?></div>
      <div><?= e(fmt_date($next['slot_date'])) ?> at <?= e(fmt_time($next['slot_time'])) ?></div>
    </div>
  <?php else: ?>
    <div class="band empty">
      <div class="big">No upcoming appointments</div>
      <p class="muted">Pick a doctor to see their free times.</p>
    </div>
  <?php endif; ?>
  <div class="actions">
    <a class="btn" href="doctors.php">Find a doctor</a>
    <a class="btn secondary" href="my_appointments.php">My appointments</a>
  </div>

<?php elseif ($user['role'] === 'doctor'): ?>
  <dl class="facts">
    <div><dt>Upcoming bookings</dt><dd><?= (int)$upcoming ?></dd></div>
  </dl>
  <div class="actions">
    <a class="btn" href="doctor_schedule.php">Manage my schedule</a>
  </div>

<?php else: ?>
  <dl class="facts">
    <div><dt>Users</dt><dd><?= (int)$userCount ?></dd></div>
    <div><dt>Doctors</dt><dd><?= (int)$doctorCount ?></dd></div>
    <div><dt>Confirmed appointments</dt><dd><?= (int)$upcoming ?></dd></div>
  </dl>
  <div class="actions">
    <a class="btn" href="admin.php">Open admin panel</a>
  </div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
