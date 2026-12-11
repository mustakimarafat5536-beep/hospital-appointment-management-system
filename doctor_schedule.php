<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
$user = require_role('doctor');
$doctor = doctor_by_user($user['id']);
if (!$doctor) { exit('Doctor profile not found. Contact the admin.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $date = $_POST['slot_date'] ?? '';
        $time = $_POST['slot_time'] ?? '';
        $validDate = DateTime::createFromFormat('Y-m-d', $date);
        $validTime = DateTime::createFromFormat('H:i', $time);
        if (!$validDate || !$validTime || $validDate->format('Y-m-d') !== $date || $validTime->format('H:i') !== $time) {
    flash('Enter a valid date and time.', 'error');
} elseif (strtotime($date . ' ' . $time) <= time()) {
    flash('You cannot add a slot in the past.', 'error');
} elseif (add_slot((int)$doctor['id'], $date, $time)) {
            flash('Slot added.', 'success');
            audit($user, 'slot_added', $date . ' ' . $time);
        } else {
            flash('That slot already exists.', 'error');
        }
    } elseif ($action === 'generate') {
        $from = $_POST['from_date'] ?? '';
        $to = $_POST['to_date'] ?? '';
        $start = $_POST['start_time'] ?? '';
        $end = $_POST['end_time'] ?? '';
        $minutes = (int)($_POST['minutes'] ?? 0);
        $days = array_values(array_unique(array_filter(
            array_map('intval', (array)($_POST['days'] ?? [])),
            function ($d) { return $d >= 1 && $d <= 7; }
        )));

        $dFrom = DateTime::createFromFormat('Y-m-d', $from);
        $dTo = DateTime::createFromFormat('Y-m-d', $to);
        $tStart = DateTime::createFromFormat('H:i', $start);
        $tEnd = DateTime::createFromFormat('H:i', $end);
        $today = new DateTime('today');

        if (!$dFrom || !$dTo || $dFrom->format('Y-m-d') !== $from || $dTo->format('Y-m-d') !== $to) {
            flash('Choose a valid first and last date.', 'error');
        } elseif ($dTo < $dFrom) {
            flash('The last date cannot be before the first date.', 'error');
        } elseif ($dTo < $today) {
            flash('The last date is in the past.', 'error');
        } elseif ($dFrom->diff($dTo)->days > 90) {
            flash('Choose a period of 90 days or less.', 'error');
        } elseif (!$days) {
            flash('Select at least one weekday.', 'error');
        } elseif (!$tStart || !$tEnd || $start >= $end) {
            flash('The end time must be after the start time.', 'error');
        } elseif (!in_array($minutes, [10, 15, 20, 30, 45, 60], true)) {
            flash('Choose how long each appointment lasts.', 'error');
        } else {
            try {
                list($created, $skipped) = add_recurring_slots((int)$doctor['id'], $from, $to, $days, $start, $end, $minutes);
                audit($user, 'schedule_generated', $from . ' to ' . $to . ', ' . $start . '-' . $end . ', ' . $minutes . ' min, ' . $created . ' created');
                if ($created > 0) {
                    flash('Created ' . $created . ' slot(s).' . ($skipped ? ' ' . $skipped . ' already existed.' : ''), 'success');
                } else {
                    flash('No new slots were created. They may already exist, or no chosen weekday falls in that period.', 'info');
                }
            } catch (RuntimeException $ex) {
                flash($ex->getMessage(), 'error');
            }
        }
    } elseif ($action === 'delete') {
        delete_slot((int)$doctor['id'], (int)($_POST['slot_id'] ?? 0));
        flash('Slot removed (booked slots cannot be removed).', 'info');
    } elseif ($action === 'complete') {
        if (complete_appointment((int)($_POST['appointment_id'] ?? 0), (int)$doctor['id'])) {
            flash('Appointment marked as completed.', 'success');
            audit($user, 'appointment_completed', 'appointment #' . (int)($_POST['appointment_id'] ?? 0));
        }
    }
    redirect('doctor_schedule.php');
}
$slots = doctor_slots((int)$doctor['id']);
$appointments = doctor_appointments((int)$doctor['id']);
$page_title = 'My schedule';
include 'includes/header.php';
?>
<div class="card">
  <h1>My schedule</h1>
  <h2>Add a single slot</h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <label>Date</label><input type="date" name="slot_date" required>
    <label>Time</label><input type="time" name="slot_time" required>
    <button type="submit">Add slot</button>
  </form>
</div>

<div class="card">
  <h2>Create a recurring schedule</h2>
  <p class="muted">Generate many slots at once, for example every Monday from 19:30 to 22:00 in 30-minute appointments.</p>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="generate">
    <div class="row">
      <div class="field"><label for="from_date">First date</label>
        <input id="from_date" type="date" name="from_date" min="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="field"><label for="to_date">Last date</label>
        <input id="to_date" type="date" name="to_date" min="<?= e(date('Y-m-d')) ?>" required></div>
    </div>
    <fieldset class="weekdays">
      <legend>Repeat on</legend>
      <div class="options">
        <?php foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $n => $label): ?>
          <label class="check"><input type="checkbox" name="days[]" value="<?= $n ?>"> <?= e($label) ?></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="row">
      <div class="field"><label for="start_time">From</label>
        <input id="start_time" type="time" name="start_time" value="19:30" required></div>
      <div class="field"><label for="end_time">Until</label>
        <input id="end_time" type="time" name="end_time" value="22:00" required></div>
      <div class="field"><label for="minutes">Each appointment lasts</label>
        <select id="minutes" name="minutes">
          <?php foreach ([10, 15, 20, 30, 45, 60] as $m): ?>
            <option value="<?= $m ?>" <?= $m === 30 ? 'selected' : '' ?>><?= $m ?> minutes</option>
          <?php endforeach; ?>
        </select></div>
    </div>
    <button type="submit">Create slots</button>
  </form>
</div>

<div class="card">
  <h2>My slots</h2>
  <table>
    <tr><th>Date</th><th>Time</th><th>Booked?</th><th></th></tr>
    <?php foreach ($slots as $s): ?>
      <tr>
        <td><?= e(fmt_date($s['slot_date'])) ?></td>
        <td><?= e(fmt_time($s['slot_time'])) ?></td>
        <td><?= $s['is_booked'] ? 'Yes' : 'No' ?></td>
        <td>
          <?php if (!$s['is_booked']): ?>
            <form method="post" class="inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
              <button class="small danger" type="submit"
        onclick="return confirm('Are you sure you want to remove this slot?');">
    Remove
</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$slots): ?><tr><td colspan="4">No slots yet.</td></tr><?php endif; ?>
  </table>
</div>

<div class="card">
  <h2>Patient bookings</h2>
  <table>
    <tr><th>Date</th><th>Time</th><th>Patient</th><th>Status</th><th></th></tr>
    <?php foreach ($appointments as $a): ?>
      <tr>
        <td><?= e(fmt_date($a['slot_date'])) ?></td>
        <td><?= e(fmt_time($a['slot_time'])) ?></td>
        <td><?= e($a['patient_name']) ?></td>
        <td><span class="badge <?= e($a['status']) ?>"><?= e($a['status']) ?></span></td>
        <td>
          <?php if ($a['status'] === 'confirmed'): ?>
            <form method="post" class="inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="complete">
              <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
              <button class="small" type="submit">Mark completed</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?><tr><td colspan="5">No bookings yet.</td></tr><?php endif; ?>
  </table>
</div>
<?php include 'includes/footer.php'; ?>
