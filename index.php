<?php
require_once 'includes/auth.php';
if (current_user()) { redirect('dashboard.php'); }
$page_title = 'Book a doctor online';
include 'includes/header.php';
?>
<section class="hero">
  <h1>Book a doctor without calling the clinic</h1>
  <p class="lead">See which doctors have free times, pick one, and manage your appointments in one place.</p>
  <div class="actions">
    <a class="btn" href="register.php">Create an account</a>
    <a class="btn secondary" href="login.php">Log in</a>
  </div>
  <ol class="steps">
    <li><strong>Create your patient account</strong><span class="muted">It takes a minute: name, email, and a password.</span></li>
    <li><strong>Choose a doctor and a time</strong><span class="muted">Only free slots are shown, so a booking is never double-booked.</span></li>
    <li><strong>Keep track in My appointments</strong><span class="muted">See your history and cancel if your plans change.</span></li>
  </ol>
</section>
<?php include 'includes/footer.php'; ?>
