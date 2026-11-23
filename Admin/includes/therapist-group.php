<?php
declare(strict_types=1);

/*
 * Multiple-therapist support (one therapist per guest for simultaneous individual treatments).
 * appointment_therapists holds one row per guest slot; appointments.therapist_id stays as the
 * "primary" therapist (lowest guest slot) so every existing screen keeps working.
 * Needs no other include, so it can be loaded from the booking rules, the admin and the customer side.
 */

function tg_ready(PDO $pdo): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        $hasTable = (bool)$pdo->query("SHOW TABLES LIKE 'appointment_therapists'")->fetchColumn();
        $hasCol   = (bool)$pdo->query("SHOW COLUMNS FROM services LIKE 'therapist_per_guest'")->fetch();
        $hasReq   = (bool)$pdo->query("SHOW COLUMNS FROM appointments LIKE 'therapists_required'")->fetch();
        if ($hasTable && $hasCol && $hasReq) {
            return $ok = true;
        }
        if ($pdo->inTransaction()) {
            return false; // DDL would commit the open transaction; retry on a later request
        }
        if (!$hasTable) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS appointment_therapists (
                id INT NOT NULL AUTO_INCREMENT,
                appointment_id INT NOT NULL,
                guest_no TINYINT UNSIGNED NOT NULL,
                therapist_id INT NOT NULL,
                assigned_by INT DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_apt_guest (appointment_id, guest_no),
                UNIQUE KEY uq_apt_therapist (appointment_id, therapist_id),
                KEY idx_apt_therapist (therapist_id),
                CONSTRAINT fk_apt_appointment FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE CASCADE,
                CONSTRAINT fk_apt_therapist FOREIGN KEY (therapist_id) REFERENCES therapists (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec('INSERT IGNORE INTO appointment_therapists (appointment_id, guest_no, therapist_id)
                        SELECT a.id, 1, a.therapist_id FROM appointments a JOIN therapists t ON t.id = a.therapist_id WHERE a.therapist_id IS NOT NULL');
        }
        if (!$hasCol) {
            $pdo->exec('ALTER TABLE services ADD COLUMN therapist_per_guest TINYINT(1) NOT NULL DEFAULT 0');
            $pdo->exec('UPDATE services SET therapist_per_guest = 1 WHERE base_capacity > 1');
        }
        if (!$hasReq) {
            /* Saved with every online booking. NULL on older rows means "work it out from the service rule". */
            $pdo->exec('ALTER TABLE appointments ADD COLUMN therapists_required TINYINT UNSIGNED DEFAULT NULL');
        }
        $ok = true;
    } catch (Throwable $e) {
        error_log('[BVO therapist group] ' . $e->getMessage());
        $ok = false;
    }
    return $ok;
}

/** Every (appointment, therapist) pair, including legacy rows that only exist in appointments.therapist_id. */
function tg_pairs_sql(PDO $pdo): string
{
    $legacy = 'SELECT id AS appointment_id, therapist_id FROM appointments WHERE therapist_id IS NOT NULL';
    if (!tg_ready($pdo)) {
        return '(' . $legacy . ')';
    }
    return '(SELECT appointment_id, therapist_id FROM appointment_therapists UNION ' . $legacy . ')';
}

/** Therapists needed: one per guest when the service is flagged for simultaneous individual treatments, otherwise one. */
function tg_required(PDO $pdo, int $serviceId, int $guests): int
{
    static $flags = [];
    if (!tg_ready($pdo)) {
        return 1;
    }
    if (!isset($flags[$serviceId])) {
        $st = $pdo->prepare('SELECT therapist_per_guest FROM services WHERE id = ?');
        $st->execute([$serviceId]);
        $flags[$serviceId] = (int)$st->fetchColumn() === 1;
    }
    return $flags[$serviceId] ? max(1, $guests) : 1;
}

/** Therapists a saved appointment needs: the number stored with the booking, otherwise the service rule. */
function tg_required_for(PDO $pdo, $stored, int $serviceId, int $guests): int
{
    if ($stored !== null && $stored !== '' && (int)$stored > 0) {
        return (int)$stored;
    }
    return tg_required($pdo, $serviceId, $guests);
}

/** guest_no => therapist_id for one appointment. */
function tg_assigned(PDO $pdo, int $apptId): array
{
    $out = [];
    if (tg_ready($pdo)) {
        $st = $pdo->prepare('SELECT guest_no, therapist_id FROM appointment_therapists WHERE appointment_id = ? ORDER BY guest_no');
        $st->execute([$apptId]);
        foreach ($st->fetchAll() as $r) {
            $out[(int)$r['guest_no']] = (int)$r['therapist_id'];
        }
    }
    if (!$out) {
        $st = $pdo->prepare('SELECT therapist_id FROM appointments WHERE id = ?');
        $st->execute([$apptId]);
        $t = $st->fetchColumn();
        if ($t !== false && $t !== null && (int)$t > 0) {
            $out[1] = (int)$t;
        }
    }
    return $out;
}

/** guest_no => [therapist_id, full_name] for a list of appointments, in one query. */
function tg_assigned_many(PDO $pdo, array $apptIds): array
{
    $apptIds = array_values(array_unique(array_map('intval', $apptIds)));
    if (!$apptIds) {
        return [];
    }
    $in  = implode(',', array_fill(0, count($apptIds), '?'));
    $sql = 'SELECT p.appointment_id, p.guest_no, p.therapist_id, t.full_name FROM appointment_therapists p JOIN therapists t ON t.id = p.therapist_id WHERE p.appointment_id IN (' . $in . ') ORDER BY p.guest_no';
    $out = [];
    if (tg_ready($pdo)) {
        $st = $pdo->prepare($sql);
        $st->execute($apptIds);
        foreach ($st->fetchAll() as $r) {
            $out[(int)$r['appointment_id']][(int)$r['guest_no']] = ['id' => (int)$r['therapist_id'], 'name' => (string)$r['full_name']];
        }
    }
    $st = $pdo->prepare('SELECT a.id, a.therapist_id, t.full_name FROM appointments a JOIN therapists t ON t.id = a.therapist_id WHERE a.id IN (' . $in . ')');
    $st->execute($apptIds);
    foreach ($st->fetchAll() as $r) {
        if (empty($out[(int)$r['id']])) {
            $out[(int)$r['id']][1] = ['id' => (int)$r['therapist_id'], 'name' => (string)$r['full_name']];
        }
    }
    return $out;
}

/** Appointments of other bookings in which this therapist is busy on a date. */
function tg_busy_rows(PDO $pdo, int $therapistId, string $date, int $excludeId, bool $lock = false): array
{
    $sql = 'SELECT a.start_time, a.end_time FROM ' . tg_pairs_sql($pdo) . ' p JOIN appointments a ON a.id = p.appointment_id
            WHERE p.therapist_id = ? AND a.appointment_date = ? AND a.id <> ?
              AND a.appointment_status NOT IN (\'cancelled\', \'no_show\')';
    try {
        $st = $pdo->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
        $st->execute([$therapistId, $date, $excludeId]);
    } catch (PDOException $e) {
        if (!$lock) {
            throw $e;
        }
        $st = $pdo->prepare($sql);
        $st->execute([$therapistId, $date, $excludeId]);
    }
    return $st->fetchAll();
}

function tg_lock(PDO $pdo): void
{
    $pdo->query('SELECT id FROM therapists ORDER BY id FOR UPDATE')->fetchAll();
}

/** Keeps appointments.therapist_id equal to the therapist of the lowest guest slot. */
function tg_mirror(PDO $pdo, int $apptId): void
{
    if (!tg_ready($pdo)) {
        return;
    }
    $pdo->prepare('UPDATE appointments SET therapist_id = (SELECT therapist_id FROM appointment_therapists WHERE appointment_id = ? ORDER BY guest_no LIMIT 1) WHERE id = ?')
        ->execute([$apptId, $apptId]);
}

/** For code that still writes the single appointments.therapist_id: mirrors it into guest slot 1. */
function tg_sync_single(PDO $pdo, int $apptId, int $therapistId, int $adminId = 0): void
{
    if (!tg_ready($pdo)) {
        return;
    }
    if ($therapistId < 1) {
        $pdo->prepare('DELETE FROM appointment_therapists WHERE appointment_id = ? AND guest_no = 1')->execute([$apptId]);
        tg_mirror($pdo, $apptId);
        return;
    }
    $pdo->prepare('DELETE FROM appointment_therapists WHERE appointment_id = ? AND therapist_id = ? AND guest_no <> 1')->execute([$apptId, $therapistId]);
    $pdo->prepare('INSERT INTO appointment_therapists (appointment_id, guest_no, therapist_id, assigned_by) VALUES (?, 1, ?, ?)
                   ON DUPLICATE KEY UPDATE therapist_id = VALUES(therapist_id)')
        ->execute([$apptId, $therapistId, $adminId > 0 ? $adminId : null]);
    tg_mirror($pdo, $apptId);
}