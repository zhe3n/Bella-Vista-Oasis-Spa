<?php
declare(strict_types=1);

/*
 * Admin side of online payment verification. Reuses the existing billing engine
 * (bill_figures / bill_sync_status) so the Payment Management ledger, the
 * appointment's payment_status and the customer's account always agree.
 */

require_once __DIR__ . '/billing-data.php';
require_once __DIR__ . '/payment-verification.php';

function pvx_counts(PDO $pdo): array
{
    $out = ['pending_verification' => 0, 'approved' => 0, 'rejected' => 0];
    foreach ($pdo->query('SELECT verification_status AS s, COUNT(*) AS c FROM payments WHERE verification_status IS NOT NULL GROUP BY verification_status')->fetchAll() as $r) {
        $out[(string)$r['s']] = (int)$r['c'];
    }
    return $out;
}

function pvx_row_out(array $r): array
{
    $submitted = round((float)$r['amount'], 2);
    $expected  = $r['expected_amount'] !== null ? round((float)$r['expected_amount'], 2) : null;
    $total     = $r['total_amount'] !== null ? round((float)$r['total_amount'], 2) : round((float)$r['appt_total'], 2);
    $blocked   = '';
    if (in_array((string)$r['appt_status'], ['cancelled', 'no_show'], true) || (string)$r['appt_ps'] === 'refunded') {
        $blocked = 'The appointment is ' . str_replace('_', ' ', (string)$r['appt_status']) . '. Reject this payment, or refund it manually.';
    } elseif ((float)$r['valid_paid'] > 0.004 && (string)$r['verification_status'] === 'pending_verification') {
        $blocked = 'Another payment is already recorded for this appointment. Review the ledger before deciding.';
    } elseif ($expected !== null && abs($submitted - $expected) > 0.004) {
        $blocked = 'The submitted amount does not match the expected amount. Reject this payment.';
    }
    return [
        'id'             => (int)$r['id'],
        'appointment_id' => (int)$r['appointment_id'],
        'code'           => pv_code((int)$r['appointment_id']),
        'customer'       => (string)($r['customer_name'] ?? 'Unknown guest'),
        'service'        => (string)($r['service_name'] ?? '—'),
        'appt_date'      => $r['appointment_date'] ? date('M j, Y', strtotime((string)$r['appointment_date'])) . ' · ' . date('g:i A', strtotime((string)$r['start_time'])) : '—',
        'total'          => $total,
        'type'           => (string)$r['payment_type'],
        'type_label'     => PV_TYPES[(string)$r['payment_type']] ?? '—',
        'expected'       => $expected,
        'submitted'      => $submitted,
        'mismatch'       => $expected !== null && abs($submitted - $expected) > 0.004,
        'remaining'      => $r['remaining_balance'] !== null ? round((float)$r['remaining_balance'], 2) : round(max(0.0, $total - $submitted), 2),
        'method'         => (string)$r['payment_method'],
        'reference'      => (string)$r['external_reference'],
        'has_proof'      => (string)$r['screenshot_path'] !== '' && pv_proof_file((string)$r['screenshot_path']) !== null,
        'proof_url'      => ADMIN_URL . '/payment-proof.php?id=' . (int)$r['id'],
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
    if (!isset(PV_STATUS[$status])) {
        $status = 'pending_verification';
    }
    $order = $status === 'pending_verification' ? 'p.submitted_at ASC, p.id ASC' : 'p.verified_at DESC, p.id DESC';
    $st = $pdo->prepare(
        "SELECT p.id, p.appointment_id, p.amount, p.payment_method, p.external_reference, p.payment_type, p.total_amount, p.expected_amount,
                p.remaining_balance, p.screenshot_path, p.verification_status, p.rejection_reason, p.verified_at, p.submitted_at, p.resubmit_count,
                p.invoice_number, c.full_name AS customer_name, s.service_name, adm.full_name AS verifier,
                a.appointment_date, a.start_time, a.total_amount AS appt_total, a.appointment_status AS appt_status, a.payment_status AS appt_ps,
                (SELECT COALESCE(SUM(v.amount), 0) FROM payments v WHERE v.appointment_id = p.appointment_id AND v.id <> p.id AND v.payment_status IN ('paid', 'deposit')) AS valid_paid
           FROM payments p
           JOIN appointments a ON a.id = p.appointment_id
           LEFT JOIN customers c ON c.id = p.customer_id
           LEFT JOIN services s ON s.id = a.service_id
           LEFT JOIN administrators adm ON adm.id = p.verified_by
          WHERE p.verification_status = ?
          ORDER BY $order
          LIMIT " . max(1, min(200, $limit))
    );
    $st->execute([$status]);
    return array_map('pvx_row_out', $st->fetchAll());
}

function pvx_one(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare(
        "SELECT p.id, p.appointment_id, p.amount, p.payment_method, p.external_reference, p.payment_type, p.total_amount, p.expected_amount,
                p.remaining_balance, p.screenshot_path, p.verification_status, p.rejection_reason, p.verified_at, p.submitted_at, p.resubmit_count,
                p.invoice_number, c.full_name AS customer_name, s.service_name, adm.full_name AS verifier,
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

function pvx_history(PDO $pdo, int $paymentId): array
{
    $st = $pdo->prepare(
        'SELECT a.action, a.amount, a.reason, a.created_at, adm.full_name AS admin
           FROM payment_audit a LEFT JOIN administrators adm ON adm.id = a.admin_id
          WHERE a.payment_id = ? ORDER BY a.id ASC'
    );
    $st->execute([$paymentId]);
    $labels = ['submit' => 'Submitted', 'resubmit' => 'Resubmitted', 'approve' => 'Approved', 'reject' => 'Rejected'];
    return array_map(static fn(array $r): array => [
        'action' => $labels[(string)$r['action']] ?? ucfirst((string)$r['action']),
        'amount' => round((float)$r['amount'], 2),
        'reason' => (string)$r['reason'],
        'by'     => (string)($r['admin'] ?? 'Customer'),
        'at'     => date('M j, Y g:i A', strtotime((string)$r['created_at'])),
    ], $st->fetchAll());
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
        if ($f['valid_rows'] > 0.004) {
            $pdo->rollBack();
            return $fail('Another payment is already recorded for this appointment, so this one cannot be approved automatically. Review the ledger first.');
        }

        $type   = (string)$p['payment_type'];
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
        if ($amount > $f['net'] + 0.004) {
            $pdo->rollBack();
            return $fail('The submitted amount is higher than the appointment total. Reject this payment.');
        }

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
        $after = bill_figures($pdo, $apptId, false);
        $remaining = $after ? (float)$after['balance'] : max(0.0, round($total - $amount, 2));
        $pdo->prepare('UPDATE payments SET remaining_balance = ? WHERE id = ?')->execute([$remaining, $paymentId]);

        pv_audit($pdo, $paymentId, $apptId, 'approve', $amount, 'Online ' . strtolower(PV_TYPES[$type]) . ' approved' . ($remaining > 0.004 ? '; balance ' . pv_money($remaining) : '; fully paid'), $adminId);

        $pdo->commit();
        return [
            'ok'                 => true,
            'message'            => PV_TYPES[$type] . ' of ' . pv_money($amount) . ' approved' . ($remaining > 0.004 ? '. Remaining balance: ' . pv_money($remaining) . '.' : '. The appointment is fully paid.'),
            'appointment_status' => $remaining > 0.004 ? 'deposit' : 'paid',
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
            "UPDATE payments SET verification_status = 'rejected', payment_status = 'rejected', rejection_reason = ?, verified_by = ?, verified_at = ?, processed_by = ?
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