<?php
declare(strict_types=1);
require_once __DIR__ . '/customer-session.php';
require_once __DIR__ . '/../../admin/includes/dashboard-data.php';
require_once __DIR__ . '/../../admin/includes/availability-data.php';
require_once __DIR__ . '/../../admin/includes/qr-checkin-data.php';
require_once __DIR__ . '/../../admin/includes/therapists-data.php';

const CU_BOOKING_WINDOW_DAYS = 60;

function cu_json(array $res, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cu_api_guard(): int
{
    if (!cu_logged_in()) {
        cu_json(['ok' => false, 'error' => 'Please sign in again to continue.'], 401);
    }
    $st = db()->prepare("SELECT id FROM customers WHERE id = ? AND customer_status = 'active'");
    $st->execute([(int)$_SESSION['customer_id']]);
    $id = $st->fetchColumn();
    if (!$id) {
        cu_json(['ok' => false, 'error' => 'Your account is not active.'], 403);
    }
    return (int)$id;
}

function cu_service_options(PDO $pdo): array
{
    tg_ready($pdo);
    $cfg = bk_config($pdo);
    $out = [];
    $caps = [];
    foreach ($pdo->query("SELECT r.room_name, r.room_status, d.maximum_capacity FROM rooms r LEFT JOIN room_details d ON d.room_id = r.id")->fetchAll() as $r) {
        if (strtolower((string)$r['room_status']) !== 'available') continue;
        $c = bk_room_code((string)$r['room_name']);
        $cap = ($r['maximum_capacity'] !== null && (int)$r['maximum_capacity'] > 0) ? (int)$r['maximum_capacity'] : 99;
        $caps[$c] = max($caps[$c] ?? 0, $cap);
    }
    foreach ($pdo->query("SELECT s.id, s.service_name, s.room_code, s.description, s.duration, s.price, s.base_capacity, s.max_capacity, s.therapist_per_guest FROM services s WHERE EXISTS (SELECT 1 FROM rooms r WHERE (r.room_name = s.room_code OR r.room_name LIKE CONCAT(s.room_code, '-%'))) ORDER BY s.id")->fetchAll() as $s) {
        $code = strtoupper((string)$s['room_code']);
        $base = max(1, (int)$s['base_capacity']);
        $max  = max($base, (int)$s['max_capacity']);
        $roomCap = $caps[$code] ?? 0;
        $s['id'] = (int)$s['id'];
        $s['duration'] = (int)$s['duration'];
        $s['price'] = (float)$s['price'];
        $s['min_guests'] = $base;
        $s['max_guests'] = $roomCap > 0 ? max($base, min($max, $roomCap)) : $max;
        $s['room_cap'] = $roomCap > 0 && $roomCap < 99 ? $roomCap : 0;
        $s['extra_fee'] = $max > $base ? $cfg['extra_fee'] : 0.0;
        $s['base_guests'] = $base;
        $s['per_guest'] = (int)($s['therapist_per_guest'] ?? 0) === 1 ? 1 : 0;
        $out[$s['id']] = $s;
    }
    return $out;
}

function cu_merged_slots(PDO $pdo, string $date, int $serviceId, int $guests = 0): array
{
    $res = av_slots($pdo, $date, $serviceId, 0, 0, $guests);
    $merged = [];
    foreach ($res['rooms'] as $room) {
        if (!$room['usable'] || strtolower((string)$room['status']) !== 'available') continue;
        foreach ($room['slots'] as $slot) {
            $k = $slot['start'];
            if (!isset($merged[$k])) {
                $merged[$k] = ['start' => $slot['start'], 'end' => $slot['end'], 'label' => $slot['label'], 'available' => false, 'reason' => $slot['reason']];
            }
            if ($slot['available']) {
                $merged[$k]['available'] = true;
                $merged[$k]['reason'] = '';
            }
        }
    }
    ksort($merged);
    foreach ($merged as &$m) {
        if (!$m['available'] && $m['reason'] === 'Booked') $m['reason'] = 'Fully booked';
    }
    unset($m);

    /* A time is only offered when a free chamber AND enough free therapists exist for the whole treatment.
       Therapists other bookings still wait for are counted as taken, so two pending bookings cannot promise the same people. */
    $needed = 1;
    $therapistMessage = '';
    if ($serviceId > 0 && tg_ready($pdo)) {
        $st = $pdo->prepare('SELECT service_name, base_capacity FROM services WHERE id = ?');
        $st->execute([$serviceId]);
        $svcRow = $st->fetch();
        if ($svcRow) {
            $needed = tg_required($pdo, $serviceId, $guests > 0 ? $guests : max(1, (int)$svcRow['base_capacity']));
            $ctx = tg_context($pdo, (string)$res['date']);
            $before = false;
            $after = false;
            foreach ($merged as &$m) {
                if (!$m['available']) continue;
                $before = true;
                $cap = tg_capacity($ctx, bk_min((string)$m['start']), bk_min((string)$m['end']), (string)$svcRow['service_name']);
                $m['therapists_free'] = $cap['spare'];
                if ($cap['spare'] < $needed) {
                    $m['available'] = false;
                    $m['reason'] = $needed > 1 ? 'Not enough therapists' : 'No therapist free';
                } else {
                    $after = true;
                }
            }
            unset($m);
            if ($before && !$after) {
                $therapistMessage = $needed > 1
                    ? 'Not enough therapists are available on this date for ' . $needed . ' guests (' . $needed . ' therapists required, one per guest). Please choose another date or fewer guests.'
                    : 'No therapist is free on this date. Please choose another date.';
            }
        }
    }

    return [
        'date'               => $res['date'],
        'date_status'        => $res['date_status'],
        'slots'              => array_values($merged),
        'therapists_needed'  => $needed,
        'therapist_message'  => $therapistMessage,
    ];
}

const CU_WAIVER_VERSION = '2026.1';

/** Creates the booking extras on first use (waiver table + discount column). Runs before any transaction. */
function cu_booking_ready(PDO $pdo): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS appointment_waivers (
            id INT NOT NULL AUTO_INCREMENT,
            appointment_id INT NOT NULL,
            customer_id INT NOT NULL,
            waiver_version VARCHAR(20) NOT NULL,
            consent_status VARCHAR(20) NOT NULL DEFAULT 'accepted',
            accepted_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_waiver_appt (appointment_id),
            KEY idx_waiver_customer (customer_id),
            CONSTRAINT fk_waiver_appt FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        if (!$pdo->query("SHOW COLUMNS FROM appointments LIKE 'membership_discount'")->fetch()) {
            $pdo->exec('ALTER TABLE appointments ADD COLUMN membership_discount DECIMAL(10,2) NOT NULL DEFAULT 0.00');
        }
        tg_ready($pdo);
        $ok = true;
    } catch (Throwable $e) {
        error_log('[BVO booking ready] ' . $e->getMessage());
        $ok = false;
    }
    return $ok;
}

/** The customer's real membership from the database. Discount only applies to an active, unexpired membership. */
function cu_booking_member(PDO $pdo, int $customerId): ?array
{
    try {
        $st = $pdo->prepare('SELECT m.membership_type, m.membership_status, m.expiry_date, m.tier_id FROM memberships m WHERE m.customer_id = ? ORDER BY m.id DESC LIMIT 1');
        $st->execute([$customerId]);
        $m = $st->fetch();
    } catch (Throwable $e) {
        return null;
    }
    if (!$m) return null;
    $active = strtolower((string)($m['membership_status'] ?: 'active')) === 'active'
        && (empty($m['expiry_date']) || $m['expiry_date'] >= date('Y-m-d'));
    $tier = (string)$m['membership_type'];
    $pct = 0.0;
    $perks = [];
    if ($m['tier_id'] !== null) {
        try {
            $t = $pdo->prepare("SELECT tier_name, discount_percentage, benefits FROM membership_tiers WHERE id = ? AND status = 'active'");
            $t->execute([(int)$m['tier_id']]);
            if ($row = $t->fetch()) {
                $tier = (string)$row['tier_name'];
                $pct = (float)$row['discount_percentage'];
                foreach (preg_split('/\r?\n/', (string)$row['benefits']) as $line) {
                    if (trim($line) !== '') $perks[] = trim($line);
                }
            }
        } catch (Throwable $e) {
        }
    }
    return ['tier' => $tier, 'active' => $active, 'discount_pct' => $active ? $pct : 0.0, 'expiry' => $m['expiry_date'], 'perks' => array_slice($perks, 0, 3)];
}

function cu_pick_room_and_book(PDO $pdo, int $customerId, array $in, array $health, array $opts = []): array
{
    $serviceId = (int)$in['service_id'];
    $st = $pdo->prepare('SELECT room_code, base_capacity, max_capacity FROM services WHERE id = ?');
    $st->execute([$serviceId]);
    $svc = $st->fetch();
    $code = $svc ? strtoupper((string)$svc['room_code']) : '';
    if ($code === '') {
        return ['ok' => false, 'error' => 'The selected treatment is no longer available.'];
    }
    $wanted = ($in['guests'] === null || $in['guests'] === '') ? max(1, (int)$svc['base_capacity']) : (int)$in['guests'];
    if ($wanted < 1 || $wanted > max((int)$svc['base_capacity'], (int)$svc['max_capacity'])) {
        return ['ok' => false, 'error' => 'This treatment allows ' . max(1, (int)$svc['base_capacity']) . ' to ' . max((int)$svc['base_capacity'], (int)$svc['max_capacity']) . ' guests.'];
    }

    $rooms = $pdo->query("SELECT r.id, r.room_name, d.maximum_capacity FROM rooms r LEFT JOIN room_details d ON d.room_id = r.id WHERE r.room_status = 'available' ORDER BY r.id")->fetchAll();
    $candidates = array_values(array_filter($rooms, static fn(array $r): bool => bk_room_code((string)$r['room_name']) === $code));
    if (!$candidates) {
        return ['ok' => false, 'error' => 'No room is available for this treatment right now.'];
    }
    $candidates = array_values(array_filter($candidates, static fn(array $r): bool => $r['maximum_capacity'] === null || (int)$r['maximum_capacity'] < 1 || (int)$r['maximum_capacity'] >= $wanted));
    if (!$candidates) {
        return ['ok' => false, 'error' => 'No available room can fit ' . $wanted . ' guest' . ($wanted === 1 ? '' : 's') . ' for this treatment. Please choose fewer guests.'];
    }
    $prefer = (int)($opts['room_id'] ?? 0);
    if ($prefer > 0) {
        usort($candidates, static fn(array $a, array $b): int => ((int)$b['id'] === $prefer) <=> ((int)$a['id'] === $prefer));
    }
    $therapistId = 0; /* Therapists are assigned by Admin after booking, never picked by customer */
    $needed = tg_required($pdo, $serviceId, $wanted);
    $tgOk = tg_ready($pdo);
    $member = cu_booking_member($pdo, $customerId);
    $pct = $member ? (float)$member['discount_pct'] : 0.0;
    $ready = cu_booking_ready($pdo);

    $lastError = 'That time is no longer available. Please choose another time.';
    foreach ($candidates as $room) {
        $pdo->beginTransaction();
        try {
            if ($tgOk) {
                tg_lock($pdo);
            }
            $v = bk_validate($pdo, [
                'service_id'   => $serviceId,
                'room_id'      => (int)$room['id'],
                'therapist_id' => $therapistId,
                'date'         => (string)$in['date'],
                'start'        => (string)$in['start'],
                'guests'       => $in['guests'],
            ], 0, true, true);

            if (!$v['ok']) {
                $pdo->rollBack();
                $msg = (string)$v['error'];
                if (!str_contains($msg, 'That room is booked')) {
                    return ['ok' => false, 'error' => $msg];
                }
                continue;
            }

            /* Therapists are only counted here, never assigned: Admin assigns real people after the booking is saved. */
            if ($tgOk) {
                $cap = tg_capacity(tg_context($pdo, (string)$v['date']), (int)$v['start_min'], (int)$v['end_min'], (string)$v['service']['service_name']);
                if ($cap['spare'] < $needed) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => $needed > 1
                        ? 'Not enough therapists are available for ' . $needed . ' guests at that time (' . $cap['spare'] . ' free, ' . $needed . ' required). Please choose another time or fewer guests.'
                        : 'No therapist is free at that time. Please choose another time.'];
                }
            }

            /* The server decides every amount: price, extra-guest fee and the member discount. */
            $gross    = (float)$v['total'];
            $discount = $pct > 0 ? round($gross * $pct / 100, 2) : 0.0;
            $total    = round($gross - $discount, 2);

            // No therapist_id saved - Admin assigns therapists after booking
            $cols = 'customer_id, service_id, room_id, appointment_date, start_time, end_time, appointment_status, payment_status, total_amount, guest_count, extra_person_fee, health_conditions, health_injuries, is_pregnant';
            $vals = [$customerId, $serviceId, (int)$room['id'], $v['date'], $v['start'], $v['end'], 'pending', 'pending', $total, $v['guests'], $v['extra'], $health['conditions'], $health['injuries'], $health['pregnant']];
            if ($ready) {
                $cols .= ', membership_discount';
                $vals[] = $discount;
            }
            if ($tgOk) {
                $cols .= ', therapists_required';
                $vals[] = $needed;
            }
            $pdo->prepare('INSERT INTO appointments (' . $cols . ') VALUES (' . implode(', ', array_fill(0, count($vals), '?')) . ')')->execute($vals);
            $id = (int)$pdo->lastInsertId();

            // Do NOT save customer's preferred therapist as an assignment.
            // It is only a preference; Admin assigns real therapists after booking.
            // tg_sync_single is only for Admin assignments.

            if ($ready && !empty($opts['waiver'])) {
                $pdo->prepare('INSERT INTO appointment_waivers (appointment_id, customer_id, waiver_version, consent_status, accepted_at) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$id, $customerId, CU_WAIVER_VERSION, 'accepted', date('Y-m-d H:i:s')]);
            }

            $name = (string)$pdo->query('SELECT full_name FROM customers WHERE id = ' . $customerId)->fetchColumn();
            $pdo->prepare('INSERT INTO notifications (admin_id, title, message, created_at) VALUES (NULL, ?, ?, ?)')->execute([
                'New online booking',
                $name . ' booked ' . $v['service']['service_name'] . ' (' . $room['room_name'] . ') on ' . date('M j, Y', strtotime($v['date'])) . ' at ' . bk_label($v['start_min']) . '. Waiting for confirmation.' . ($needed > 1 ? ' ' . $needed . ' therapists required (one per guest), waiting for assignment.' : ''),
                date('Y-m-d H:i:s'),
            ]);

            $pdo->commit();
            return [
                'ok'       => true,
                'id'       => $id,
                'room'     => (string)$room['room_name'],
                'service'  => (string)$v['service']['service_name'],
                'date'     => $v['date'],
                'start'    => $v['start'],
                'end'      => $v['end'],
                'total'    => $total,
                'discount' => $discount,
                'therapists_required' => $needed,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log(sprintf('[BVO customer booking] %s: %s @ %s:%d | service=%d room=%d date=%s start=%s guests=%s customer=%d', get_class($e), $e->getMessage(), basename($e->getFile()), $e->getLine(), $serviceId, (int)$room['id'], (string)$in['date'], (string)$in['start'], (string)($in['guests'] ?? ''), $customerId));
            return ['ok' => false, 'error' => 'Unable to save your booking right now. Please try again.'];
        }
    }
    return ['ok' => false, 'error' => $lastError];
}

function cu_my_bookings(PDO $pdo, int $customerId, bool $upcomingOnly): array
{
    $sql = "SELECT a.id, a.appointment_date, a.start_time, a.end_time, a.appointment_status, a.payment_status, a.total_amount,
                   a.guest_count, a.downpayment_amount, s.service_name, r.room_name
            FROM appointments a
            JOIN services s ON s.id = a.service_id
            LEFT JOIN rooms r ON r.id = a.room_id
            WHERE a.customer_id = ?";
    if ($upcomingOnly) {
        $sql .= " AND a.appointment_status IN ('pending', 'confirmed') AND CONCAT(a.appointment_date, ' ', a.start_time) >= '" . date('Y-m-d H:i:s') . "'";
        $sql .= ' ORDER BY a.appointment_date, a.start_time LIMIT 20';
    } else {
        $sql .= " AND (a.appointment_status NOT IN ('pending', 'confirmed') OR CONCAT(a.appointment_date, ' ', a.start_time) < '" . date('Y-m-d H:i:s') . "')";
        $sql .= ' ORDER BY a.appointment_date DESC, a.start_time DESC LIMIT 10';
    }
    $st = $pdo->prepare($sql);
    $st->execute([$customerId]);
    return $st->fetchAll();
}

function cu_qr_bookings(PDO $pdo, int $customerId): array
{
    $st = $pdo->prepare(
        "SELECT a.id, a.appointment_date, a.start_time, a.end_time, a.appointment_status, s.service_name, r.room_name,
                (SELECT COUNT(*) FROM appointment_checkins k WHERE k.appointment_id = a.id AND k.checkin_status = 'checked_in') AS checked_in
         FROM appointments a
         JOIN services s ON s.id = a.service_id
         LEFT JOIN rooms r ON r.id = a.room_id
         WHERE a.customer_id = ? AND a.appointment_status IN ('pending', 'confirmed')
           AND CONCAT(a.appointment_date, ' ', a.end_time) > ?
         ORDER BY a.appointment_date, a.start_time LIMIT 20"
    );
    $st->execute([$customerId, date('Y-m-d H:i:s')]);
    return $st->fetchAll();
}