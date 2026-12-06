<?php
require_once 'includes/auth.php';
require_once 'includes/models.php';
require_role('patient');

$q = trim($_GET['q'] ?? '');
$spec = trim($_GET['spec'] ?? '');
$doctors = list_doctors($q, $spec);
$specializations = list_specializations();
$filtered = ($q !== '' || $spec !== '');

$page_title = 'Find a doctor';
include 'includes/header.php';
?>
<h1>Find a doctor</h1>
<div class="card">
  <form method="get" class="filters" role="search">
    <div class="field">
      <label for="q">Name or specialization</label>
      <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="For example: cardiology">
    </div>
    <div class="field">
      <label for="spec">Specialization</label>
      <select id="spec" name="spec">
        <option value="">All specializations</option>
        <?php foreach ($specializations as $sp): ?>
          <option value="<?= e($sp) ?>" <?= $sp === $spec ? 'selected' : '' ?>><?= e($sp) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit">Search</button>
    <?php if ($filtered): ?><a class="btn secondary" style="margin-top:0" href="doctors.php">Clear</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <?php if ($doctors): ?>
    <p class="muted"><?= count($doctors) ?> doctor<?= count($doctors) === 1 ? '' : 's' ?> found</p>
    <ul class="doctor-list">
      <?php foreach ($doctors as $d): ?>
        <li class="doctor-row">
          <span class="avatar" aria-hidden="true"><?= e(initial($d['name'])) ?></span>
          <div class="info">
            <div class="name"><?= e($d['name']) ?></div>
            <div class="muted"><?= e($d['specialization']) ?></div>
          </div>
          <a class="btn small" href="book.php?doctor_id=<?= (int)$d['id'] ?>">See available times</a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php elseif ($filtered): ?>
    <p class="muted">No doctor matches your search. Try a different word or clear the filters.</p>
  <?php else: ?>
    <p class="muted">No doctors have been added yet. Ask an administrator to add one.</p>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
