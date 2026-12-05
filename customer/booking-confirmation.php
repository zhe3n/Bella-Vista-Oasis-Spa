<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/customer-auth-check.php';
require_once __DIR__ . '/includes/booking-bridge.php';
require_once __DIR__ . '/includes/qr-pass.php';
require_once __DIR__ . '/../admin/includes/payment-verification.php';

$id = (int)($_GET['id'] ?? 0);
$pdo = db();
cu_booking_ready($pdo);

/* Only the owner of the appointment can open its confirmation. Everything below is read from this one record. */
$st = $pdo->prepare(
    'SELECT a.id, a.appointment_date, a.start_time, a.end_time, a.appointment_status, a.payment_status, a.payment_choice, a.total_amount, a.guest_count,
            a.extra_person_fee, a.membership_discount, a.service_id, a.therapists_required, s.service_name, r.room_name, c.full_name AS customer,
            (SELECT MAX(k.checked_in_at) FROM appointment_checkins k WHERE k.appointment_id = a.id AND k.checkin_status = \'checked_in\') AS checked_in_at
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN customers c ON c.id = a.customer_id
     LEFT JOIN rooms r ON r.id = a.room_id
     WHERE a.id = ? AND a.customer_id = ?'
);
$st->execute([$id, (int)$currentCustomer['id']]);
$a = $st->fetch();
if (!$a) {
    cu_flash('error', 'That booking could not be found.');
    cu_redirect('/dashboard.php');
}

function bkc_money(float $n): string
{
    return '₱' . number_format($n, 2);
}

function bkc_icon(string $kind): string
{
    $p = match ($kind) {
        'ok'    => '<path d="M5 12.5l4.2 4.2L19 7"/>',
        'wait'  => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'bad'   => '<path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/>',
        'open'  => '<rect x="4" y="6.5" width="16" height="11" rx="2.5"/><path d="M4 10.5h16"/>',
        default => '<circle cx="12" cy="12" r="2.5"/>',
    };
    return '<svg class="bkc-ico" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

/* Therapists required (from the booking) versus therapists actually assigned by Admin: two different numbers. */
$tgNeed  = tg_required_for($pdo, $a['therapists_required'] ?? null, (int)$a['service_id'], max(1, (int)$a['guest_count']));
$tgNames = [];
foreach ((tg_assigned_many($pdo, [(int)$a['id']])[(int)$a['id']] ?? []) as $g => $x) {
    $tgNames[$g] = (string)$x['name'];
}
$tgHave  = count($tgNames);
$wv = $pdo->prepare('SELECT waiver_version, accepted_at FROM appointment_waivers WHERE appointment_id = ? ORDER BY id DESC LIMIT 1');
$wv->execute([(int)$a['id']]);
$waiver = $wv->fetch() ?: null;

$ref     = qrp_ref((int)$a['id']);
$apptSt  = (string)$a['appointment_status'];
$voucherDisc = pv_discount_total($pdo, (int)$a['id']);
$total   = max(0.0, round((float)$a['total_amount'] - $voucherDisc, 2));

/* ---------- Appointment status: comes only from appointments.appointment_status ---------- */
$apptUi = [
    'pending'   => ['Awaiting Confirmation', 'wait', 'The spa is reviewing your request. This page updates as soon as your booking is approved.'],
    'confirmed' => ['Confirmed', 'ok', 'The spa has approved your reservation.'],
    'cancelled' => ['Cancelled', 'bad', 'This reservation was cancelled and no longer holds a time slot.'],
    'completed' => ['Completed', 'ok', 'This session has been completed. Thank you for visiting.'],
    'no_show'   => ['No-show', 'bad', 'This reservation was closed as a no-show.'],
];
$apptRow = $apptUi[$apptSt] ?? [trim(ucfirst(str_replace('_', ' ', $apptSt))) ?: 'Unknown', 'mute', 'Please contact the concierge if you have questions about this reservation.'];
[$apptLabel, $apptTone, $apptText] = $apptRow;

[$headTone, $headEyebrow, $headTitle, $headLead] = match ($apptSt) {
    'pending'   => ['wait', 'Appointment Request Received', 'Your Request Has Been Received', 'Your reservation is waiting for the spa to confirm it. Your payment is tracked separately below.'],
    'confirmed' => ['ok', 'Reservation Confirmed', 'Your Sanctuary Session Is Confirmed', 'Your payment is tracked separately below.'],
    'cancelled' => ['bad', 'Reservation Cancelled', 'This Reservation Was Cancelled', ''],
    'completed' => ['ok', 'Session Completed', 'Thank You for Visiting', ''],
    'no_show'   => ['bad', 'Reservation Closed', 'This Reservation Was Marked No-show', ''],
    default     => ['mute', 'Reservation Details', 'Your Reservation', ''],
};

/* ---------- Payment status: same server logic the payment page uses (pv_state), never guessed here ---------- */
$pvOn = pv_ready($pdo);
if ($pvOn) {
    $s = pv_state($pdo, $a);
} else {
    $ps = (string)$a['payment_status'];
    $received = $ps === 'paid' ? $total : 0.0;
    $s = [
        'state'         => $ps === 'paid' ? 'settled' : (($ps === 'refunded' || in_array($apptSt, ['cancelled', 'no_show'], true)) ? 'closed' : ($ps === 'deposit' ? 'partial' : 'open')),
        'received'      => $received,
        'balance'       => max(0.0, round($total - $received, 2)),
        'row'           => null,
        'choice'        => (string)($a['payment_choice'] ?? ''),
        'reason'        => '',
        'last_rejected' => false,
    ];
}
$state    = (string)$s['state'];
$received = (float)$s['received'];
$balance  = (float)$s['balance'];
$choice   = (string)$s['choice'];
$row      = $s['row'];
$pct      = $pvOn ? pv_deposit_percent($pdo) : null;

if ($state === 'closed') {
    $payRow = (string)$a['payment_status'] === 'refunded'
        ? ['Refunded', 'mute', 'Your payment was refunded.']
        : ['Closed', 'mute', (string)($s['reason'] ?: 'This reservation can no longer accept a payment.')];
} else {
    $reject = ($state === 'rejected' && $row && trim((string)$row['rejection_reason']) !== '') ? ' Reason: ' . trim((string)$row['rejection_reason']) : '';
    $payRow = [
        'open'     => ['Payment Needed', 'open', 'No payment has been received yet. Choose your payment option on the next step.'],
        'spa'      => ['Pay at Spa', 'open', 'You chose to pay in cash at the spa. Nothing is marked as paid until the front desk records it.'],
        'pending'  => ['Pending Verification', 'wait', 'Your payment proof is being checked. It does not count as paid until the spa approves it.'],
        'rejected' => ['Rejected', 'bad', 'Your last payment proof was rejected. Please send corrected proof on the payment page.' . $reject],
        'partial'  => ['Approved · Balance Due', 'ok', 'Your payment was approved. The remaining balance can be paid online or at the spa.'],
        'settled'  => ['Approved · Paid in Full', 'ok', 'Your reservation is paid in full. Thank you.'],
    ][$state] ?? ['Unknown', 'mute', 'Please contact the concierge about this payment.'];
}
[$payLabel, $payTone, $payText] = $payRow;

/* Amount figures. Every number is computed from the appointment record and system settings by pv_amounts(), as on the payment page. */
$choiceLabels = ['downpayment' => 'Downpayment', 'full_payment' => 'Full Payment', 'pay_at_spa' => 'Pay at Spa (Cash)'];
$optionLabel  = $choiceLabels[$choice] ?? null;
if ($choice === 'downpayment' && $pct !== null) {
    $optionLabel .= ' (' . rtrim(rtrim(number_format($pct, 2), '0'), '.') . '%)';
}
if ($optionLabel === null) {
    $optionLabel = in_array($state, ['open', 'rejected'], true) ? 'Not selected yet' : '—';
}

$pendingAmt = ($state === 'pending' && $row) ? round((float)$row['amount'], 2) : 0.0;
$dueNow = null;
if (in_array($state, ['spa', 'pending', 'partial', 'settled', 'closed'], true)) {
    $dueNow = 0.0;
} elseif (in_array($choice, ['downpayment', 'full_payment'], true) && $pvOn) {
    $amt = pv_amounts($total, $choice, $pct);
    $dueNow = $amt ? (float)$amt['required'] : null;
}
$remaining = null;
$remNote = '';
if ($state === 'settled') {
    $remaining = 0.0;
} elseif ($state === 'pending') {
    $remaining = max(0.0, round($balance - $pendingAmt, 2));
    $remNote = 'after your submitted payment is approved';
} elseif ($dueNow !== null) {
    $remaining = max(0.0, round($balance - $dueNow, 2));
}
$notSet = 'Set at payment step';

$canPay = $pvOn && in_array($state, ['open', 'spa', 'rejected', 'partial'], true) && $balance > 0.004 && in_array($apptSt, ['pending', 'confirmed'], true);
$payHint = match ($state) {
    'partial'  => 'Pay the remaining balance online, or settle it at the spa on your visit.',
    'spa'      => 'You can keep Pay at Spa or switch to an online option.',
    'rejected' => 'You will send corrected proof on the next page.',
    default    => 'Choose Downpayment, Full Payment or Pay at Spa on the next page.',
};

/* ---------- QR pass: issued by the existing QR engine for THIS appointment, only when its status allows ---------- */
$pass = null;
$matrix = null;
try {
    $pass = qrp_pass($pdo, $a);
    if ($pass['state'] === 'active' && $apptSt === 'confirmed') {
        $matrix = qrp_matrix((string)$pass['payload']);
    }
} catch (Throwable $e) {
    error_log('[BVO confirmation qr] ' . $e->getMessage());
    $pass = ['state' => 'error', 'message' => 'We could not prepare your QR pass right now. Please open QR Check-In to try again.'];
}
$win = qrp_window($pdo, $a);
$arrive = (int)$win['arrive'];
$sessionAhead = in_array($apptSt, ['pending', 'confirmed'], true) && $win['start'] > qr_now();

/* "What this means" copy for each status. Display only: it reads the statuses computed above and changes nothing. */
$apptMeaning = [
    'pending'   => 'Awaiting Confirmation means the spa has received your request but has not approved it yet. Your chosen time is held while we review it. You do not need to do anything, and your QR pass stays locked until the status changes to Confirmed.',
    'confirmed' => 'Confirmed means the spa has approved this reservation. Your QR pass unlocks for check-in once it is eligible.',
    'cancelled' => 'A cancelled reservation no longer holds a time slot.',
    'completed' => 'This session is finished. Your record stays in your dashboard.',
    'no_show'   => 'This reservation was closed because the session was not attended.',
][$apptSt] ?? '';
$payMeaning = [
    'pending'  => 'Pending Verification means you submitted a payment and the spa has not checked it yet. It is not counted as paid until it is approved. This is separate from confirming your appointment.',
    'open'     => 'No payment has been submitted. Your reservation is not marked as paid.',
    'spa'      => 'Pay at Spa means no online payment is needed. The front desk records your cash payment when you visit.',
    'rejected' => 'A rejected payment was not counted. Nothing has been charged to your reservation, so please send corrected proof.',
    'partial'  => 'Approved means the spa verified your payment and counted it. A balance remains.',
    'settled'  => 'Approved means the spa verified your payment and counted it. Nothing more is due.',
][$state] ?? '';
$submittedAmt = ($state === 'pending' && $row) ? $pendingAmt : 0.0;

$pageTitle = match ($apptSt) {
    'confirmed' => 'Booking Confirmed',
    'pending'   => 'Booking Request Received',
    default     => 'Booking Details',
};
$activeNav = 'book';
$pageStyles = ['booking.css', 'booking-responsive.css', 'booking-confirmation.css', 'booking-refine.css'];
$pageScripts = [];
require __DIR__ . '/includes/header.php';
?>
<main class="bk bk-done bkc">
    <header class="bk-done-head bkc-head">
        <div class="bk-check bkc-check is-<?= e($headTone) ?>" aria-hidden="true"><?= bkc_icon($headTone) ?></div>
        <p class="bk-eyebrow"><span><?= e($headEyebrow) ?></span></p>
        <h1 class="bk-title"><?= e($headTitle) ?></h1>
        <div class="bkc-refbox"><small>Booking Reference</small><span class="bk-ref"><?= e($ref) ?></span></div>
        <ul class="bkc-chips" aria-label="Reservation at a glance">
            <li><?= e($a['service_name']) ?></li>
            <li><?= e(date('D, M j, Y', strtotime((string)$a['appointment_date']))) ?></li>
            <li><?= e(date('g:i A', strtotime((string)$a['start_time']))) ?></li>
            <li><?= (int)$a['guest_count'] ?> <?= (int)$a['guest_count'] === 1 ? 'guest' : 'guests' ?></li>
        </ul>
        <?php if ($headLead !== ''): ?><p class="bk-lead bkc-lead"><?= e($headLead) ?></p><?php endif; ?>
    </header>

    <section class="bkc-status" aria-label="Appointment and payment status">
        <article class="bkc-stat is-<?= e($apptTone) ?>" aria-labelledby="bkcApptLbl">
            <p class="bk-label-sm" id="bkcApptLbl">Appointment Status</p>
            <p class="bkc-stat-main"><span class="bkc-pill is-<?= e($apptTone) ?>"><?= bkc_icon($apptTone) ?><?= e($apptLabel) ?></span></p>
            <p class="bkc-stat-text"><?= e($apptText) ?></p>
            <?php if ($apptMeaning !== ''): ?><p class="bkc-mean"><b>What this means</b><?= e($apptMeaning) ?></p><?php endif; ?>
        </article>
        <article class="bkc-stat is-<?= e($payTone) ?>" aria-labelledby="bkcPayLbl">
            <p class="bk-label-sm" id="bkcPayLbl">Payment Status</p>
            <p class="bkc-stat-main"><span class="bkc-pill is-<?= e($payTone) ?>"><?= bkc_icon($payTone) ?><?= e($payLabel) ?></span></p>
            <p class="bkc-stat-text"><?= e($payText) ?></p>
            <?php if ($payMeaning !== ''): ?><p class="bkc-mean"><b>What this means</b><?= e($payMeaning) ?></p><?php endif; ?>
        </article>
    </section>

    <div class="bkc-layout">
        <div class="bkc-col">
            <section class="bk-card bkc-card" aria-labelledby="bkcResTitle">
                <p class="bk-label-sm">Reservation Details</p>
                <h2 class="bk-h2" id="bkcResTitle"><?= e($a['service_name']) ?></h2>
                <?php $ts = strtotime((string)$a['appointment_date']); ?>
                <div class="bkc-when">
                    <div class="bkc-date" aria-hidden="true"><b><?= e(date('j', $ts)) ?></b><span><?= e(date('M', $ts)) ?></span></div>
                    <div class="bkc-when-text">
                        <strong><?= e(date('l, F j, Y', $ts)) ?></strong>
                        <span><?= e(date('g:i A', strtotime((string)$a['start_time']))) ?> – <?= e(date('g:i A', strtotime((string)$a['end_time']))) ?></span>
                    </div>
                </div>
                <dl class="bk-dl">
                    <div><dt>Guest</dt><dd><?= e($a['customer']) ?></dd></div>
                    <div><dt>Chamber</dt><dd><?= e((string)($a['room_name'] ?? 'To be assigned')) ?></dd></div>
                    <div><dt>Number of guests</dt><dd><?= (int)$a['guest_count'] ?></dd></div>
                </dl>
                <h3 class="bkc-sub">Therapists</h3>
                <dl class="bk-dl">
                    <?php if ($tgHave > 0): ?>
                        <?php foreach ($tgNames as $g => $name): ?>
                            <div><dt>Guest <?= $g ?></dt><dd><?= e($name) ?></dd></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div><dt>Assigned Therapist(s)</dt><dd>To be assigned by the spa</dd></div>
                    <?php endif; ?>
                </dl>
                <h3 class="bkc-sub">Health Waiver</h3>
                <dl class="bk-dl">
                    <div><dt>Waiver</dt><dd><?= $waiver ? 'Accepted · v' . e((string)$waiver['waiver_version']) . ' · ' . e(date('M j, Y g:i A', strtotime((string)$waiver['accepted_at']))) : 'Not on record' ?></dd></div>
                </dl>
                <?php if ($sessionAhead): ?>
                <p class="bk-fine bkc-fine">Please arrive <?= $arrive ?> minutes early, by <b><?= e($win['by']->format('g:i A')) ?></b>.<?= $apptSt === 'pending' ? ' The spa will confirm your booking shortly.' : '' ?></p>
                <?php endif; ?>
            </section>

            <section class="bk-card bkc-card" aria-labelledby="bkcPayTitle">
                <p class="bk-label-sm">Payment Summary</p>
                <h2 class="bk-h2" id="bkcPayTitle">Your Payment</h2>
                <div class="bk-total bkc-total"><span>Appointment Total</span><b><?= e(bkc_money($total)) ?></b></div>
                <dl class="bk-dl bkc-sum">
                    <?php if ((float)$a['extra_person_fee'] > 0): ?><div><dt>Includes extra guest charge</dt><dd><?= e(bkc_money((float)$a['extra_person_fee'])) ?></dd></div><?php endif; ?>
                    <?php if ($voucherDisc > 0): ?><div><dt>Voucher discount applied</dt><dd>−<?= e(bkc_money($voucherDisc)) ?></dd></div><?php endif; ?>
                    <?php if ((float)$a['membership_discount'] > 0): ?><div><dt>Member discount applied</dt><dd>−<?= e(bkc_money((float)$a['membership_discount'])) ?></dd></div><?php endif; ?>
                    <div><dt>Payment option</dt><dd><?= e($optionLabel) ?></dd></div>
                    <div class="is-key"><dt>Amount due now</dt><dd><?= $dueNow === null ? '<span class="bkc-na">' . e($notSet) . '</span>' : e(bkc_money($dueNow)) ?></dd></div>
                    <div><dt>Remaining balance<?= $remNote !== '' ? '<small>' . e($remNote) . '</small>' : '' ?></dt><dd><?= $remaining === null ? '<span class="bkc-na">' . e($notSet) . '</span>' : e(bkc_money($remaining)) ?></dd></div>
                    <div><dt>Payment status</dt><dd><span class="bkc-pill is-<?= e($payTone) ?> is-sm"><?= e($payLabel) ?></span></dd></div>
                </dl>
                <div class="bkc-ledger" aria-label="Submitted and approved payments">
                    <div class="bkc-ledger-item is-submitted">
                        <small>Submitted · awaiting verification</small>
                        <b><?= e(bkc_money($submittedAmt)) ?></b>
                        <span>Not counted as paid yet</span>
                    </div>
                    <div class="bkc-ledger-item is-approved">
                        <small>Approved · counted as paid</small>
                        <b><?= e(bkc_money($received)) ?></b>
                        <span>Verified by the spa</span>
                    </div>
                </div>
                <?php if ($state === 'pending' && $row): ?>
                <p class="bk-note bkc-note">Submitted: <?= e(bkc_money($pendingAmt)) ?> via <?= e((string)$row['payment_method']) ?> (ref <?= e((string)$row['external_reference']) ?>).</p>
                <?php endif; ?>
                <?php if ($canPay): ?>
                <div class="bkc-pay">
                    <a class="bk-btn bk-btn-primary bkc-pay-btn" href="<?= e(cu_url('/payment.php?id=' . (int)$a['id'])) ?>">Continue to Payment</a>
                    <p class="bk-fine"><?= e($payHint) ?></p>
                </div>
                <?php elseif ($pvOn && in_array($state, ['pending', 'settled'], true)): ?>
                <div class="bkc-pay"><a class="bk-btn bk-btn-line bkc-pay-btn" href="<?= e(cu_url('/payments.php')) ?>">View Payment History</a></div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="bk-card bkc-card bkc-qr" aria-labelledby="bkcQrTitle">
            <p class="bk-label-sm">Check-In Pass</p>
            <h2 class="bk-h2" id="bkcQrTitle">QR Pass</h2>
            <?php if ($pass['state'] === 'active' && $matrix && $apptSt === 'confirmed'): ?><p class="bkc-ready"><?= bkc_icon('ok') ?>Ready for check-in</p><?php endif; ?>
            <?php if ($pass['state'] === 'active' && $matrix && $apptSt === 'confirmed'): ?>
                <div class="bkc-qr-frame"><?= qrp_svg($matrix, 'QR code for reservation ' . $ref) ?></div>
                <p class="bkc-qr-ref"><?= e($ref) ?></p>
                <p class="bk-hint">Valid until <?= e((string)$pass['expires_label']) ?></p>
                <ul class="bkc-qr-facts">
                    <li>Arrive by <b><?= e($win['by']->format('g:i A')) ?></b></li>
                    <li>Check-in window <b><?= e($win['opens']->format('g:i A')) ?> – <?= e($win['closes']->format('g:i A')) ?></b></li>
                </ul>
                <?php if ($apptSt === 'pending'): ?><p class="bkc-qr-warn">The spa allows check-in while a request is pending, but your appointment is still awaiting confirmation.</p><?php endif; ?>
                <a class="bk-btn bk-btn-line bkc-qr-btn" href="<?= e(cu_url('/qr-pass-download.php?type=pdf&id=' . (int)$a['id'])) ?>">Download PDF Pass</a>
            <p class="bkc-qr-sec">This code belongs to <?= e($ref) ?> only. Our reception system checks it on the server when it is scanned, and it works for one check-in.</p>
            <?php else: ?>
                <div class="bkc-qr-off" data-state="<?= e((string)$pass['state']) ?>">
                    <span class="bkc-lock" aria-hidden="true"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg></span>
                    <p class="bkc-lock-title"><?= $apptSt === 'pending' ? 'QR Pass Locked' : 'QR Pass Not Available' ?></p>
                    <p><?= $apptSt === 'pending' ? 'Your QR pass will appear here once the spa confirms your booking.' : e((string)($pass['message'] ?? 'Your QR pass is not available yet.')) ?></p>
                    <?php if (in_array($apptSt, ['pending', 'confirmed'], true)): ?>
                    <ol class="bkc-steps">
                        <li class="<?= $apptSt === 'confirmed' ? 'is-done' : 'is-now' ?>"><span>1</span>Spa confirms your appointment</li>
                        <li class="<?= $apptSt === 'confirmed' ? 'is-now' : '' ?>"><span>2</span>QR pass unlocks when check-in is eligible</li>
                        <li><span>3</span>Show it at the front desk</li>
                    </ol>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <div class="bk-done-actions">
        <a class="bk-btn bk-btn-primary" href="<?= e(cu_url('/dashboard.php')) ?>">Back to My Dashboard</a>
        <a class="bk-btn bk-btn-line" href="<?= e(cu_url('/qr-checkin.php?id=' . (int)$a['id'])) ?>">Open QR Check-In Page</a>
        <a class="bk-btn bk-btn-line" href="<?= e(cu_url('/book-appointment.php')) ?>">Book Another Treatment</a>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php';