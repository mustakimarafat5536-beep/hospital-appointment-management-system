# Hospital Appointment Management System

Web-based system for booking hospital appointments. Software Engineering course project (502098).

**Stack:** HTML, CSS, PHP (PDO), MySQL. **Architecture:** 3-tier client-server with MVC and layered structure.

## Setup (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\hospital-appointments`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin, go to the SQL tab, and run `database/schema.sql`.
4. Check the credentials in `includes/db.php`.
5. Open `http://localhost/hospital-appointments/setup_admin.php` once to create the admin (`admin@hospital.test` / `Admin12345`), then **delete `setup_admin.php`**.
6. Log in as admin, add doctors. Log in as a doctor and add slots. Register as a patient and book.

## Roles
Patient (self-register), Doctor (created by admin), Admin (created by setup script).

## Project structure
- `includes/models.php` Model: all SQL and booking logic
- `*.php` pages: Controller + View
- `includes/header.php`, `footer.php`: shared layout
- `database/schema.sql`: schema
- `docs/`: requirements, UML, test cases, presentation outline

## Git workflow
- Branches: `main` (stable), `develop`, `feature/<name>`
- One Issue per feature, pull request with one reviewer before merging into `develop`
- Commit messages: `feat: ...`, `fix: ...`, `docs: ...`

## Not implemented (future work)
Rescheduling (currently cancel and rebook), email/SMS notifications, online payment, video consultation.
