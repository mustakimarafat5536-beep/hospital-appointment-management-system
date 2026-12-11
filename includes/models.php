<?php
// Model layer: all database access lives here (MVC "Model").
require_once __DIR__ . '/db.php';

/* ---------- Users ---------- */
function find_user_by_email(string $email): ?array {
    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    return $st->fetch() ?: null;
}

function get_user(int $id): ?array {
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function create_user(string $name, string $email, string $password, string $role = 'patient', ?string $phone = null): int {
    $st = db()->prepare('INSERT INTO users (name, email, password_hash, role, phone) VALUES (?,?,?,?,?)');
    $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $phone]);
    return (int)db()->lastInsertId();
}

function update_profile(int $user_id, string $name, ?string $phone): void {
    $st = db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
    $st->execute([$name, $phone, $user_id]);
}

function list_users(): array {
    return db()->query('SELECT id, name, email, role, created_at FROM users ORDER BY id')->fetchAll();
}

function delete_user(int $id): void {
    $st = db()->prepare('DELETE FROM users WHERE id = ?');
    $st->execute([$id]);
}

/* ---------- Doctors ---------- */
function create_doctor(string $name, string $email, string $password, string $specialization): void {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $uid = create_user($name, $email, $password, 'doctor');
        $st = $pdo->prepare('INSERT INTO doctors (user_id, specialization) VALUES (?, ?)');
        $st->execute([$uid, $specialization]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

function list_doctors(?string $q = null, ?string $spec = null): array {
    $sql = 'SELECT d.id, u.name, u.email, d.specialization
            FROM doctors d JOIN users u ON u.id = d.user_id WHERE 1=1';
    $params = [];
    if ($q !== null && $q !== '') {
        $sql .= ' AND (u.name LIKE ? OR d.specialization LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($spec !== null && $spec !== '') {
        $sql .= ' AND d.specialization = ?';
        $params[] = $spec;
    }
    $sql .= ' ORDER BY u.name';
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function list_specializations(): array {
    return db()->query('SELECT DISTINCT specialization FROM doctors ORDER BY specialization')
               ->fetchAll(PDO::FETCH_COLUMN);
}

function doctor_by_user(int $user_id): ?array {
    $st = db()->prepare('SELECT * FROM doctors WHERE user_id = ?');
    $st->execute([$user_id]);
    return $st->fetch() ?: null;
}

function get_doctor(int $doctor_id): ?array {
    $st = db()->prepare(
        'SELECT d.id, u.name, d.specialization FROM doctors d
         JOIN users u ON u.id = d.user_id WHERE d.id = ?'
    );
    $st->execute([$doctor_id]);
    return $st->fetch() ?: null;
}

/* ---------- Slots ---------- */
function available_slots(int $doctor_id): array {
    $st = db()->prepare(
        'SELECT * FROM slots
         WHERE doctor_id = ? AND is_booked = 0 AND TIMESTAMP(slot_date, slot_time) > NOW()
         ORDER BY slot_date, slot_time'
    );
    $st->execute([$doctor_id]);
    return $st->fetchAll();
}

function doctor_slots(int $doctor_id): array {
    $st = db()->prepare('SELECT * FROM slots WHERE doctor_id = ? ORDER BY slot_date, slot_time');
    $st->execute([$doctor_id]);
    return $st->fetchAll();
}

function add_slot(int $doctor_id, string $date, string $time): bool {
    try {
        $st = db()->prepare('INSERT INTO slots (doctor_id, slot_date, slot_time) VALUES (?,?,?)');
        $st->execute([$doctor_id, $date, $time]);
        return true;
    } catch (PDOException $ex) {
        return false; // duplicate slot (unique key)
    }
}

function delete_slot(int $doctor_id, int $slot_id): void {
    $st = db()->prepare('DELETE FROM slots WHERE id = ? AND doctor_id = ? AND is_booked = 0');
    $st->execute([$slot_id, $doctor_id]);
}

/* ---------- Appointments ---------- */
// Books a slot inside a transaction. The row lock (FOR UPDATE) prevents double booking.
function book_slot(int $patient_id, int $slot_id, int $doctor_id): bool {
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $st = $pdo->prepare(
            'SELECT id FROM slots
             WHERE id = ?
             AND doctor_id = ?
             AND is_booked = 0
             AND TIMESTAMP(slot_date, slot_time) > NOW()
             FOR UPDATE'
        );

        $st->execute([$slot_id, $doctor_id]);

        if (!$st->fetch()) {
            $pdo->rollBack();
            return false;
        }

        $pdo->prepare(
            'UPDATE slots SET is_booked = 1 WHERE id = ?'
        )->execute([$slot_id]);

        $pdo->prepare(
            'INSERT INTO appointments (patient_id, slot_id) VALUES (?, ?)'
        )->execute([$patient_id, $slot_id]);

        $pdo->commit();
        return true;

    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// Cancels an appointment and frees the slot. Patients may cancel only their own; admins any.
function cancel_appointment(int $appt_id, array $user): bool {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT * FROM appointments WHERE id = ? AND status = 'confirmed' FOR UPDATE");
        $st->execute([$appt_id]);
        $appt = $st->fetch();
        if (!$appt || ($user['role'] !== 'admin' && (int)$appt['patient_id'] !== (int)$user['id'])) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$appt_id]);
        $pdo->prepare('UPDATE slots SET is_booked = 0 WHERE id = ?')->execute([$appt['slot_id']]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

function complete_appointment(int $appt_id, int $doctor_id): bool {
    $st = db()->prepare(
        "UPDATE appointments a JOIN slots s ON s.id = a.slot_id
         SET a.status = 'completed'
         WHERE a.id = ? AND s.doctor_id = ? AND a.status = 'confirmed'"
    );
    $st->execute([$appt_id, $doctor_id]);
    return $st->rowCount() > 0;
}

function patient_appointments(int $patient_id): array {
    $st = db()->prepare(
        'SELECT a.id, a.status, s.slot_date, s.slot_time, u.name AS doctor_name, d.specialization
         FROM appointments a
         JOIN slots s ON s.id = a.slot_id
         JOIN doctors d ON d.id = s.doctor_id
         JOIN users u ON u.id = d.user_id
         WHERE a.patient_id = ?
         ORDER BY s.slot_date DESC, s.slot_time DESC'
    );
    $st->execute([$patient_id]);
    return $st->fetchAll();
}

function doctor_appointments(int $doctor_id): array {
    $st = db()->prepare(
        'SELECT a.id, a.status, s.slot_date, s.slot_time, u.name AS patient_name
         FROM appointments a
         JOIN slots s ON s.id = a.slot_id
         JOIN users u ON u.id = a.patient_id
         WHERE s.doctor_id = ?
         ORDER BY s.slot_date, s.slot_time'
    );
    $st->execute([$doctor_id]);
    return $st->fetchAll();
}

function all_appointments(): array {
    return db()->query(
        'SELECT a.id, a.status, s.slot_date, s.slot_time,
                p.name AS patient_name, du.name AS doctor_name
         FROM appointments a
         JOIN slots s ON s.id = a.slot_id
         JOIN users p ON p.id = a.patient_id
         JOIN doctors d ON d.id = s.doctor_id
         JOIN users du ON du.id = d.user_id
         ORDER BY s.slot_date DESC, s.slot_time DESC'
    )->fetchAll();
}


/* ---------- Password ---------- */
function change_password(int $user_id, string $new_password): void {
    $st = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $st->execute([password_hash($new_password, PASSWORD_DEFAULT), $user_id]);
}

/* ---------- Rescheduling ---------- */
function get_patient_appointment(int $appt_id, int $patient_id): ?array {
    $st = db()->prepare(
        'SELECT a.id, a.status, a.slot_id, s.doctor_id, s.slot_date, s.slot_time,
                u.name AS doctor_name, d.specialization
         FROM appointments a
         JOIN slots s ON s.id = a.slot_id
         JOIN doctors d ON d.id = s.doctor_id
         JOIN users u ON u.id = d.user_id
         WHERE a.id = ? AND a.patient_id = ?'
    );
    $st->execute([$appt_id, $patient_id]);
    return $st->fetch() ?: null;
}

// Moves a confirmed appointment to another free slot of the SAME doctor.
// Old slot is freed and new slot booked in one transaction: it can never end half done.
function reschedule_appointment(int $appt_id, int $new_slot_id, int $patient_id): bool {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            "SELECT a.id, a.slot_id, s.doctor_id
             FROM appointments a JOIN slots s ON s.id = a.slot_id
             WHERE a.id = ? AND a.patient_id = ? AND a.status = 'confirmed' FOR UPDATE"
        );
        $st->execute([$appt_id, $patient_id]);
        $appt = $st->fetch();
        if (!$appt) {
            $pdo->rollBack();
            return false;
        }

        $st = $pdo->prepare(
            'SELECT id, doctor_id FROM slots
             WHERE id = ? AND is_booked = 0 AND TIMESTAMP(slot_date, slot_time) > NOW() FOR UPDATE'
        );
        $st->execute([$new_slot_id]);
        $new = $st->fetch();
        if (!$new || (int)$new['doctor_id'] !== (int)$appt['doctor_id'] || (int)$new['id'] === (int)$appt['slot_id']) {
            $pdo->rollBack();
            return false;
        }

        $pdo->prepare('UPDATE slots SET is_booked = 0 WHERE id = ?')->execute([$appt['slot_id']]);
        $pdo->prepare('UPDATE slots SET is_booked = 1 WHERE id = ?')->execute([$new_slot_id]);
        $pdo->prepare('UPDATE appointments SET slot_id = ? WHERE id = ?')->execute([$new_slot_id, $appt_id]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/* ---------- Audit log ---------- */
// Logging must never break the application, so errors are swallowed.
function audit(array $user, string $action, string $details = ''): void {
    try {
        $st = db()->prepare('INSERT INTO audit_log (user_id, user_name, role, action, details) VALUES (?,?,?,?,?)');
        $st->execute([$user['id'], $user['name'], $user['role'], $action, substr($details, 0, 250)]);
    } catch (Throwable $ex) {
        // ignore
    }
}

function list_audit(int $limit = 50): array {
    $limit = max(1, min(500, $limit));
    try {
        return db()->query("SELECT * FROM audit_log ORDER BY id DESC LIMIT $limit")->fetchAll();
    } catch (Throwable $ex) {
        return [];
    }
}

/* ---------- Recurring schedule ---------- */
// Creates slots of $minutes length between $start and $end ("HH:MM") on the chosen
// weekdays (1 = Monday ... 7 = Sunday) from $from to $to ("YYYY-MM-DD").
// Existing slots are skipped (unique key). Everything happens in one transaction.
function add_recurring_slots(int $doctor_id, string $from, string $to, array $weekdays,
                             string $start, string $end, int $minutes, int $max = 500): array {
    $created = 0;
    $skipped = 0;
    $day = new DateTime($from);
    $last = new DateTime($to);
    $today = new DateTime('today');

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('INSERT IGNORE INTO slots (doctor_id, slot_date, slot_time) VALUES (?,?,?)');
        while ($day <= $last) {
            if ($day >= $today && in_array((int)$day->format('N'), $weekdays, true)) {
                $ymd = $day->format('Y-m-d');
                $t = new DateTime($ymd . ' ' . $start);
                $stop = new DateTime($ymd . ' ' . $end);
                while (true) {
                    $slotEnd = clone $t;
                    $slotEnd->modify('+' . $minutes . ' minutes');
                    if ($slotEnd > $stop) {
                        break;
                    }
                    if ($created + $skipped >= $max) {
                        throw new RuntimeException('Too many slots at once (maximum ' . $max . '). Choose a shorter date range.');
                    }
                    $st->execute([$doctor_id, $ymd, $t->format('H:i:s')]);
                    if ($st->rowCount() > 0) {
                        $created++;
                    } else {
                        $skipped++;
                    }
                    $t = $slotEnd;
                }
            }
            $day->modify('+1 day');
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return [$created, $skipped];
}
