</main>
<footer class="footer">Hospital Appointment Management System &middot; Software Engineering course project</footer>
<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    if (!confirm(f.dataset.confirm)) { ev.preventDefault(); }
  });
});
</script>
</body>
</html>
