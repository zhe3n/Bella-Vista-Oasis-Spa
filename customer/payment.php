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
$total    = (float)$s['net'];
$voucherDisc = (float)$s['discount'];
$extra    = round((float)$a['extra_person_fee'], 2);
$pct      = pv_deposit_percent($pdo);
$down     = pv_amounts($total, 'downpayment', $pct);
$full     = pv_amounts($total, 'full_payment', $pct);
$bal      = pv_amounts($total, 'balance', $pct, $s['balance']);
$channels = pv_channels($pdo);
$code     = pv_code($id);
$state    = $s['state'];
$canPay   = in_array($state, ['open', 'spa', 'rejected', 'partial'], true) && $s['balance'] > 0.004;
$isBal    = $state === 'partial';
$justSent = ($_GET['submitted'] ?? '') === '1' && $state === 'pending';
$justSpa  = ($_GET['spa'] ?? '') === '1' && $state === 'spa';

$pre = ['type' => '', 'method' => '', 'amount' => '', 'reference' => ''];
if ($s['last_rejected'] && $row) {
    $pre['type']   = (string)$row['payment_type'];
    $pre['method'] = (string)$row['payment_method'];
}
if ($isBal) $pre['type'] = 'balance';
foreach (['type' => 'payment_type', 'method' => 'payment_method', 'amount' => 'amount', 'reference' => 'reference'] as $k => $f) {
    if (cu_old($f) !== '') $pre[$k] = cu_old($f);
}
cu_clear_old();

$pageTitle   = 'Payment';
$activeNav   = 'payments';
$pageStyles  = ['booking.css', 'booking-responsive.css', 'payment.css', 'booking-refine.css'];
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

    <ol class="bk-steps bk-steps-5" aria-label="Booking progress">
        <li class="done"><span class="bk-step-static"><span class="bk-dot">1</span><span class="bk-step-txt"><small>Step 01</small><b>Guest Identification</b></span></span></li>
        <li class="done"><span class="bk-step-static"><span class="bk-dot">2</span><span class="bk-step-txt"><small>Step 02</small><b>Chamber &amp; Guests</b></span></span></li>
        <li class="done"><span class="bk-step-static"><span class="bk-dot">3</span><span class="bk-step-txt"><small>Step 03</small><b>Slot Selection</b></span></span></li>
        <li class="done"><span class="bk-step-static"><span class="bk-dot">4</span><span class="bk-step-txt"><small>Step 04</small><b>Declaration &amp; Waiver</b></span></span></li>
        <li class="active"><span class="bk-step-static" aria-current="step"><span class="bk-dot">5</span><span class="bk-step-txt"><small>Step 05</small><b>Payment</b></span></span></li>
        <span class="bk-progress" style="width:100%" aria-hidden="true"></span>
    </ol>

<?php if ($justSent && $row): ?>
    <section class="bk-card pv-done" role="status">
        <div class="bk-check" aria-hidden="true">&#10003;</div>
        <h2 class="bk-h2">Payment proof submitted</h2>
        <p class="bk-lead">Thank you. Our team will check your screenshot, amount and reference number. Your payment is <strong>not yet confirmed</strong>; its status stays <em>Pending Verification</em> until we approve it, and your booking is confirmed once it is.</p>
        <dl class="bk-dl pv-dl">
            <div><dt>Reservation</dt><dd><?= e($code) ?></dd></div>
            <div><dt>Option</dt><dd><?= e(PV_TYPES[(string)$row['payment_type']] ?? '') ?></dd></div>
            <div><dt>Amount submitted</dt><dd><?= pv_money((float)$row['amount']) ?></dd></div>
            <div><dt>Method</dt><dd><?= e((string)$row['payment_method']) ?></dd></div>
            <div><dt>Reference no.</dt><dd><?= e((string)$row['external_reference']) ?></dd></div>
            <div><dt>Status</dt><dd><span class="pv-pill pending">Pending Verification</span></dd></div>
        </dl>
        <div class="bk-done-actions">
            <a class="bk-btn bk-btn-primary" href="<?= e(cu_url('/booking-confirmation.php?id=' . $id)) ?>">View Booking &amp; QR Pass</a>
            <a class="bk-btn bk-btn-line" href="<?= e(cu_url('/payments.php')) ?>">View My Payments</a>
        </div>
    </section>

<?php elseif ($justSpa): ?>
    <section class="bk-card pv-done" role="status">
        <div class="bk-check" aria-hidden="true">&#10003;</div>
        <h2 class="bk-h2">You will pay at the spa</h2>
        <p class="bk-lead">Please bring <strong><?= pv_money($total) ?></strong> in cash on the day of your visit. Your payment is <strong>not paid yet</strong>; it is only recorded as paid when the front desk receives your cash. Your booking is confirmed by our team under the usual reservation rules.</p>
        <dl class="bk-dl pv-dl">
            <div><dt>Reservation</dt><dd><?= e($code) ?></dd></div>
            <div><dt>Option</dt><dd>Pay at Spa (Cash)</dd></div>
            <div><dt>Amount due now</dt><dd><?= pv_money(0) ?></dd></div>
            <div><dt>Remaining balance</dt><dd><?= pv_money($s['balance']) ?> (due at the spa)</dd></div>
            <div><dt>Payment status</dt><dd><span class="pv-pill pending">Pay at Spa</span></dd></div>
        </dl>
        <div class="bk-done-actions">
            <a class="bk-btn bk-btn-primary" href="<?= e(cu_url('/booking-confirmation.php?id=' . $id)) ?>">View Booking &amp; QR Pass</a>
            <a class="bk-btn bk-btn-line" href="<?= e(cu_url('/payment.php?id=' . $id)) ?>">Pay Online Instead</a>
        </div>
    </section>

<?php elseif (!$canPay): ?>
    <section class="bk-card pv-state">
        <?php if ($state === 'pending' && $row): ?>
            <h2 class="bk-h2">Awaiting verification</h2>
            <p class="bk-lead">You submitted <strong><?= pv_money((float)$row['amount']) ?></strong> (<?= e(PV_TYPES[(string)$row['payment_type']] ?? '') ?>) via <?= e((string)$row['payment_method']) ?> (ref <?= e((string)$row['external_reference']) ?>). We will confirm it shortly.</p>
        <?php elseif ($state === 'settled'): ?>
            <h2 class="bk-h2">Approved &middot; Paid in full</h2>
            <p class="bk-lead">This reservation is paid in full. Thank you!</p>
        <?php else: ?>
            <h2 class="bk-h2">Payment unavailable</h2>
            <p class="bk-lead"><?= e($s['reason'] ?: 'This reservation cannot accept an online payment.') ?></p>
            <?php if ($s['balance'] > 0.004 && $state === 'closed' && $s['received'] > 0): ?><p class="bk-note">Outstanding balance: <?= pv_money($s['balance']) ?>, payable at the front desk.</p><?php endif; ?>
        <?php endif; ?>
        <div class="bk-done-actions">
            <a class="bk-btn bk-btn-primary" href="<?= e(cu_url('/payments.php')) ?>">View My Payments</a>
            <a class="bk-btn bk-btn-line" href="<?= e(cu_url('/dashboard.php')) ?>">My Sanctuary</a>
        </div>
    </section>

<?php else: ?>
    <?php if ($s['last_rejected'] && $row): ?>
    <div class="pv-reject" role="alert">
        <strong>Your last payment proof was rejected.</strong>
        <span>Reason: <?= e((string)$row['rejection_reason']) ?></span>
        <span>Please send corrected proof below. Your earlier submission stays on record and nothing has been charged against your reservation.</span>
    </div>
    <?php endif; ?>
    <?php if ($state === 'spa'): ?>
    <div class="pv-reject pv-info" role="status">
        <strong>You chose to pay at the spa.</strong>
        <span>Nothing is paid yet. You can keep this choice, or pay online now using the options below.</span>
    </div>
    <?php elseif ($isBal): ?>
    <div class="pv-reject pv-info" role="status">
        <strong>Downpayment received: <?= pv_money($s['received']) ?></strong>
        <span>You can pay the remaining <?= pv_money($s['balance']) ?> online below, or settle it at the spa on your visit.</span>
    </div>
    <?php endif; ?>

    <form class="pv-form" id="pvForm" method="post" action="<?= e(cu_url('/auth/payment-process.php')) ?>" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="appointment_id" value="<?= (int)$id ?>">

        <div class="bk-layout">
            <div class="pv-steps">
                <section class="bk-card">
                    <p class="bk-label-sm">Payment Option</p>
                    <h2 class="bk-h2"><?= $isBal ? 'Pay your remaining balance' : 'Choose how you want to pay' ?></h2>
                    <div class="pv-options pv-options-3" role="radiogroup" aria-label="Payment option">
                    <?php if ($isBal): ?>
                        <label class="pv-opt">
                            <input type="radio" name="payment_type" value="balance" <?= $pre['type'] === 'balance' ? 'checked' : '' ?>>
                            <span class="pv-opt-body">
                                <b>Pay Remaining Balance</b>
                                <em><?= pv_money($s['balance']) ?> now</em>
                                <small>Completes your payment in full.</small>
                            </span>
                        </label>
                    <?php else: ?>
                        <label class="pv-opt<?= $down ? '' : ' is-off' ?>">
                            <input type="radio" name="payment_type" value="downpayment" <?= $down ? '' : 'disabled' ?> <?= $pre['type'] === 'downpayment' ? 'checked' : '' ?>>
                            <span class="pv-opt-body">
                                <b>Pay Downpayment<?= $pct !== null ? ' (' . e(rtrim(rtrim(number_format($pct, 2), '0'), '.')) . '%)' : '' ?></b>
                                <em><?= $down ? pv_money($down['required']) . ' now' : 'Not available' ?></em>
                                <small><?= $down ? 'Pay the rest (' . pv_money($down['remaining']) . ') at the spa.' : 'Please choose another option.' ?></small>
                            </span>
                        </label>
                        <label class="pv-opt">
                            <input type="radio" name="payment_type" value="full_payment" <?= $pre['type'] === 'full_payment' ? 'checked' : '' ?>>
                            <span class="pv-opt-body">
                                <b>Pay Full Amount</b>
                                <em><?= pv_money($total) ?> now</em>
                                <small>Nothing left to pay on arrival.</small>
                            </span>
                        </label>
                        <label class="pv-opt">
                            <input type="radio" name="payment_type" value="pay_at_spa" <?= ($pre['type'] === 'pay_at_spa' || $state === 'spa') ? 'checked' : '' ?>>
                            <span class="pv-opt-body">
                                <b>Pay at Spa (Cash)</b>
                                <em><?= pv_money(0) ?> now</em>
                                <small>Pay <?= pv_money($total) ?> in cash at the front desk.</small>
                            </span>
                        </label>
                    <?php endif; ?>
                    </div>
                </section>

                <section class="bk-card" id="pvSpa" hidden>
                    <p class="bk-label-sm">Pay at Spa</p>
                    <h2 class="bk-h2">Pay in cash when you arrive</h2>
                    <p class="bk-lead">No screenshot or reference number is needed. Please bring <strong><?= pv_money($total) ?></strong> on the day of your visit. This reservation is <strong>not paid</strong> until our front desk receives and records your payment.</p>
                    <div class="bk-actions"><button type="submit" class="bk-btn bk-btn-primary" id="pvSpaBtn"><?= $state === 'spa' ? 'Keep Pay at Spa' : 'Confirm Pay at Spa' ?></button></div>
                </section>

                <section class="bk-card" id="pvStep2" hidden>
                    <p class="bk-label-sm">Send Payment</p>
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
                    <p class="bk-label-sm">Payment Proof</p>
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
                    <div class="bk-actions"><button type="submit" class="bk-btn bk-btn-primary" id="pvSubmit"><?= $s['last_rejected'] ? 'Resubmit Payment Proof' : 'Submit Payment Proof' ?></button></div>
                    <p class="bk-note">Submitting proof does not confirm your payment. Our team verifies every screenshot and reference number first, then confirms your booking.</p>
                </section>
            </div>

            <aside class="bk-card bk-summary">
                <p class="bk-label-sm">Payment Summary</p>
                <dl class="bk-dl">
                    <?php if ($voucherDisc > 0): ?><div><dt>Appointment amount</dt><dd><?= pv_money($total + $voucherDisc) ?></dd></div>
                    <div><dt>Voucher discount</dt><dd>&minus;<?= pv_money($voucherDisc) ?></dd></div><?php endif; ?>
                    <div><dt>Total appointment amount</dt><dd><?= pv_money($total) ?></dd></div>
                    <?php if ($extra > 0): ?><div><dt>Includes extra guest charge</dt><dd><?= pv_money($extra) ?></dd></div><?php endif; ?>
                    <?php if ($s['received'] > 0): ?><div><dt>Already paid</dt><dd><?= pv_money($s['received']) ?></dd></div><?php endif; ?>
                    <div><dt>Selected option</dt><dd id="sumOpt">&mdash;</dd></div>
                    <div><dt>Remaining balance</dt><dd id="sumRem">&mdash;</dd></div>
                </dl>
                <div class="bk-total"><span>Required now:</span><b id="sumReq">&mdash;</b></div>
                <p class="bk-fine">Amounts are calculated and checked by our server.</p>
            </aside>
        </div>
        <p class="bk-note pv-later">Not ready to choose? You can <a href="<?= e(cu_url('/booking-confirmation.php?id=' . $id)) ?>">view your booking</a> now and pay later from My Payments.</p>
    </form>
<?php endif; ?>
</main>
<script type="application/json" id="pvData"><?= json_encode(['total' => $total, 'down' => $down ? $down['required'] : null, 'downRem' => $down ? $down['remaining'] : null, 'balance' => $bal ? $bal['required'] : null], $jsonFlags) ?></script>
<?php require __DIR__ . '/includes/footer.php';