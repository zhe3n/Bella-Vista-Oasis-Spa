<?php
declare(strict_types=1);

require_once __DIR__ . '/customer-name.php';

/*
 * Admin side of online payment verification. Reuses the existing billing engine
 * (bill_figures / bill_sync_status) so the Payment Management ledger, the
 * appointment's payment_status and the customer's account always agree.
 */

require_once __DIR__ . '/billing-data.php';
require_once __DIR__ . '/payment-verification.php';

function pvx_appt_where(string $kind): string
{
    if ($kind === 'paid_full') {
        return "a.payment_status = 'paid'";
    }
    return "a.appointment_status IN ('pending', 'confirmed', 'completed') AND a.payment_status NOT IN ('paid', 'refunded') AND (a.payment_choice = 'pay_at_spa' OR a.payment_status = 'deposit')";
}

function pvx_appt_count(PDO $pdo, string $kind): int
{
    return (int)$pdo->query(
        'SELECT COUNT(*) FROM appointments a JOIN customers c ON c.id = a.customer_id JOIN services s ON s.id = a.service_id WHERE ' . pvx_appt_where($kind)
    )->fetchColumn();
}

function pvx_counts(PDO $pdo): array
{
    $out = ['all' => 0, 'pending_verification' => 0, 'approved' => 0, 'rejected' => 0, 'paid_full' => 0, 'pay_at_spa' => 0];
    foreach ($pdo->query('SELECT verification_status AS s, COUNT(*) AS c FROM payments WHERE verification_status IS NOT NULL GROUP BY verification_status')->fetchAll() as $r) {
        $out[(string)$r['s']] = (int)$r['c'];
        $out['all'] += (int)$r['c'];
    }
    $out['paid_full']  = pvx_appt_count($pdo, 'paid_full');
    $out['pay_at_spa'] = pvx_appt_count($pdo, 'pay_at_spa');
    return $out;
}

function pvx_row_out(array $r): array
{
    $submitted = round((float)$r['amount'], 2);
    $expected  = $r['expected_amount'] !== null ? round((float)$r['expected_amount'], 2) : null;
    $total     = $r['total_amount'] !== null ? round((float)$r['total_amount'], 2) : round((float)$r['appt_total'], 2);
    $type      = (string)$r['payment_type'];
    $blocked   = '';
    if (in_array((string)$r['appt_status'], ['cancelled', 'no_show'], true) || (string)$r['appt_ps'] === 'refunded') {
        $blocked = 'The appointment is ' . str_replace('_', ' ', (string)$r['appt_status']) . '. Reject this payment, or refund it manually.';
    } elseif ($type !== 'balance' && (float)$r['valid_paid'] > 0.004 && (string)$r['verification_status'] === 'pending_verification') {
        $blocked = 'Another payment is already recorded for this appointment. Review the ledger before deciding.';
    } elseif ($type === 'balance' && (float)$r['valid_paid'] <= 0.004 && (string)$r['verification_status'] === 'pending_verification') {
        $blocked = 'No earlier payment is on file for this balance payment. Reject it.';
    } elseif ($expected !== null && abs($submitted - $expected) > 0.004) {
        $blocked = 'The submitted amount does not match the expected amount. Reject this payment.';
    }
    return [
        'id'             => (int)$r['id'],
        'appointment_id' => (int)$r['appointment_id'],
        'code'           => pv_code((int)$r['appointment_id']),
        'customer'       => (string)($r['customer_name'] ?? 'Unknown guest'),
        'customer_first' => cname_parts($r['customer_first_raw'] ?? null, $r['customer_last_raw'] ?? null, $r['customer_full_raw'] ?? ($r['customer_name'] ?? null))['first'],
        'customer_last'  => cname_parts($r['customer_first_raw'] ?? null, $r['customer_last_raw'] ?? null, $r['customer_full_raw'] ?? ($r['customer_name'] ?? null))['last'],
        'service'        => (string)($r['service_name'] ?? '—'),
        'appt_date'      => $r['appointment_date'] ? date('M j, Y', strtotime((string)$r['appointment_date'])) . ' · ' . date('g:i A', strtotime((string)$r['start_time'])) : '—',
        'total'          => $total,
        'type'           => $type,
        'type_label'     => PV_TYPES[$type] ?? '—',
        'appt_status'    => (string)$r['appt_status'],
        'expected'       => $expected,
        'submitted'      => $submitted,
        'mismatch'       => $expected !== null && abs($submitted - $expected) > 0.004,
        'remaining'      => $r['remaining_balance'] !== null ? round((float)$r['remaining_balance'], 2) : round(max(0.0, $total - $submitted), 2),
        'method'         => (string)$r['payment_method'],
        'reference'      => (string)$r['external_reference'],
        'has_proof'      => bill_can_authorize() && (string)$r['screenshot_path'] !== '' && pv_proof_file((string)$r['screenshot_path']) !== null,
        'balance_before' => $r['balance_before'] !== null ? round((float)$r['balance_before'], 2) : null,
        'balance_after'  => $r['balance_after'] !== null ? round((float)$r['balance_after'], 2) : null,
        'proof_url'      => bill_can_authorize() ? ADMIN_URL . '/payment-proof.php?id=' . (int)$r['id'] : null,
        'submitted_at'   => $r['submitted_at'] ? date('M j, Y g:i A', strtotime((string)$r['submitted_at'])) : '—',
        'status'         => (string)$r['verification_status'],
        'status_label'   => PV_STATUS[(string)$r['verification_status']] ?? '',
        'reason'         => (string)($r['rejection_reason'] ?? ''),
        'verified_by'    => (string)($r['verifier'] ?? ''),
        'verified_at'    => $r['verified_at'] ? date('M j, Y g:i A', strtotime((string)$r['verified_at'])) : '',
        'resubmits'      => (int)$r['resubmit_count'],
        'invoice'        => (string)($r['invoice_number'] ?? ''),
        'blocked'        => $blocked,
    ];
}

function pvx_list(PDO $pdo, string $status = 'pending_verification', int $limit = 100): array
{
    if ($status !== 'all' && !isset(PV_STATUS[$status])) {
        $status = 'pending_verification';
    }
    $order = $status === 'pending_verification' ? 'p.submitted_at ASC, p.id ASC' : ($status === 'all' ? 'p.submitted_at DESC, p.id DESC' : 'p.verified_at DESC, p.id DESC');
    $st = $pdo->prepare(
        "SELECT p.id, p.appointment_id, p.amount, p.payment_method, p.external_reference, p.payment_type, p.total_amount, p.expected_amount,
                p.remaining_balance, p.screenshot_path, p.verification_status, p.rejection_reason, p.verified_at, p.submitted_at, p.resubmit_count,
                p.invoice_number, p.balance_before, p.balance_after, " . CNAME_SQL_C . " AS customer_name, c.first_name AS customer_first_raw, c.last_name AS customer_last_raw, c.full_name AS customer_full_raw, s.service_name, adm.full_name AS verifier,
                a.appointment_date, a.start_time, a.total_amount AS appt_total, a.appointment_status AS appt_status, a.payment_status AS appt_ps,
                (SELECT COALESCE(SUM(v.amount), 0) FROM payments v WHERE v.appointment_id = p.appointment_id AND v.id <> p.id AND v.payment_status IN ('paid', 'deposit')) AS valid_paid
           FROM payments p
           JOIN appointments a ON a.id = p.appointment_id
           LEFT JOIN customers c ON c.id = p.customer_id
           LEFT JOIN services s ON s.id = a.service_id
           LEFT JOIN administrators adm ON adm.id = p.verified_by
          WHERE " . ($status === 'all' ? 'p.verification_status IS NOT NULL AND ? = ?' : 'p.verification_status = ?') . "
          ORDER BY $order
          LIMIT " . max(1, min(200, $limit))
    );
    $st->execute($status === 'all' ? ['all', 'all'] : [$status]);
    return array_map('pvx_row_out', $st->fetchAll());
}

function pvx_one(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare(
        "SELECT p.id, p.appointment_id, p.amount, p.payment_method, p.external_reference, p.payment_type, p.total_amount, p.expected_amount,
                p.remaining_balance, p.screenshot_path, p.verification_status, p.rejection_reason, p.verified_at, p.submitted_at, p.resubmit_count,
                p.invoice_number, p.balance_before, p.balance_after, " . CNAME_SQL_C . " AS customer_name, c.first_name AS customer_first_raw, c.last_name AS customer_last_raw, c.full_name AS customer_full_raw, s.service_name, adm.full_name AS verifier,
                a.appointment_date, a.start_time, a.total_amount AS appt_total, a.appointment_status AS appt_status, a.payment_status AS appt_ps,
                (SELECT COALESCE(SUM(v.amount), 0) FROM payments v WHERE v.appointment_id = p.appointment_id AND v.id <> p.id AND v.payment_status IN ('paid', 'deposit')) AS valid_paid
           FROM payments p
           JOIN appointments a ON a.id = p.appointment_id
           LEFT JOIN customers c ON c.id = p.customer_id
           LEFT JOIN services s ON s.id = a.service_id
           LEFT JOIN administrators adm ON adm.id = p.verified_by
          WHERE p.id = ? AND p.verification_status IS NOT NULL"
    );
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ? pvx_row_out($r) : null;
}

function pvx_summary(PDO $pdo, int $apptId): ?array
{
    $f = bill_figures($pdo, $apptId, false);
    if (!$f) {
        return null;
    }
    $c = $pdo->prepare('SELECT payment_choice FROM appointments WHERE id = ?');
    $c->execute([$apptId]);
    return [
        'appointment_id' => $apptId,
        'code'           => pv_code($apptId),
        'appt_status'    => (string)$f['appointment_status'],
        'payment_status' => (string)$f['payment_status'],
        'choice'         => (string)$c->fetchColumn(),
        'total'          => (float)$f['net'],
        'paid'           => (float)$f['received'],
        'balance'        => (float)$f['balance'],
    ];
}

/** Everything that ever happened to an appointment's money: online submissions (incl. rejected), cash, choices. Oldest first. */
function pvx_timeline(PDO $pdo, int $apptId): array
{
    $legacy = ['paid' => 'Paid', 'deposit' => 'Deposit', 'refunded' => 'Refunded', 'voided' => 'Voided', 'settled' => 'Settled', 'pending' => 'Pending'];
    $st = $pdo->prepare(
        'SELECT p.*, v.full_name AS verifier, pr.full_name AS processor
           FROM payments p
           LEFT JOIN administrators v ON v.id = p.verified_by
           LEFT JOIN administrators pr ON pr.id = p.processed_by
          WHERE p.appointment_id = ? ORDER BY p.id ASC'
    );
    $st->execute([$apptId]);
    $items = [];
    foreach ($st->fetchAll() as $p) {
        $online = $p['verification_status'] !== null;
        $when   = $p['submitted_at'] ?: ($p['payment_date'] ?: $p['created_at']);
        $kind   = $online ? (PV_TYPES[(string)$p['payment_type']] ?? 'Online payment')
            : ((string)$p['payment_method'] === 'Cash' ? 'Cash received at spa' : ((string)$p['payment_status'] === 'deposit' ? 'Deposit recorded' : 'Payment recorded'));
        $items[] = [
            'ts'          => (string)$when,
            'at'          => date('M j, Y g:i A', strtotime((string)$when)),
            'kind'        => $kind,
            'amount'      => round((float)$p['amount'], 2),
            'method'      => (string)($p['payment_method'] ?: '—'),
            'reference'   => (string)($p['external_reference'] ?? ''),
            'status'      => $online ? PV_STATUS[(string)$p['verification_status']] : ($legacy[(string)$p['payment_status']] ?? ucfirst((string)$p['payment_status'])),
            'status_key'  => $online ? (string)$p['verification_status'] : (string)$p['payment_status'],
            'reason'      => (string)($p['rejection_reason'] ?? ''),
            'by'          => $online ? (string)($p['verifier'] ?? '') : (string)($p['processor'] ?? ''),
            'decided_at'  => $p['verified_at'] ? date('M j, Y g:i A', strtotime((string)$p['verified_at'])) : '',
            'balance_before' => $p['balance_before'] !== null ? round((float)$p['balance_before'], 2) : null,
            'balance_after'  => $p['balance_after'] !== null ? round((float)$p['balance_after'], 2) : null,
            'payment_id'  => (int)$p['id'],
            'proof_url'   => ($online && bill_can_authorize() && (string)$p['screenshot_path'] !== '' && pv_proof_file((string)$p['screenshot_path']) !== null) ? ADMIN_URL . '/payment-proof.php?id=' . (int)$p['id'] : null,
            'resubmission' => $online && $p['resubmission_of'] !== null,
        ];
    }
    $ev = $pdo->prepare("SELECT created_at, reason FROM payment_audit WHERE appointment_id = ? AND action = 'cash_pick' ORDER BY id ASC");
    $ev->execute([$apptId]);
    foreach ($ev->fetchAll() as $e) {
        $items[] = ['ts' => (string)$e['created_at'], 'at' => date('M j, Y g:i A', strtotime((string)$e['created_at'])), 'kind' => 'Chose Pay at Spa (cash)', 'amount' => 0.0, 'method' => 'Cash', 'reference' => '', 'status' => 'Pay at Spa', 'status_key' => 'pay_at_spa', 'reason' => '', 'by' => '', 'decided_at' => '', 'balance_before' => null, 'balance_after' => null, 'payment_id' => 0, 'proof_url' => null, 'resubmission' => false];
    }
    usort($items, static fn(array $a, array $b): int => strcmp($a['ts'], $b['ts']));
    return $items;
}

/** Appointment-level lists for the "Paid in Full" and "Pay at Spa" tabs. */
function pvx_appts(PDO $pdo, string $kind, int $limit = 100): array
{
    $limit = max(1, min(200, $limit));
    $where = pvx_appt_where($kind);
    $order = $kind === 'paid_full'
        ? '(SELECT MAX(COALESCE(p.payment_date, p.created_at)) FROM payments p WHERE p.appointment_id = a.id) DESC, a.id DESC'
        : 'a.appointment_date ASC, a.start_time ASC';
    $rows = $pdo->query(
        "SELECT a.id, a.appointment_date, a.start_time, a.appointment_status, a.payment_status, a.payment_choice, " . CNAME_SQL_C . " AS customer_name, c.first_name AS customer_first_raw, c.last_name AS customer_last_raw, c.full_name AS customer_full_raw, s.service_name,
                (SELECT COUNT(*) FROM payments pv WHERE pv.appointment_id = a.id AND pv.verification_status = 'pending_verification') AS pending_n,
                (SELECT MAX(COALESCE(p.payment_date, p.created_at)) FROM payments p WHERE p.appointment_id = a.id AND p.payment_status IN ('paid', 'deposit')) AS last_paid
           FROM appointments a
           JOIN customers c ON c.id = a.customer_id
           JOIN services s ON s.id = a.service_id
          WHERE $where ORDER BY $order LIMIT $limit"
    )->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $f = bill_figures($pdo, (int)$r['id'], false);
        if (!$f) {
            continue;
        }
        $ps = (string)$r['payment_status'];
        $out[] = [
            'id'          => (int)$r['id'],
            'code'        => pv_code((int)$r['id']),
            'customer'    => (string)$r['customer_name'],
            'service'     => (string)$r['service_name'],
            'appt_date'   => date('M j, Y', strtotime((string)$r['appointment_date'])) . ' · ' . date('g:i A', strtotime((string)$r['start_time'])),
            'appt_status' => (string)$r['appointment_status'],
            'option'      => $ps === 'paid' ? 'Paid in Full' : ($ps === 'deposit' ? 'Downpayment · balance due at spa' : 'Pay at Spa (Cash)'),
            'total'       => (float)$f['net'],
            'paid'        => (float)$f['received'],
            'balance'     => (float)$f['balance'],
            'pending_n'   => (int)$r['pending_n'],
            'last_paid'   => $r['last_paid'] ? date('M j, Y g:i A', strtotime((string)$r['last_paid'])) : '—',
            'can_cash'    => bill_can_authorize() && in_array((string)$r['appointment_status'], ['confirmed', 'completed'], true) && $f['balance'] > 0.004,
            'cash_note'   => (string)$r['appointment_status'] === 'pending' ? 'Confirm the booking in Appointments before recording cash.' : '',
        ];
    }
    return $out;
}

function pvx_approve(PDO $pdo, int $adminId, int $paymentId): array
{
    $fail = static fn(string $m): array => ['ok' => false, 'error' => $m];
    if (!pv_ready($pdo)) {
        return $fail('Run database/payment_verification_migration.sql first.');
    }
    if (!bill_can_authorize() || $adminId < 1) {
        return $fail('Your account is not permitted to approve payments.');
    }
    if ($paymentId < 1) {
        return $fail('Select a payment to approve.');
    }

    try {
        $pdo->beginTransaction();

        $st = $pdo->prepare('SELECT * FROM payments WHERE id = ? FOR UPDATE');
        $st->execute([$paymentId]);
        $p = $st->fetch();
        if (!$p || $p['verification_status'] === null) {
            $pdo->rollBack();
            return $fail('That payment submission no longer exists.');
        }
        if ($p['verification_status'] !== 'pending_verification') {
            $pdo->rollBack();
            return $fail('This payment was already ' . strtolower(PV_STATUS[(string)$p['verification_status']] ?? 'processed') . '. It cannot be processed twice.');
        }

        $apptId = (int)$p['appointment_id'];
        $f = bill_figures($pdo, $apptId, true);
        if (!$f) {
            $pdo->rollBack();
            return $fail('The appointment for this payment no longer exists.');
        }
        if (in_array((string)$f['appointment_status'], ['cancelled', 'no_show'], true) || (string)$f['payment_status'] === 'refunded') {
            $pdo->rollBack();
            return $fail('The appointment is ' . str_replace('_', ' ', (string)$f['appointment_status']) . '. Reject this payment instead.');
        }
        $type = (string)$p['payment_type'];
        if ($type === 'balance') {
            if ($f['valid_rows'] <= 0.004) {
                $pdo->rollBack();
                return $fail('No earlier payment is on file for this balance payment. Reject it so the customer can pay correctly.');
            }
        } elseif ($f['valid_rows'] > 0.004) {
            $pdo->rollBack();
            return $fail('Another payment is already recorded for this appointment, so this one cannot be approved automatically. Review the ledger first.');
        }

        $amount = round((float)$p['amount'], 2);
        $total  = round((float)$p['total_amount'], 2);
        $exp    = round((float)$p['expected_amount'], 2);
        if (!isset(PV_TYPES[$type]) || $total <= 0 || $exp <= 0) {
            $pdo->rollBack();
            return $fail('This submission is missing its payment details. Reject it so the customer can resubmit.');
        }
        if (abs($amount - $exp) > 0.004) {
            $pdo->rollBack();
            return $fail('The submitted amount (' . pv_money($amount) . ') does not match the expected amount (' . pv_money($exp) . '). Reject this payment.');
        }
        if (abs($total - round((float)$f['total'], 2)) > 0.004) {
            $pdo->rollBack();
            return $fail('The appointment total changed after this proof was submitted. Reject it so the customer can resubmit the correct amount.');
        }
        if ($amount > $f['balance'] + 0.004) {
            $pdo->rollBack();
            return $fail('The submitted amount is higher than the outstanding balance of ' . pv_money((float)$f['balance']) . '. Reject this payment.');
        }

        $balanceBefore = (float)$f['balance'];
        $now    = date('Y-m-d H:i:s');
        $status = $type === 'downpayment' ? 'deposit' : 'paid';
        $ttype  = $type === 'downpayment' ? 'deposit' : 'payment';
        $inv    = 'BVO-INV-' . str_pad((string)$paymentId, 4, '0', STR_PAD_LEFT);

        $upd = $pdo->prepare(
            "UPDATE payments SET verification_status = 'approved', payment_status = ?, transaction_type = ?, verified_by = ?, verified_at = ?, payment_date = ?,
                    processed_by = ?, rejection_reason = NULL, invoice_number = COALESCE(invoice_number, ?)
              WHERE id = ? AND verification_status = 'pending_verification'"
        );
        $upd->execute([$status, $ttype, $adminId, $now, $now, $adminId, $inv, $paymentId]);
        if ($upd->rowCount() !== 1) {
            $pdo->rollBack();
            return $fail('This payment was just processed by someone else.');
        }

        /* The existing engine decides paid vs deposit from the money actually approved. */
        bill_sync_status($pdo, $apptId, 'pending');
        if ($type === 'downpayment') {
            $pdo->prepare('UPDATE appointments SET downpayment_amount = ? WHERE id = ?')->execute([$amount, $apptId]);
        }
        $after     = bill_figures($pdo, $apptId, false);
        $remaining = $after ? (float)$after['balance'] : max(0.0, round($balanceBefore - $amount, 2));
        if ($remaining <= 0.004) {
            /* same as the front-desk settle: once fully paid, deposit rows become 'paid' (type stays 'deposit') */
            $pdo->prepare("UPDATE payments SET payment_status = 'paid' WHERE appointment_id = ? AND payment_status = 'deposit'")->execute([$apptId]);
        }
        $pdo->prepare('UPDATE payments SET remaining_balance = ?, balance_before = ?, balance_after = ? WHERE id = ?')->execute([$remaining, $balanceBefore, $remaining, $paymentId]);
        /* Verified money received: the pending booking is now confirmed (same transition as Appointments > Confirm). */
        $confirmed = $pdo->prepare("UPDATE appointments SET appointment_status = 'confirmed' WHERE id = ? AND appointment_status = 'pending'");
        $confirmed->execute([$apptId]);

        pv_audit($pdo, $paymentId, $apptId, 'approve', $amount, 'Online ' . strtolower(PV_TYPES[$type]) . ' approved · balance ' . pv_money($balanceBefore) . ' to ' . pv_money($remaining) . ($remaining > 0.004 ? '' : ' (paid in full)') . ($confirmed->rowCount() > 0 ? ' · booking confirmed' : ''), $adminId);

        $pdo->commit();
        return [
            'ok'                 => true,
            'message'            => PV_TYPES[$type] . ' of ' . pv_money($amount) . ' approved' . ($remaining > 0.004 ? '. Remaining balance: ' . pv_money($remaining) . '.' : '. Paid in full.') . ($confirmed->rowCount() > 0 ? ' The booking is now confirmed.' : ''),
            'appointment_status' => $remaining > 0.004 ? 'deposit' : 'paid',
            'booking_confirmed'  => $confirmed->rowCount() > 0,
            'remaining'          => $remaining,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BVO payment approve] ' . get_class($e) . ': ' . $e->getMessage());
        return $fail('Unable to approve the payment right now.');
    }
}

function pvx_reject(PDO $pdo, int $adminId, int $paymentId, string $reason): array
{
    $fail = static fn(string $m): array => ['ok' => false, 'error' => $m];
    if (!pv_ready($pdo)) {
        return $fail('Run database/payment_verification_migration.sql first.');
    }
    if (!bill_can_authorize() || $adminId < 1) {
        return $fail('Your account is not permitted to reject payments.');
    }
    $reason = trim((string)preg_replace('/\s+/', ' ', $reason));
    if (mb_strlen($reason) < 5) {
        return $fail('Enter a rejection reason of at least 5 characters. The customer will see it.');
    }
    if (mb_strlen($reason) > 255) {
        return $fail('The rejection reason must be 255 characters or fewer.');
    }

    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, appointment_id, amount, verification_status FROM payments WHERE id = ? FOR UPDATE');
        $st->execute([$paymentId]);
        $p = $st->fetch();
        if (!$p || $p['verification_status'] === null) {
            $pdo->rollBack();
            return $fail('That payment submission no longer exists.');
        }
        if ($p['verification_status'] !== 'pending_verification') {
            $pdo->rollBack();
            return $fail('This payment was already ' . strtolower(PV_STATUS[(string)$p['verification_status']] ?? 'processed') . '. It cannot be processed twice.');
        }
        $now = date('Y-m-d H:i:s');
        $upd = $pdo->prepare(
            "UPDATE payments SET verification_status = 'rejected', payment_status = 'rejected', reference_key = NULL, rejection_reason = ?, verified_by = ?, verified_at = ?, processed_by = ?
              WHERE id = ? AND verification_status = 'pending_verification'"
        );
        $upd->execute([$reason, $adminId, $now, $adminId, $paymentId]);
        if ($upd->rowCount() !== 1) {
            $pdo->rollBack();
            return $fail('This payment was just processed by someone else.');
        }
        pv_audit($pdo, $paymentId, (int)$p['appointment_id'], 'reject', round((float)$p['amount'], 2), $reason, $adminId);
        $pdo->commit();
        return ['ok' => true, 'message' => 'Payment rejected. The customer can see your reason and upload corrected proof.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BVO payment reject] ' . get_class($e) . ': ' . $e->getMessage());
        return $fail('Unable to reject the payment right now.');
    }
}