<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';
require_once __DIR__ . '/includes/billing-data.php';
require_once __DIR__ . '/includes/payment-verification.php';
require_once __DIR__ . '/assets/icons/icons.php';

$pdo     = db();
$adminId = (int)$_SESSION['admin_id'];
$ready   = bill_ready($pdo);
$pvReady = pv_ready($pdo);
$services = [];
$catalog  = [];

try {
    $notifications = get_notifications($pdo, $adminId);
    $services      = $pdo->query('SELECT id, service_name FROM services ORDER BY service_name ASC')->fetchAll();
} catch (Throwable $e) {
    error_log('[BVO payments] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    exit('Unable to load Payment Management right now.');
}

$adminName = (string)($_SESSION['admin_name'] ?? 'Administrator');
$canAuth   = bill_can_authorize();

$pageTitle     = 'Payment Management';
$crumb         = 'Payment Management';
$extraStyles   = [
    url('/assets/css/payments.css') . '?v=' . (string)@filemtime(__DIR__ . '/assets/css/payments.css'),
    url('/assets/css/payments-responsive.css') . '?v=' . (string)@filemtime(__DIR__ . '/assets/css/payments-responsive.css'),
    url('/assets/css/payment-verification.css') . '?v=' . (string)@filemtime(__DIR__ . '/assets/css/payment-verification.css'),
];
$footerScripts = [
    url('/assets/js/payments.js') . '?v=' . (string)@filemtime(__DIR__ . '/assets/js/payments.js'),
    url('/assets/js/payment-verification.js') . '?v=' . (string)@filemtime(__DIR__ . '/assets/js/payment-verification.js'),
];
require __DIR__ . '/includes/header.php';
?>
<div id="payApp" class="pay-app"
     data-ready="<?= $ready ? '1' : '0' ?>"
     data-can-auth="<?= $canAuth ? '1' : '0' ?>"
     data-admin="<?= e($adminName) ?>"
     data-receipt="<?= e(url('/payment-receipt.php')) ?>"
     data-calendar="<?= e(url('/appointment-calendar.php')) ?>"
     data-settings="<?= e(url('/settings.php')) ?>"
     data-pv-ready="<?= $pvReady ? '1' : '0' ?>">

<?php if (!$ready): ?>
    <div class="pay-setup" role="alert">
        <strong>Payment Management needs a one-time database update.</strong>
        <span>Open phpMyAdmin, select <code>bella_vista_oasis</code>, go to Import, and run <code>database/payment_management_migration.sql</code>. Then refresh this page.</span>
    </div>
<?php endif; ?>

<!-- Compact Header -->
<section class="pay-hero">
    <div class="pay-hero-text">
        <h1 class="page-title">Billing & Transactions</h1>
        <p class="page-sub">Manage payments, verify online submissions, and track financial activity.</p>
        <span class="pay-terminal"><span class="pay-dot"></span>Terminal 01 · <?= e($adminName) ?> (Active Shift)</span>
    </div>
    <div class="pay-hero-actions">
        <a class="btn btn-grad btn-sm" href="<?= e(url('/appointment-calendar.php')) ?>"><?= icon('plus') ?>New Walk-in / Booking</a>
        <button type="button" class="btn btn-outline btn-sm" id="btnDrawer"><?= icon('wallet') ?>Reconcile Drawer</button>
        <a class="btn btn-outline btn-sm" id="btnExport" href="#"><?= icon('download') ?>Export Manifest</a>
        <button type="button" class="btn btn-grad btn-sm" id="btnNewCharge"><?= icon('plus') ?>New Charge / Invoice</button>
    </div>
</section>

<!-- Essential KPI Cards -->
<section class="pay-stats" aria-label="Financial summary">
    <article class="pay-stat">
        <div class="pay-stat-top"><p class="label-small">Today's Revenue</p><span class="pay-stat-ico"><?= icon('wallet') ?></span></div>
        <p class="pay-stat-val" id="stGross">₱0.00</p>
    </article>
    <article class="pay-stat">
        <div class="pay-stat-top"><p class="label-small">Outstanding Balance</p><span class="pay-stat-ico"><?= icon('shield') ?></span></div>
        <p class="pay-stat-val" id="stEscrow">₱0.00</p>
        <p class="pay-stat-foot"><span id="stEscrowCount">0 open folios</span></p>
    </article>
    <article class="pay-stat">
        <div class="pay-stat-top"><p class="label-small">Pending Verification</p><span class="pay-stat-ico"><?= icon('clock') ?></span></div>
        <p class="pay-stat-val" id="stPending">0</p>
        <p class="pay-stat-foot"><span id="stPendingDetail">awaiting approval</span></p>
    </article>
    <article class="pay-stat">
        <div class="pay-stat-top"><p class="label-small">Open Folios</p><span class="pay-stat-ico"><?= icon('clock') ?></span></div>
        <p class="pay-stat-val" id="stOpen">0</p>
        <p class="pay-stat-foot"><span id="stActive">active guest folios</span></p>
    </article>
</section>

<!-- Online Payments + Escrow Summary: Two-column grid (70/30) -->
<div class="pay-grid">
    <div class="pay-main">
        <section class="card pay-table-card pv-card" id="pvCard" aria-label="Pending payment verification">
            <div class="pay-card-head">
                <div class="pv-title-row">
                    <h2 class="card-title">Online Payments <span class="pv-count" id="pvBadge">0</span></h2>
                </div>
            </div>
            <?php if (!$pvReady): ?>
                <div class="pv-setup" role="alert">
                    <strong>One-time update needed:</strong> import <code>database/payment_verification_migration.sql</code> in phpMyAdmin, then refresh.
                </div>
            <?php else: ?>
                <div class="pay-tabs pv-tabs" id="pvTabs" role="tablist" aria-label="Payment filter">
                    <button type="button" role="tab" class="pay-tab" data-pv-status="all">All <b id="pvCntAll">0</b></button>
                    <button type="button" role="tab" class="pay-tab is-active" data-pv-status="pending_verification">Pending <b id="pvCntPending">0</b></button>
                    <button type="button" role="tab" class="pay-tab" data-pv-status="approved">Approved <b id="pvCntApproved">0</b></button>
                    <button type="button" role="tab" class="pay-tab" data-pv-status="rejected">Rejected <b id="pvCntRejected">0</b></button>
                </div>
                <div class="table-wrap pay-table-wrap pv-wrap">
                    <table class="pay-table pv-table">
                        <thead><tr id="pvHeadRow"></tr></thead>
                        <tbody id="pvRows"></tbody>
                    </table>
                    <p class="pay-empty" id="pvEmpty" hidden>No payments waiting for verification.</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="pay-side">
        <section class="card pay-escrow" aria-label="Escrow summary">
            <div class="pay-escrow-head">
                <h2 class="card-title">Escrow & Refunds</h2>
                <button type="button" class="btn btn-outline btn-sm" id="btnLedger">View Details</button>
            </div>
            <dl class="pay-esc-list">
                <div><dt>Escrow Balance</dt><dd id="escHeld">₱0.00</dd></div>
                <div><dt>Today's Forfeitures</dt><dd id="escForfeit">0 (₱0)</dd></div>
                <div><dt>Authorized Refunds</dt><dd id="escRefund">₱0</dd></div>
            </dl>
        </section>
    </aside>
</div>

<!-- Payment Transactions: Full-width main section -->
<section class="card pay-table-card" aria-label="Payment transactions">
    <div class="pay-card-head">
        <h2 class="card-title">Payment Transactions</h2>
    </div>

    <div class="pay-tabs" id="payTabs" role="tablist">
        <button type="button" role="tab" class="pay-tab is-active" data-tab="all">All <b id="cAll">0</b></button>
        <button type="button" role="tab" class="pay-tab" data-tab="completed">Completed <b id="cCompleted">0</b></button>
        <button type="button" role="tab" class="pay-tab" data-tab="pending">Pending <b id="cPending">0</b></button>
        <button type="button" role="tab" class="pay-tab" data-tab="refunds">Refunds / Void <b id="cRefunds">0</b></button>
    </div>

    <div class="pay-filters">
        <select class="ctl" id="fRange" aria-label="Date range">
            <option value="today">Today</option>
            <option value="yesterday">Yesterday</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="custom">Custom Range</option>
            <option value="all">All Time</option>
        </select>
        <span class="pay-custom" id="customRange" hidden>
            <input type="date" class="ctl" id="fFrom" aria-label="From date">
            <input type="date" class="ctl" id="fTo" aria-label="To date">
        </span>
        <label class="pay-search">
            <?= icon('search') ?>
            <input type="search" id="fSearch" placeholder="Search guest, invoice, reservation" maxlength="80" aria-label="Search transactions">
        </label>
        <select class="ctl" id="fChannel" aria-label="Payment channel">
            <option value="">All Channels</option>
            <option value="GCash">GCash</option>
            <option value="Maya">Maya</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="Card">Card</option>
            <option value="Cash">Cash</option>
            <option value="Post to Suite">Post to Suite</option>
        </select>
        <select class="ctl" id="fService" aria-label="Treatment">
            <option value="0">All Treatments</option>
            <?php foreach ($services as $s): ?>
                <option value="<?= (int)$s['id'] ?>"><?= e((string)$s['service_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="table-wrap pay-table-wrap" id="tableWrap">
        <table class="pay-table">
            <thead>
                <tr>
                    <th data-w="120"><button type="button" class="pay-sort" data-sort="date">Invoice & Time</button></th>
                    <th data-w="160"><button type="button" class="pay-sort" data-sort="guest">Guest</button></th>
                    <th data-w="110">Channel</th>
                    <th class="num" data-w="105"><button type="button" class="pay-sort" data-sort="gross">Gross</button></th>
                    <th class="num" data-w="90">Deposit</th>
                    <th class="num" data-w="95"><button type="button" class="pay-sort" data-sort="settled">Settled</button></th>
                    <th data-w="90">Status</th>
                    <th class="num" data-w="110">Action</th>
                </tr>
            </thead>
            <tbody id="payRows"></tbody>
        </table>
        <p class="pay-empty" id="payEmpty" hidden>No transactions match these filters.</p>
    </div>

    <div class="table-foot">
        <span id="payShowing">Showing 0 of 0 transactions</span>
        <div class="pager" id="payPager"></div>
    </div>
</section>
</div>

<!-- Modals (unchanged functionality) -->
<div class="modal" id="pvCashModal" role="dialog" aria-modal="true" aria-labelledby="pvcTitle" hidden>
    <div class="modal-card pv-cash-card">
        <header class="modal-head">
            <div>
                <p class="label-small">Pay at Spa</p>
                <h2 class="card-title" id="pvcTitle">Record cash received</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>
        <div id="pvcFacts" class="pv-facts"></div>
        <div class="pv-cash-fields">
            <label class="label-small" for="pvcAmount">Amount received (PHP)</label>
            <input type="text" id="pvcAmount" inputmode="decimal" autocomplete="off" class="pv-input">
            <label class="label-small" for="pvcNotes">Note (optional)</label>
            <input type="text" id="pvcNotes" maxlength="200" class="pv-input" placeholder="e.g. Received by front desk">
            <p class="pay-hint">Recorded under your name with today&rsquo;s date. The appointment is marked fully paid only when the whole balance has been received.</p>
        </div>
        <div class="form-error" id="pvcError" role="alert" hidden></div>
        <div class="modal-foot modal-foot-end">
            <button type="button" class="btn btn-outline btn-sm" data-close>Cancel</button>
            <button type="button" class="btn btn-grad btn-sm" id="pvcSave">Record Cash Payment</button>
        </div>
    </div>
</div>

<div class="modal" id="pvModal" role="dialog" aria-modal="true" aria-labelledby="pvmTitle" hidden>
    <div class="modal-card modal-xl pv-modal">
        <header class="modal-head">
            <div>
                <p class="label-small" id="pvmKicker">Payment verification</p>
                <h2 class="card-title" id="pvmTitle">Review payment</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>
        <div class="pv-review">
            <div class="pv-review-info">
                <div class="pv-alert" id="pvmBlocked" role="alert" hidden></div>
                <div class="pv-mismatch" id="pvmMismatch" role="alert" hidden></div>
                <div id="pvmFacts"></div>
                <div id="pvmDecision" class="pv-decision" hidden></div>
                <div id="pvmSummary" class="pv-summary" hidden></div>
                <div id="pvmHistory" class="pv-history" hidden></div>
            </div>
            <figure class="pv-shot" id="pvmShotBox">
                <a id="pvmShotLink" href="#" target="_blank" rel="noopener" title="Open full size"><img id="pvmShot" alt="Customer payment screenshot"></a>
                <figcaption id="pvmShotCap">Customer-uploaded screenshot (click to enlarge)</figcaption>
                <p class="pv-shot-missing" id="pvmShotMissing" hidden>The screenshot file is missing from storage.</p>
            </figure>
        </div>
        <div class="form-error" id="pvmError" role="alert" hidden></div>
        <section class="pv-actions" id="pvmActions" hidden>
            <label class="pv-check"><input type="checkbox" id="pvmVerified"> <span>I checked the screenshot, the amount and the reference number against our payment records.</span></label>
            <div class="pv-reject-box" id="pvmRejectBox" hidden>
                <label for="pvmReason" class="label-small">Rejection reason (shown to the customer)</label>
                <textarea id="pvmReason" rows="3" maxlength="255" placeholder="Example: The reference number does not match the amount shown in the screenshot."></textarea>
            </div>
            <div class="modal-foot modal-foot-end">
                <button type="button" class="btn btn-outline btn-sm" id="pvmCancelReject" hidden>Back</button>
                <button type="button" class="btn btn-danger-soft btn-sm" id="pvmReject">Reject Payment</button>
                <button type="button" class="btn btn-grad btn-sm" id="pvmApprove" disabled>Approve Payment</button>
            </div>
        </section>
    </div>
</div>

<div class="modal" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="dmTitle" hidden>
    <div class="modal-card modal-lg">
        <header class="modal-head">
            <div>
                <p class="label-small" id="dmKicker">Transaction</p>
                <h2 class="card-title" id="dmTitle">Transaction Details</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>
        <div id="dmBody"></div>
        <div class="form-error" id="dmError" role="alert" hidden></div>
        <form id="reverseForm" class="pay-reverse" hidden novalidate>
            <div class="field field-full">
                <label for="rvReason" id="rvLabel">Reason</label>
                <textarea id="rvReason" rows="2" maxlength="255" placeholder="Explain why (recorded in the audit trail)"></textarea>
            </div>
            <div class="modal-foot modal-foot-end">
                <button type="button" class="btn btn-outline btn-sm" id="rvCancel">Cancel</button>
                <button type="submit" class="btn btn-danger-soft btn-sm" id="rvSubmit">Confirm</button>
            </div>
        </form>
        <footer class="modal-foot" id="dmFoot"></footer>
    </div>
</div>

<div class="modal" id="folioModal" role="dialog" aria-modal="true" aria-labelledby="folioTitle" hidden>
    <div class="modal-card pay-folio" id="folioCard">
        <header class="pos-head">
            <div class="pos-head-text">
                <p class="label-small">POS Terminal</p>
                <h2 class="card-title" id="folioTitle">Quick Settle Folio</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>

        <div class="pos-folio-pick">
            <div class="field">
                <label for="folioSelect">Select Active Folio</label>
                <select id="folioSelect"><option value="">Select a guest and appointment</option></select>
            </div>
            <p class="pay-hint" id="folioEmpty">Confirmed or completed appointments with an unpaid balance appear here.</p>
        </div>

        <form id="settleForm" novalidate hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="settle">
            <input type="hidden" name="appointment_id" id="sfAppt" value="">
            <input type="hidden" name="payment_method" id="sfMethod" value="">
            <input type="hidden" name="idempotency_key" id="sfKey" value="">

            <div class="pos-grid">
                <section class="pos-summary" aria-label="Order summary">
                    <p class="pos-h">Order Summary</p>

                    <div class="pay-guest">
                        <strong id="fgGuest"></strong>
                        <span id="fgService"></span>
                        <span class="pay-muted" id="fgMeta"></span>
                    </div>

                    <div class="pay-lines" id="fgLines"></div>

                    <div class="pay-addons" id="addonBox" hidden>
                        <p class="label-small">Add In-Session Add-ons</p>
                        <div id="addonList"></div>
                    </div>

                    <div class="pay-disc">
                        <div class="field">
                            <label for="sfDisc">Discount (₱)</label>
                            <input type="number" id="sfDisc" name="discount_amount" min="0" step="0.01" inputmode="decimal" placeholder="0.00">
                        </div>
                        <div class="field">
                            <label for="sfDiscWhy">Discount Reason</label>
                            <input type="text" id="sfDiscWhy" name="discount_reason" maxlength="100" placeholder="Required if discounted">
                        </div>
                    </div>

                    <div class="pay-due">
                        <span>Balance Due</span>
                        <strong id="fgDue">₱0.00</strong>
                    </div>
                </section>

                <section class="pos-pay" aria-label="Payment">
                    <p class="pos-h">Settlement Method</p>

                    <div class="pay-methods" id="methodGrid" role="radiogroup" aria-label="Settlement method">
                        <button type="button" class="pay-method" data-method="digital" role="radio" aria-checked="false">
                            <span class="pay-method-ico"><?= icon('qr') ?></span>
                            <span class="pay-method-text"><strong>GCash / Maya QR</strong><small>Customer pays by scanning a QR code.</small></span>
                            <span class="pay-method-radio" aria-hidden="true"></span>
                        </button>
                        <button type="button" class="pay-method" data-method="Card" role="radio" aria-checked="false">
                            <span class="pay-method-ico"><?= icon('card') ?></span>
                            <span class="pay-method-text"><strong>Terminal Card</strong><small>Payment using debit or credit card through a card terminal.</small></span>
                            <span class="pay-method-radio" aria-hidden="true"></span>
                        </button>
                        <button type="button" class="pay-method" data-method="Cash" role="radio" aria-checked="false">
                            <span class="pay-method-ico"><?= icon('cash') ?></span>
                            <span class="pay-method-text"><strong>Cash</strong><small>Customer pays with physical cash at the counter.</small></span>
                            <span class="pay-method-radio" aria-hidden="true"></span>
                        </button>
                        <button type="button" class="pay-method" data-method="Post to Suite" role="radio" aria-checked="false">
                            <span class="pay-method-ico"><?= icon('bed') ?></span>
                            <span class="pay-method-text"><strong>Post to Suite</strong><small>Charge the balance to the guest's suite folio to settle later.</small></span>
                            <span class="pay-method-radio" aria-hidden="true"></span>
                        </button>
                    </div>

                    <div class="pay-method-box" id="methodBox" hidden>
                        <div class="field" id="digitalRow" hidden>
                            <label for="sfDigital">Digital Channel</label>
                            <select id="sfDigital">
                                <option value="GCash">GCash</option>
                                <option value="Maya">Maya</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="pay-qr" id="qrPanel" hidden>
                            <p class="label-small" id="qrTitle">Scan to pay</p>
                            <div class="pay-qr-frame" id="qrFrame">
                                <img id="qrImg" alt="" hidden>
                                <p class="pay-qr-empty" id="qrEmpty">No QR uploaded for this channel yet.</p>
                            </div>
                            <p class="pay-qr-amount">Amount to pay <strong id="qrAmount">₱0.00</strong></p>
                            <p class="pay-hint">Ask the guest to scan this QR and enter the exact amount. After they pay, enter the reference number from their receipt below.</p>
                            <div class="pay-qr-actions">
                                <label class="btn btn-outline btn-sm" for="qrFile"><span id="qrUploadLabel">Upload QR</span></label>
                                <input type="file" id="qrFile" accept="image/png,image/jpeg,image/webp" hidden>
                                <button type="button" class="btn btn-outline btn-sm btn-danger-soft" id="qrRemove" hidden>Remove</button>
                            </div>
                        </div>
                        <div class="field" id="amountRow">
                            <label for="sfAmount">Amount Received (₱)</label>
                            <input type="number" id="sfAmount" name="amount" min="0.01" step="0.01" inputmode="decimal">
                        </div>
                        <div class="field" id="refRow" hidden>
                            <label for="sfRef" id="sfRefLabel">Reference Number</label>
                            <input type="text" id="sfRef" name="reference" maxlength="60" autocomplete="off">
                        </div>
                        <label class="pay-check" id="confirmRow" hidden>
                            <input type="checkbox" id="sfConfirm" name="confirmed" value="1">
                            <span id="confirmText">I confirm this payment was actually received. Bella Vista does not verify GCash, Maya, or card payments automatically.</span>
                        </label>
                        <p class="pay-hint" id="suiteNote" hidden>The full balance is posted as an authorized suite charge. It stays open until it is settled by another method.</p>
                        <div class="field">
                            <label for="sfNotes">Notes (optional)</label>
                            <input type="text" id="sfNotes" name="notes" maxlength="255">
                        </div>
                    </div>

                    <p class="pay-hint pos-pick-hint" id="methodHint">Choose how the guest is paying to continue.</p>

                    <div class="form-error" id="sfError" role="alert" hidden></div>
                    <button type="submit" class="btn btn-grad pay-submit" id="sfSubmit"><?= icon('check') ?><span>Complete & Print Thermal Slip</span></button>
                </section>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="confirmModal" role="dialog" aria-modal="true" aria-labelledby="cfTitle" hidden>
    <div class="modal-card modal-sm">
        <header class="modal-head">
            <div>
                <p class="label-small">Confirm Settlement</p>
                <h2 class="card-title" id="cfTitle">Record this payment?</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>
        <p class="confirm-text" id="cfText"></p>
        <footer class="modal-foot modal-foot-end">
            <button type="button" class="btn btn-outline btn-sm" id="cfNo">Review</button>
            <button type="button" class="btn btn-grad btn-sm" id="cfYes">Confirm & Print</button>
        </footer>
    </div>
</div>

<div class="modal" id="doneModal" role="dialog" aria-modal="true" aria-labelledby="dnTitle" hidden>
    <div class="modal-card modal-sm">
        <header class="modal-head">
            <div>
                <p class="label-small">Saved</p>
                <h2 class="card-title" id="dnTitle">Payment Recorded</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>
        <p class="confirm-text" id="dnText"></p>
        <footer class="modal-foot modal-foot-end">
            <button type="button" class="btn btn-outline btn-sm" data-close>Close</button>
            <a class="btn btn-grad btn-sm" id="dnPrint" href="#" target="_blank" rel="noopener">Print Thermal Slip</a>
        </footer>
    </div>
</div>

<div class="modal" id="drawerModal" role="dialog" aria-modal="true" aria-labelledby="drTitle" hidden>
    <div class="modal-card">
        <header class="modal-head">
            <div>
                <p class="label-small" id="drDate">Today</p>
                <h2 class="card-title" id="drTitle">Reconcile Drawer</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>
        <div id="drBody"></div>
    </div>
</div>

<div class="modal" id="ledgerModal" role="dialog" aria-modal="true" aria-labelledby="ldTitle" hidden>
    <div class="modal-card modal-xl pay-ledger-card">
        <header class="modal-head">
            <div>
                <p class="label-small">Escrow & Cancellation Policy</p>
                <h2 class="card-title" id="ldTitle">Escrow Ledger Audit</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>
        <div class="pay-ledger-wrap">
            <table class="pay-table pay-ledger">
                <thead>
                    <tr><th>Transaction</th><th>Appointment</th><th>Customer</th><th class="num">Deposit</th><th class="num">Refund</th><th class="num">Forfeited</th><th>Date</th><th>Status</th></tr>
                </thead>
                <tbody id="ldRows"></tbody>
            </table>
            <p class="pay-empty" id="ldEmpty" hidden>No deposits are on record yet.</p>
        </div>
    </div>
</div>

<div class="modal" id="tariffModal" role="dialog" aria-modal="true" aria-labelledby="tfTitle" hidden>
    <div class="modal-card">
        <header class="modal-head">
            <div>
                <p class="label-small">Therapist Incentive</p>
                <h2 class="card-title" id="tfTitle">Therapist Tariffs</h2>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('close') ?></button>
        </header>
        <p class="confirm-text" id="tfRate"></p>
        <div class="pay-ledger-wrap">
            <table class="pay-table">
                <thead><tr><th>Add-on</th><th class="num">Price</th><th class="num">Therapist Commission</th></tr></thead>
                <tbody id="tfRows">
                    <?php foreach ($catalog as $c): ?>
                        <tr data-price="<?= e((string)$c['price']) ?>" data-comm="<?= (int)$c['commissionable'] ?>">
                            <td><?= e((string)$c['addon_name']) ?></td>
                            <td class="num">₱<?= e(number_format((float)$c['price'], 2)) ?></td>
                            <td class="num tf-comm"></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (!$catalog): ?><p class="pay-empty">No active add-ons are configured.</p><?php endif; ?>
        </div>
        <p class="pay-hint" id="tfMonth"></p>
        <footer class="modal-foot modal-foot-end">
            <a class="btn btn-outline btn-sm" href="<?= e(url('/settings.php')) ?>">Open Settings</a>
            <button type="button" class="btn btn-grad btn-sm" data-close>Done</button>
        </footer>
    </div>
</div>

</div>
<?php require __DIR__ . '/includes/footer.php'; ?>