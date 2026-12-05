<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/customer-auth-check.php';
require_once __DIR__ . '/../Admin/includes/payment-verification.php';

$pdo     = db();
$cid     = (int)$currentCustomer['id'];
$ready   = pv_ready($pdo);
$items   = $ready ? pv_customer_overview($pdo, $cid) : [];
$history = $ready ? pv_customer_history($pdo, $cid) : [];

$label = ['open' => 'Payment Needed', 'spa' => 'Pay at Spa', 'pending' => 'Pending Verification', 'rejected' => 'Rejected', 'partial' => 'Approved · Balance Due', 'settled' => 'Approved · Paid in Full', 'closed' => 'Closed'];
$cls   = ['open' => 'open', 'spa' => 'spa', 'pending' => 'pending', 'rejected' => 'rejected', 'partial' => 'approved', 'settled' => 'paid', 'closed' => 'closed'];

/* Presentation only: read-only totals for the overview cards, taken from values the page already receives. */
$sumAppointments = count($items);
$sumPaid         = 0.0;
$sumPending      = 0;
$sumOutstanding  = 0.0;
foreach ($items as $it) {
    $sumPaid += (float)$it['received'];
    if ($it['state'] === 'pending') {
        $sumPending++;
    }
    if ($it['state'] !== 'closed') {
        $sumOutstanding += (float)$it['balance'];
    }
}

/* Small inline icon set (decorative). */
$ico = [
    'cal'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16" rx="3"/><path d="M8 2.5v4M16 2.5v4M3 10h18"/></svg>',
    'wallet' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H19v14H6.5A2.5 2.5 0 0 1 4 16.5z"/><path d="M19 9.5h-4a2 2 0 0 0 0 4h4"/></svg>',
    'check'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.2 12.3 2.6 2.6 5-5.4"/></svg>',
    'clock'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5.2l3.2 2"/></svg>',
    'scale'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M6 21h12M5 7h14"/><path d="m5 7-3 7a3.5 3.5 0 0 0 6 0zM19 7l-3 7a3.5 3.5 0 0 0 6 0z"/></svg>',
    'image'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.8"/><path d="m4 18 5-5 4 4 3-3 4 4"/></svg>',
    'card'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="M2.5 10h19M6.5 15h4"/></svg>',
    'alert'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5 2.8 19.5h18.4z"/><path d="M12 10v4.2M12 17.2v.1"/></svg>',
    'info'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.8v.1"/></svg>',
    'x'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/></svg>',
    'coins'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><ellipse cx="12" cy="6.5" rx="7" ry="3"/><path d="M5 6.5v5c0 1.7 3.1 3 7 3s7-1.3 7-3v-5M5 11.5v5c0 1.7 3.1 3 7 3s7-1.3 7-3v-5"/></svg>',
];
/* status pill icon by class */
$pillIco = ['open' => 'wallet', 'spa' => 'coins', 'pending' => 'clock', 'rejected' => 'x', 'approved' => 'check', 'paid' => 'check', 'closed' => 'info'];

$pageTitle   = 'My Payments';
$activeNav   = 'payments';
$pageStyles  = ['booking.css', 'booking-responsive.css', 'payment.css', 'payments-redesign.css'];
require __DIR__ . '/includes/header.php';
?>
<main class="bk pv pv-page">
    <?php if ($flash): ?><div class="cu-alert cu-alert-<?= e($flash['type']) ?> bk-alert" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="pv-head pv-hero">
        <p class="bk-eyebrow"><span>Payment Status</span></p>
        <h1 class="bk-title">My Payments</h1>
        <p class="bk-lead">Track your downpayments and full payments, see what is waiting for verification, and resubmit proof if a payment was rejected.</p>
    </div>

<?php if (!$ready): ?>
    <section class="bk-card"><p class="bk-lead">Online payments are not available yet. Please contact the concierge.</p></section>
<?php else: ?>
    <section class="pv-overview" aria-label="Payment overview">
        <div class="pv-stat">
            <span class="pv-stat-ico"><?= $ico['cal'] ?></span>
            <div><p class="pv-stat-label">Total Appointments</p><p class="pv-stat-value"><?= (int)$sumAppointments ?></p></div>
        </div>
        <div class="pv-stat pv-stat-paid">
            <span class="pv-stat-ico"><?= $ico['check'] ?></span>
            <div><p class="pv-stat-label">Total Paid</p><p class="pv-stat-value"><?= pv_money($sumPaid) ?></p></div>
        </div>
        <div class="pv-stat pv-stat-pending">
            <span class="pv-stat-ico"><?= $ico['clock'] ?></span>
            <div><p class="pv-stat-label">Pending Verification</p><p class="pv-stat-value"><?= (int)$sumPending ?></p></div>
        </div>
        <div class="pv-stat pv-stat-due">
            <span class="pv-stat-ico"><?= $ico['scale'] ?></span>
            <div><p class="pv-stat-label">Outstanding Balance</p><p class="pv-stat-value"><?= pv_money($sumOutstanding) ?></p></div>
        </div>
    </section>

    <section class="pv-list" aria-label="Reservation payments">
    <?php if (!$items): ?>
        <div class="bk-card pv-empty"><p class="bk-lead">You have no reservations awaiting payment. <a href="<?= e(cu_url('/book-appointment.php')) ?>">Book a treatment</a>.</p></div>
    <?php endif; ?>
    <?php foreach ($items as $i): ?>
        <article class="bk-card pv-item pv-s-<?= e($cls[$i['state']]) ?>">
            <div class="pv-item-head">
                <div class="pv-item-title">
                    <p class="pv-ref"><span>Booking Ref</span><b><?= e($i['code']) ?></b></p>
                    <h2 class="bk-h2"><?= e($i['service']) ?></h2>
                    <p class="pv-when"><?= $ico['cal'] ?><?= e($i['date']) ?> &middot; <?= e($i['time']) ?></p>
                </div>
                <span class="pv-pill <?= e($cls[$i['state']]) ?>"><i class="pv-pill-ico"><?= $ico[$pillIco[$cls[$i['state']]]] ?></i><?= e($label[$i['state']]) ?></span>
            </div>

            <div class="pv-amounts">
                <div class="pv-amt"><span>Appointment Amount</span><b><?= pv_money($i['net']) ?></b><?php if ($i['discount'] > 0): ?><small>after <?= pv_money($i['discount']) ?> voucher discount</small><?php endif; ?></div>
                <div class="pv-amt"><span>Submitted Amount</span><b><?= $i['submitted'] !== null ? pv_money($i['submitted']) : '&mdash;' ?></b><?php if ($i['submitted'] !== null && $i['method'] !== ''): ?><small>via <?= e($i['method']) ?></small><?php endif; ?></div>
                <div class="pv-amt pv-amt-ok"><span>Approved Amount</span><b><?= pv_money($i['received']) ?></b></div>
                <?php if ($i['state'] !== 'closed'): ?><div class="pv-amt pv-amt-due"><span>Remaining Balance</span><b><?= pv_money($i['balance']) ?></b></div><?php endif; ?>
            </div>

            <?php if ($i['type'] !== '' || $i['reference'] !== '' || $i['extra_fee'] > 0): ?>
            <dl class="pv-meta">
                <?php if ($i['type'] !== ''): ?><div><dt>Payment option</dt><dd><?= e($i['type']) ?></dd></div><?php endif; ?>
                <?php if ($i['reference'] !== ''): ?><div><dt>Reference no.</dt><dd class="pv-mono"><?= e($i['reference']) ?></dd></div><?php endif; ?>
                <?php if ($i['extra_fee'] > 0): ?><div><dt>Includes extra guest charge</dt><dd><?= pv_money($i['extra_fee']) ?></dd></div><?php endif; ?>
            </dl>
            <?php endif; ?>

            <?php if ($i['last_rejected'] && in_array($i['state'], ['rejected', 'open', 'spa', 'partial'], true)): ?>
                <div class="pv-reject" role="alert"><i class="pv-note-ico"><?= $ico['alert'] ?></i><div><strong>Your last payment proof was rejected.</strong><span>Reason: <?= e($i['rejection_reason']) ?></span></div></div>
            <?php elseif ($i['last_rejected'] && $i['state'] === 'closed'): ?>
                <div class="pv-reject pv-closed" role="alert"><i class="pv-note-ico"><?= $ico['alert'] ?></i><div><strong>Your last payment proof was rejected.</strong><span>Reason: <?= e($i['rejection_reason']) ?></span><span>Online payment is closed for this reservation. Please settle at the front desk.</span></div></div>
            <?php endif; ?>
            <?php if ($i['state'] === 'spa'): ?>
                <p class="bk-note pv-note"><i class="pv-note-ico"><?= $ico['info'] ?></i><span>You chose to pay <strong><?= pv_money($i['total']) ?></strong> in cash at the spa. It is not paid yet; the front desk records it when you pay.</span></p>
            <?php elseif ($i['state'] === 'pending'): ?>
                <p class="bk-note pv-note"><i class="pv-note-ico"><?= $ico['clock'] ?></i><span>Submitted <?= e($i['submitted_at']) ?>. We are checking your screenshot and reference number. Your payment is not confirmed until it is approved.</span></p>
            <?php elseif ($i['state'] === 'partial'): ?>
                <p class="bk-note pv-note"><i class="pv-note-ico"><?= $ico['info'] ?></i><span>Your downpayment is approved. Pay the remaining balance at the spa on your visit.</span></p>
            <?php elseif ($i['state'] === 'closed' && $i['reason'] !== ''): ?>
                <p class="bk-note pv-note"><i class="pv-note-ico"><?= $ico['info'] ?></i><span><?= e($i['reason']) ?></span></p>
            <?php endif; ?>
            <div class="bk-done-actions pv-left pv-actions">
                <?php if ($i['can_pay']): ?><a class="bk-btn bk-btn-primary pv-btn" href="<?= e(cu_url('/payment.php?id=' . $i['id'])) ?>"><?= $ico['card'] ?><span><?= $i['last_rejected'] ? 'Resubmit Payment Proof' : ($i['state'] === 'partial' ? 'Pay Remaining Balance' : ($i['state'] === 'spa' ? 'Pay Online Instead' : 'Choose Payment Option')) ?></span></a><?php endif; ?>
                <?php if ($i['has_proof']): ?><a class="bk-btn bk-btn-line pv-btn" target="_blank" rel="noopener" href="<?= e(cu_url('/payment-proof.php?id=' . $i['payment_id'])) ?>"><?= $ico['image'] ?><span>View Payment Screenshot</span></a><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </section>

    <section class="bk-card pv-history" aria-label="Payment history">
        <div class="pv-history-head">
            <div><p class="bk-label-sm">Records</p><h2 class="bk-h2">Payment History</h2></div>
            <?php if ($history): ?><span class="pv-count"><?= count($history) ?> record<?= count($history) === 1 ? '' : 's' ?></span><?php endif; ?>
        </div>
        <?php if (!$history): ?><p class="bk-hint">Your payments will appear here.</p><?php else: ?>
        <div class="pv-table-wrap"><table class="pv-table">
            <thead><tr><th>Date</th><th>Reservation</th><th>Option</th><th>Method</th><th>Reference</th><th class="pv-num">Amount</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($history as $h): ?>
                <?php $hc = $h['status_key'] === 'approved' || $h['status_key'] === 'deposit' ? 'approved' : ($h['status_key'] === 'paid' ? 'paid' : ($h['status_key'] === 'rejected' ? 'rejected' : ($h['status_key'] === 'pending_verification' ? 'pending' : 'closed'))); ?>
                <tr>
                    <td data-label="Date" class="pv-td-date"><?= e($h['date']) ?></td>
                    <td data-label="Reservation"><span class="pv-mono pv-strong"><?= e($h['appt']) ?></span><small><?= e($h['service']) ?></small></td>
                    <td data-label="Option"><?= e($h['type'] ?: '—') ?></td>
                    <td data-label="Method"><?= e($h['method']) ?></td>
                    <td data-label="Reference" class="pv-mono"><?= e($h['reference'] ?: '—') ?></td>
                    <td data-label="Amount" class="pv-num pv-amount"><?= pv_money($h['amount']) ?></td>
                    <td data-label="Status"><span class="pv-pill <?= $hc ?>"><i class="pv-pill-ico"><?= $ico[$pillIco[$hc]] ?></i><?= e($h['status']) ?></span><?php if ($h['reason'] !== ''): ?><small><?= e($h['reason']) ?></small><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php';