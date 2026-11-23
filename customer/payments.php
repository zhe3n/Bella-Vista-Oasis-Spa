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
$cls   = ['open' => 'open', 'spa' => 'open', 'pending' => 'pending', 'rejected' => 'rejected', 'partial' => 'approved', 'settled' => 'approved', 'closed' => 'closed'];

$pageTitle   = 'My Payments';
$activeNav   = 'payments';
$pageStyles  = ['booking.css', 'booking-responsive.css', 'payment.css'];
require __DIR__ . '/includes/header.php';
?>
<main class="bk pv">
    <?php if ($flash): ?><div class="cu-alert cu-alert-<?= e($flash['type']) ?> bk-alert" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
    <div class="pv-head">
        <p class="bk-eyebrow"><span>Payment Status</span></p>
        <h1 class="bk-title">My Payments</h1>
        <p class="bk-lead">Track your downpayments and full payments, see what is waiting for verification, and resubmit proof if a payment was rejected.</p>
    </div>

<?php if (!$ready): ?>
    <section class="bk-card"><p class="bk-lead">Online payments are not available yet. Please contact the concierge.</p></section>
<?php else: ?>
    <section class="pv-list" aria-label="Reservation payments">
    <?php if (!$items): ?>
        <div class="bk-card"><p class="bk-lead">You have no reservations awaiting payment. <a href="<?= e(cu_url('/book-appointment.php')) ?>">Book a treatment</a>.</p></div>
    <?php endif; ?>
    <?php foreach ($items as $i): ?>
        <article class="bk-card pv-item">
            <div class="pv-item-head">
                <div><p class="bk-label-sm"><?= e($i['code']) ?> &middot; <?= e($i['date']) ?>, <?= e($i['time']) ?></p><h2 class="bk-h2"><?= e($i['service']) ?></h2></div>
                <span class="pv-pill <?= e($cls[$i['state']]) ?>"><?= e($label[$i['state']]) ?></span>
            </div>
            <dl class="bk-dl pv-dl">
                <div><dt>Total appointment amount</dt><dd><?= pv_money($i['total']) ?></dd></div>
                <?php if ($i['type'] !== ''): ?><div><dt>Payment option</dt><dd><?= e($i['type']) ?></dd></div><?php endif; ?>
                <?php if ($i['submitted'] !== null): ?><div><dt>Amount submitted</dt><dd><?= pv_money($i['submitted']) ?> via <?= e($i['method']) ?></dd></div><?php endif; ?>
                <?php if ($i['reference'] !== ''): ?><div><dt>Reference no.</dt><dd><?= e($i['reference']) ?></dd></div><?php endif; ?>
                <?php if ($i['extra_fee'] > 0): ?><div><dt>Includes extra guest charge</dt><dd><?= pv_money($i['extra_fee']) ?></dd></div><?php endif; ?>
                <div><dt>Approved payments</dt><dd><?= pv_money($i['received']) ?></dd></div>
                <?php if ($i['state'] !== 'closed'): ?><div><dt>Remaining balance</dt><dd class="gold"><?= pv_money($i['balance']) ?></dd></div><?php endif; ?>
            </dl>
            <?php if ($i['last_rejected'] && $i['state'] !== 'pending'): ?>
                <div class="pv-reject" role="alert"><strong>Your last payment proof was rejected.</strong><span>Reason: <?= e($i['rejection_reason']) ?></span></div>
            <?php endif; ?>
            <?php if ($i['state'] === 'spa'): ?>
                <p class="bk-note">You chose to pay <strong><?= pv_money($i['total']) ?></strong> in cash at the spa. It is not paid yet; the front desk records it when you pay.</p>
            <?php elseif ($i['state'] === 'pending'): ?>
                <p class="bk-note">Submitted <?= e($i['submitted_at']) ?>. We are checking your screenshot and reference number. Your payment is not confirmed until it is approved.</p>
            <?php elseif ($i['state'] === 'partial'): ?>
                <p class="bk-note">Your downpayment is approved. Pay the remaining balance at the spa on your visit.</p>
            <?php elseif ($i['state'] === 'closed' && $i['reason'] !== ''): ?>
                <p class="bk-note"><?= e($i['reason']) ?></p>
            <?php endif; ?>
            <div class="bk-done-actions pv-left">
                <?php if ($i['can_pay']): ?><a class="bk-btn bk-btn-primary" href="<?= e(cu_url('/payment.php?id=' . $i['id'])) ?>"><?= $i['last_rejected'] ? 'Resubmit Payment Proof' : ($i['state'] === 'partial' ? 'Pay Remaining Balance' : ($i['state'] === 'spa' ? 'Pay Online Instead' : 'Choose Payment Option')) ?></a><?php endif; ?>
                <?php if ($i['has_proof']): ?><a class="bk-btn bk-btn-line" target="_blank" rel="noopener" href="<?= e(cu_url('/payment-proof.php?id=' . $i['payment_id'])) ?>">View My Screenshot</a><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </section>

    <section class="bk-card pv-history" aria-label="Payment history">
        <p class="bk-label-sm">Records</p>
        <h2 class="bk-h2">Payment History</h2>
        <?php if (!$history): ?><p class="bk-hint">Your payments will appear here.</p><?php else: ?>
        <div class="pv-table-wrap"><table class="pv-table">
            <thead><tr><th>Date</th><th>Reservation</th><th>Option</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= e($h['date']) ?></td>
                    <td><?= e($h['appt']) ?><small><?= e($h['service']) ?></small></td>
                    <td><?= e($h['type'] ?: '—') ?></td>
                    <td><?= e($h['method']) ?></td>
                    <td><?= e($h['reference'] ?: '—') ?></td>
                    <td><?= pv_money($h['amount']) ?></td>
                    <td><span class="pv-pill <?= $h['status_key'] === 'approved' || $h['status_key'] === 'paid' || $h['status_key'] === 'deposit' ? 'approved' : ($h['status_key'] === 'rejected' ? 'rejected' : ($h['status_key'] === 'pending_verification' ? 'pending' : 'closed')) ?>"><?= e($h['status']) ?></span><?php if ($h['reason'] !== ''): ?><small><?= e($h['reason']) ?></small><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php';