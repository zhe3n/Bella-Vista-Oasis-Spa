<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/customer-auth-check.php';
require_once __DIR__ . '/../Admin/includes/payment-verification.php';

$pdo = db();
$cid = (int)$currentCustomer['id'];
$id  = (int)($_GET['id'] ?? 0);

if (!pv_ready($pdo)) {
    cu_flash('error', 'Online payments are not available yet. Please contact the concierge.');
    cu_redirect('/dashboard.php');
}
$a = $id > 0 ? pv_appointment($pdo, $id, $cid) : null;
if (!$a) {
    cu_flash('error', 'That reservation could not be found on your account.');
    cu_redirect('/payments.php');
}

$s        = pv_state($pdo, $a);
$row      = $s['row'];
$total    = round((float)$a['total_amount'], 2);
$pct      = pv_deposit_percent($pdo);
$down     = pv_amounts($total, 'downpayment', $pct);
$full     = pv_amounts($total, 'full_payment', $pct);
$channels = pv_channels($pdo);
$code     = pv_code($id);
$justSent = ($_GET['submitted'] ?? '') === '1' && $s['state'] === 'pending';
$canPay   = in_array($s['state'], ['open', 'rejected'], true);

$pre = ['type' => '', 'method' => '', 'amount' => '', 'reference' => ''];
if ($row && $s['state'] === 'rejected') {
    $pre = ['type' => (string)$row['payment_type'], 'method' => (string)$row['payment_method'], 'amount' => '', 'reference' => ''];
}
foreach (['type' => 'payment_type', 'method' => 'payment_method', 'amount' => 'amount', 'reference' => 'reference'] as $k => $f) {
    if (cu_old($f) !== '') $pre[$k] = cu_old($f);
}
cu_clear_old();

$pageTitle   = 'Payment';
$activeNav   = 'sanctuary';
$pageStyles  = ['booking.css', 'booking-responsive.css', 'payment.css'];
$pageScripts = ['payment.js'];
$jsonFlags   = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
require __DIR__ . '/includes/header.php';
?>
<main class="bk pv">
    <?php if ($flash): ?><div class="cu-alert cu-alert-<?= e($flash['type']) ?> bk-alert" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div><?php endif; ?>

    <div class="pv-head">
        <p class="bk-eyebrow"><span>Secure Your Reservation</span></p>
        <h1 class="bk-title">Payment for <?= e($code) ?></h1>
        <p class="bk-lead"><?= e($a['service_name']) ?> &middot; <?= e(date('D, M j, Y', strtotime((string)$a['appointment_date']))) ?> at <?= e(date('g:i A', strtotime((string)$a['start_time']))) ?></p>
    </div>

<?php if ($justSent && $row): ?>
    <section class="bk-card pv-done" role="status">
        <div class="bk-check" aria-hidden="true">&#10003;</div>
        <h2 class="bk-h2">Payment proof submitted</h2>
        <p class="bk-lead">Thank you. Our team will check your screenshot, amount and reference number. Your payment is <strong>not yet confirmed</strong>; its status stays <em>Pending Verification</em> until we approve it.</p>
        <dl class="bk-dl pv-dl">
            <div><dt>Reservation</dt><dd><?= e($code) ?></dd></div>
            <div><dt>Option</dt><dd><?= e(PV_TYPES[(string)$row['payment_type']] ?? '') ?></dd></div>
            <div><dt>Amount submitted</dt><dd><?= pv_money((float)$row['amount']) ?></dd></div>
            <div><dt>Method</dt><dd><?= e((string)$row['payment_method']) ?></dd></div>
            <div><dt>Reference no.</dt><dd><?= e((string)$row['external_reference']) ?></dd></div>
            <div><dt>Status</dt><dd><span class="pv-pill pending">Pending Verification</span></dd></div>
        </dl>
        <div class="bk-done-actions">
            <a class="bk-btn bk-btn-primary" href="<?= e(cu_url('/payments.php')) ?>">View My Payments</a>
            <a class="bk-btn bk-btn-line" href="<?= e(cu_url('/dashboard.php')) ?>">Go to My Sanctuary</a>
        </div>
    </section>

<?php elseif (!$canPay): ?>
    <section class="bk-card pv-state">
        <?php if ($s['state'] === 'pending'): ?>
            <h2 class="bk-h2">Awaiting verification</h2>
            <p class="bk-lead">You submitted <strong><?= pv_money((float)$row['amount']) ?></strong> via <?= e((string)$row['payment_method']) ?> (ref <?= e((string)$row['external_reference']) ?>). We will confirm it shortly.</p>
        <?php elseif ($s['state'] === 'settled'): ?>
            <h2 class="bk-h2">Fully paid</h2>
            <p class="bk-lead">This reservation is paid in full. Thank you!</p>
        <?php elseif ($s['state'] === 'partial'): ?>
            <h2 class="bk-h2">Downpayment received</h2>
            <p class="bk-lead">We received <strong><?= pv_money($s['received']) ?></strong>. Your remaining balance of <strong><?= pv_money($s['balance']) ?></strong> is settled at the spa on the day of your visit.</p>
        <?php else: ?>
            <h2 class="bk-h2">Payment unavailable</h2>
            <p class="bk-lead"><?= e($s['reason'] ?: 'This reservation cannot accept an online payment.') ?></p>
        <?php endif; ?>
        <div class="bk-done-actions">
            <a class="bk-btn bk-btn-primary" href="<?= e(cu_url('/payments.php')) ?>">View My Payments</a>
            <a class="bk-btn bk-btn-line" href="<?= e(cu_url('/dashboard.php')) ?>">My Sanctuary</a>
        </div>
    </section>

<?php else: ?>
    <?php if ($s['state'] === 'rejected' && $row): ?>
    <div class="pv-reject" role="alert">
        <strong>Your last payment proof was rejected.</strong>
        <span>Reason: <?= e((string)$row['rejection_reason']) ?></span>
        <span>Please send a corrected proof below. Nothing has been charged against your reservation.</span>
    </div>
    <?php endif; ?>

    <form class="pv-form" id="pvForm" method="post" action="<?= e(cu_url('/auth/payment-process.php')) ?>" enctype="multipart/form-data" novalidate
          data-total="<?= e(number_format($total, 2, '.', '')) ?>"
          data-pct="<?= $pct !== null ? e((string)$pct) : '' ?>"
          data-down="<?= $down ? e(number_format($down['required'], 2, '.', '')) : '' ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="appointment_id" value="<?= (int)$id ?>">

        <div class="bk-layout">
            <div class="pv-steps">
                <section class="bk-card">
                    <p class="bk-label-sm">Step 1</p>
                    <h2 class="bk-h2">Choose how much to pay now</h2>
                    <div class="pv-options" role="radiogroup" aria-label="Payment option">
                        <label class="pv-opt<?= $down ? '' : ' is-off' ?>">
                            <input type="radio" name="payment_type" value="downpayment" <?= $down ? '' : 'disabled' ?> <?= $pre['type'] === 'downpayment' ? 'checked' : '' ?>>
                            <span class="pv-opt-body">
                                <b>Downpayment<?= $pct !== null ? ' (' . e(rtrim(rtrim(number_format($pct, 2), '0'), '.')) . '%)' : '' ?></b>
                                <em><?= $down ? pv_money($down['required']) . ' now' : 'Not available right now' ?></em>
                                <small><?= $down ? 'Pay the rest (' . pv_money($down['remaining']) . ') at the spa.' : 'Please choose Full Payment.' ?></small>
                            </span>
                        </label>
                        <label class="pv-opt">
                            <input type="radio" name="payment_type" value="full_payment" <?= $pre['type'] === 'full_payment' ? 'checked' : '' ?>>
                            <span class="pv-opt-body">
                                <b>Full Payment (100%)</b>
                                <em><?= pv_money($total) ?> now</em>
                                <small>Nothing left to pay on arrival.</small>
                            </span>
                        </label>
                    </div>
                </section>

                <section class="bk-card" id="pvStep2" hidden>
                    <p class="bk-label-sm">Step 2</p>
                    <h2 class="bk-h2">Send your payment</h2>
                    <div class="pv-methods" role="radiogroup" aria-label="Payment method">
                        <?php foreach ($channels as $name => $ch): ?>
                        <label class="pv-method"><input type="radio" name="payment_method" value="<?= e($name) ?>" <?= $pre['method'] === $name ? 'checked' : '' ?>><span><?= e($ch['label']) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <?php foreach ($channels as $name => $ch): ?>
                    <div class="pv-channel" data-channel="<?= e($name) ?>" hidden>
                        <?php if ($ch['qr']): ?>
                            <img class="pv-qr" src="<?= e($ch['qr']) ?>" alt="<?= e($ch['label']) ?> payment QR code">
                        <?php endif; ?>
                        <?php if ($ch['details']): ?>
                            <dl class="bk-dl">
                                <?php foreach ($ch['details'] as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?>
                            </dl>
                        <?php endif; ?>
                        <?php if (!$ch['qr'] && !$ch['details']): ?><p class="bk-note">Payment details for <?= e($ch['label']) ?> are not set up yet. Please choose another method or contact the concierge.</p><?php endif; ?>
                        <p class="pv-send">Send exactly <b class="js-required">the amount shown</b> then keep your receipt or screenshot.</p>
                    </div>
                    <?php endforeach; ?>
                </section>

                <section class="bk-card" id="pvStep3" hidden>
                    <p class="bk-label-sm">Step 3</p>
                    <h2 class="bk-h2">Upload your payment proof</h2>
                    <div class="pv-fields">
                        <div class="bk-field"><label for="pvAmount">Amount paid (PHP)</label>
                            <input id="pvAmount" name="amount" type="text" inputmode="decimal" autocomplete="off" value="<?= e($pre['amount']) ?>" placeholder="0.00" required></div>
                        <div class="bk-field"><label for="pvRef">Transaction reference number</label>
                            <input id="pvRef" name="reference" type="text" maxlength="40" autocomplete="off" value="<?= e($pre['reference']) ?>" placeholder="As shown on your receipt" required></div>
                        <div class="bk-field pv-file"><label for="pvShot">Screenshot of the successful transaction</label>
                            <input id="pvShot" name="screenshot" type="file" accept="image/png,image/jpeg,.jpg,.jpeg,.png" required>
                            <small class="bk-note">JPG, JPEG or PNG, up to 5 MB.</small>
                            <img id="pvPreview" class="pv-preview" alt="Screenshot preview" hidden></div>
                    </div>
                    <p class="bk-msg" id="pvMsg" role="alert"></p>
                    <div class="bk-actions"><button type="submit" class="bk-btn bk-btn-primary" id="pvSubmit"><?= $s['state'] === 'rejected' ? 'Resubmit Payment Proof' : 'Submit Payment Proof' ?></button></div>
                    <p class="bk-note">Submitting proof does not confirm your payment. Our team verifies every screenshot and reference number first.</p>
                </section>
            </div>

            <aside class="bk-card bk-summary">
                <p class="bk-label-sm">Payment Summary</p>
                <dl class="bk-dl">
                    <div><dt>Total appointment amount</dt><dd><?= pv_money($total) ?></dd></div>
                    <div><dt>Selected option</dt><dd id="sumOpt">&mdash;</dd></div>
                    <div><dt>Remaining balance</dt><dd id="sumRem">&mdash;</dd></div>
                </dl>
                <div class="bk-total"><span>Required now:</span><b id="sumReq">&mdash;</b></div>
                <p class="bk-fine">Amounts are calculated and checked by our server.</p>
            </aside>
        </div>
    </form>
<?php endif; ?>
</main>
<script type="application/json" id="pvData"><?= json_encode(['total' => $total, 'down' => $down ? $down['required'] : null, 'downRem' => $down ? $down['remaining'] : null], $jsonFlags) ?></script>
<?php require __DIR__ . '/includes/footer.php';