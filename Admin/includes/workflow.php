<?php
declare(strict_types=1);

/*
 * Booking workflow: one place that answers "which stage is this appointment in, how well is it
 * staffed, and what must happen next?". Appointment Management, Therapist Assignment, QR Check-in and
 * Payments all read it, so the guidance is identical everywhere.
 *
 * Policy: strict 1:1 staffing. guest_count guests need guest_count therapists.
 * Payment status is reported separately and never changes the appointment stage.
 */

require_once __DIR__ . '/therapists-data.php';

const WF_ASSIGNMENT = [
    'awaiting' => 'Awaiting Assignment',
    'recommended' => 'Recommendations Ready',
    'partial'  => 'Partially Assigned',
    'full'     => 'Fully Assigned',
    'conflict' => 'Assignment Conflict',
];

function wf_active(string $status): bool
{
    return in_array($status, ['pending', 'confirmed'], true);
}

/**
 * Staffing picture of one appointment.
 * $a needs: id, appointment_status, appointment_date, start_time, end_time, guest_count, service_name.
 * @return array{status:string,label:string,required:int,assigned:int,missing:int,guests:array,conflicts:array}
 */
function wf_staffing(PDO $pdo, array $a, ?array $base = null, ?array $assignMap = null): array
{
    $id       = (int)$a['id'];
    $required = max(1, (int)($a['guest_count'] ?? 1));
    $map      = $assignMap ?? (tg_assigned_many($pdo, [$id])[$id] ?? []);
    ksort($map);

    $guests    = [];
    $conflicts = [];
    $status    = (string)$a['appointment_status'];
    $check     = wf_active($status) || $status === 'completed';
    if ($check && $map && $base === null) {
        $base = ta_base($pdo);
    }

    for ($g = 1; $g <= $required; $g++) {
        $slot = $map[$g] ?? null;
        $row  = ['guest_no' => $g, 'therapist_id' => $slot ? (int)$slot['id'] : 0, 'therapist' => $slot ? (string)$slot['name'] : '', 'problem' => ''];
        if ($slot && wf_active($status)) {
            $el = ta_eligibility(
                $pdo, $base, (int)$slot['id'], (string)$a['appointment_date'],
                appt_minutes((string)$a['start_time']), appt_minutes((string)$a['end_time']),
                $id, (string)($a['service_name'] ?? '')
            );
            if (!$el['eligible']) {
                $row['problem'] = $el['reason'] !== '' ? $el['reason'] : 'Therapist unavailable';
                $conflicts[]    = 'Guest ' . $g . ': ' . $slot['name'] . ' – ' . $row['problem'];
            }
        }
        $guests[] = $row;
    }
    foreach ($map as $g => $slot) {
        if ($g > $required) {
            $conflicts[] = 'Guest ' . $g . ' no longer exists (booking has ' . $required . ' guest' . ($required === 1 ? '' : 's') . '): remove ' . $slot['name'];
        }
    }
    $assigned = count(array_filter($guests, static fn(array $x): bool => $x['therapist_id'] > 0));

    if ($conflicts) {
        $key = 'conflict';
    } elseif ($assigned === 0) {
        $key = 'awaiting';
        /* Recommendations are ready when the engine can staff every guest with an eligible therapist. */
        if ($status === 'confirmed' && (string)$a['appointment_date'] >= date('Y-m-d')) {
            $base ??= ta_base($pdo);
            if (sa_eligible_count($pdo, $a, $base) >= $required) {
                $key = 'recommended';
            }
        }
    } elseif ($assigned < $required) {
        $key = 'partial';
    } else {
        $key = 'full';
    }

    return [
        'status'    => $key,
        'label'     => WF_ASSIGNMENT[$key],
        'required'  => $required,
        'assigned'  => $assigned,
        'missing'   => $required - $assigned,
        'guests'    => $guests,
        'conflicts' => $conflicts,
    ];
}

function wf_is_fully_assigned(PDO $pdo, int $apptId): bool
{
    $st = $pdo->prepare('SELECT id, appointment_status, appointment_date, start_time, end_time, guest_count FROM appointments WHERE id = ?');
    $st->execute([$apptId]);
    $a = $st->fetch();
    if (!$a) {
        return false;
    }
    $required = max(1, (int)$a['guest_count']);
    $map      = tg_assigned($pdo, $apptId);
    $valid    = array_filter($map, static fn($tid, $g): bool => $g >= 1 && $g <= $required && $tid > 0, ARRAY_FILTER_USE_BOTH);
    return count($valid) === $required;
}

function wf_checked_in(PDO $pdo, int $apptId): bool
{
    try {
        $st = $pdo->prepare("SELECT 1 FROM appointment_checkins WHERE appointment_id = ? AND checkin_status = 'checked_in' LIMIT 1");
        $st->execute([$apptId]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

/** Payment line, independent from the appointment stage. */
function wf_payment(PDO $pdo, array $a): array
{
    $ps     = (string)($a['payment_status'] ?? 'pending');
    $choice = (string)($a['payment_choice'] ?? '');
    $awaiting = 0;
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE appointment_id = ? AND verification_status = 'pending_verification'");
        $st->execute([(int)$a['id']]);
        $awaiting = (int)$st->fetchColumn();
    } catch (Throwable $e) {
    }
    if ($awaiting > 0) {
        return ['key' => 'verification', 'label' => 'Pending payment verification', 'next' => 'Open Payments and approve or reject the submitted proof.'];
    }
    if ($ps === 'paid') {
        return ['key' => 'paid', 'label' => 'Paid', 'next' => ''];
    }
    if ($ps === 'refunded') {
        return ['key' => 'refunded', 'label' => 'Refunded', 'next' => ''];
    }
    if ($ps === 'deposit') {
        return ['key' => 'deposit', 'label' => 'Downpayment received', 'next' => 'Collect the remaining balance (at the spa or in Payments).'];
    }
    if ($choice === 'pay_at_spa') {
        return ['key' => 'pay_at_spa', 'label' => 'Pay at spa', 'next' => 'Collect payment at the spa.'];
    }
    return ['key' => 'pending', 'label' => 'Payment pending', 'next' => 'Waiting for the guest\'s downpayment or payment proof.'];
}

/**
 * Current stage and the next required action.
 * $staff comes from wf_staffing(); $checkedIn is whether the guest has arrived.
 * @return array{key:string,label:string,next:string,page:string,tone:string,step:int}
 */
function wf_stage(array $a, array $staff, bool $checkedIn): array
{
    $st    = (string)$a['appointment_status'];
    $need  = $staff['missing'];
    $mk    = static fn(string $key, string $label, string $next, string $page, string $tone, int $step): array
        => ['key' => $key, 'label' => $label, 'next' => $next, 'page' => $page, 'tone' => $tone, 'step' => $step];

    switch ($st) {
        case 'pending':
            return $mk('review', 'Awaiting Admin Review', 'Confirm or reject this booking in Appointment Management.', 'appointments', 'warn', 1);
        case 'cancelled':
            return $mk('cancelled', 'Cancelled', 'Workflow stopped. No further action is needed.', 'appointments', 'off', 0);
        case 'no_show':
            return $mk('no_show', 'No-show', 'Workflow stopped. The guest did not arrive.', 'appointments', 'off', 0);
        case 'completed':
            return $mk('completed', 'Completed', 'Treatment finished. Review the payment balance if any is outstanding.', 'payments', 'done', 6);
    }
    if ($st !== 'confirmed') {
        return $mk('unknown', ucfirst($st), '', 'appointments', 'off', 0);
    }
    if ($staff['status'] === 'conflict') {
        return $mk('assignment', 'Assignment Conflict', 'Resolve in Therapist Assignment: ' . $staff['conflicts'][0], 'therapist-assignment', 'danger', 3);
    }
    if ($staff['status'] === 'recommended') {
        return $mk('assignment', 'Recommendations Ready', 'Review the recommended therapists (' . $staff['required'] . ', 1 per guest) and click Confirm Assignment.', 'therapist-assignment', 'warn', 3);
    }
    if ($staff['status'] !== 'full') {
        $n = $staff['required'];
        return $mk('assignment', 'Therapist Assignment', 'Assign ' . $need . ' more therapist' . ($need === 1 ? '' : 's') . ' (' . $staff['assigned'] . '/' . $n . ' assigned, 1 per guest).', 'therapist-assignment', 'warn', 3);
    }
    if (!$checkedIn) {
        return $mk('checkin', 'Ready for Check-in', 'Check the guest in at QR Check-in when they arrive.', 'qr-checkin', 'ok', 4);
    }
    return $mk('treatment', 'In Treatment', 'Mark the appointment Completed once the treatment is finished.', 'appointments', 'ok', 5);
}

/** Everything the four admin pages need to show, for one appointment row. */
function wf_describe(PDO $pdo, array $a, ?array $base = null, ?array $assignMap = null): array
{
    $staff   = wf_staffing($pdo, $a, $base, $assignMap);
    $in      = ((string)$a['appointment_status'] === 'confirmed') ? wf_checked_in($pdo, (int)$a['id']) : ((string)$a['appointment_status'] === 'completed');
    $stage   = wf_stage($a, $staff, $in);
    return [
        'stage'      => $stage,
        'assignment' => ['status' => $staff['status'], 'label' => $staff['label'], 'required' => $staff['required'], 'assigned' => $staff['assigned'], 'progress' => $staff['assigned'] . '/' . $staff['required'], 'conflicts' => $staff['conflicts']],
        'payment'    => wf_payment($pdo, $a),
        'checked_in' => $in,
    ];
}

/** wf_describe() for an appointment id (loads the needed columns). */
function wf_describe_id(PDO $pdo, int $apptId): ?array
{
    $st = $pdo->prepare(
        'SELECT a.id, a.appointment_status, a.payment_status, a.payment_choice, a.appointment_date, a.start_time, a.end_time, a.guest_count, s.service_name
         FROM appointments a LEFT JOIN services s ON s.id = a.service_id WHERE a.id = ?'
    );
    $st->execute([$apptId]);
    $a = $st->fetch();
    return $a ? wf_describe($pdo, $a) : null;
}

/** wf_describe() for many appointments, keyed by id (one query for rows, one for assignments). */
function wf_describe_many(PDO $pdo, array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare(
        'SELECT a.id, a.appointment_status, a.payment_status, a.payment_choice, a.appointment_date, a.start_time, a.end_time, a.guest_count, s.service_name
         FROM appointments a LEFT JOIN services s ON s.id = a.service_id WHERE a.id IN (' . $in . ')'
    );
    $st->execute($ids);
    $rows   = $st->fetchAll();
    $assign = tg_assigned_many($pdo, $ids);
    $base   = null;
    foreach ($rows as $r) {
        if (wf_active((string)$r['appointment_status']) && !empty($assign[(int)$r['id']])) {
            $base = ta_base($pdo);
            break;
        }
    }
    $out = [];
    foreach ($rows as $r) {
        $out[(int)$r['id']] = wf_describe($pdo, $r, $base, $assign[(int)$r['id']] ?? []);
    }
    return $out;
}

/**
 * After a reschedule: re-check every assigned therapist against the new date, time and room window.
 * Therapists that are no longer free are released (logged) so the booking returns to the assignment queue;
 * the others keep their guests.
 * @return string[] one message per released guest slot
 */
function wf_review_assignments(PDO $pdo, int $apptId, int $adminId, string $reason): array
{
    if (!tg_ready($pdo)) {
        return [];
    }
    $a = ta_appt_row($pdo, $apptId, true);
    if (!$a) {
        return [];
    }
    $map = tg_assigned($pdo, $apptId);
    if (!$map) {
        return [];
    }
    $base     = ta_base($pdo);
    $required = max(1, (int)$a['guest_count']);
    $date     = (string)$a['appointment_date'];
    $s        = appt_minutes((string)$a['start_time']);
    $e        = appt_minutes((string)$a['end_time']);
    $released = [];
    $del = $pdo->prepare('DELETE FROM appointment_therapists WHERE appointment_id = ? AND guest_no = ?');
    $log = $pdo->prepare('INSERT INTO therapist_assignment_logs (appointment_id, previous_therapist_id, new_therapist_id, assigned_by, notes) VALUES (?, ?, NULL, ?, ?)');
    foreach ($map as $g => $tid) {
        $why = '';
        if ($g > $required) {
            $why = 'guest no longer on the booking';
        } else {
            $el = ta_eligibility($pdo, $base, $tid, $date, $s, $e, $apptId, (string)$a['service_name'], true);
            if (!$el['eligible']) {
                $why = $el['reason'] !== '' ? $el['reason'] : 'unavailable';
            }
        }
        if ($why === '') {
            continue;
        }
        $del->execute([$apptId, $g]);
        $name = (string)($base['th'][$tid]['full_name'] ?? ('Therapist #' . $tid));
        $note = mb_substr('Released after ' . $reason . ': guest ' . $g . ', ' . $why . '.', 0, 300);
        $log->execute([$apptId, $tid, $adminId ?: null, $note]);
        $released[] = 'Guest ' . $g . ' (' . $name . ' – ' . $why . ')';
    }
    if ($released) {
        tg_mirror($pdo, $apptId);
    }
    return $released;
}

/** Compact stage + next-action markup for server-rendered tables. */
function wf_chip_html(?array $w): string
{
    if (!$w) {
        return '';
    }
    $st = $w['stage'];
    $as = $w['assignment'];
    $showAssign = in_array($st['key'], ['assignment', 'checkin', 'treatment'], true);
    $html  = '<span class="wf-chip wf-' . e($st['tone']) . '" title="' . e($st['next']) . '">' . e($st['label']) . '</span>';
    if ($showAssign) {
        $html .= '<span class="wf-assign wf-as-' . e($as['status']) . '">' . e($as['progress']) . ' therapists · ' . e($as['label']) . '</span>';
    }
    if ($st['next'] !== '') {
        $html .= '<span class="wf-next">Next: ' . e($st['next']) . '</span>';
    }
    return '<span class="wf-block">' . $html . '</span>';
}

require_once __DIR__ . '/smart-assignment.php';
