<?php
$pageTitle = $pageTitle ?? 'Bella Vista Oasis';
$activeNav = $activeNav ?? '';
$flash = cu_take_flash();
$contactEmail = cu_setting('contact_email');
$contactPhone = cu_setting('contact_phone');
$pvBanner = null;
if (!empty($_SESSION['customer_id'])) {
    try {
        require_once __DIR__ . '/../../Admin/includes/payment-verification.php';
        $pvc = pv_customer_counts(db(), (int)$_SESSION['customer_id']);
        if ($pvc['rejected'] > 0) {
            $pvBanner = ['rejected', 'Your payment proof for ' . $pvc['rejected_code'] . ' was rejected. Please resubmit your payment proof.', cu_url('/payment.php?id=' . $pvc['rejected_id']), 'Resubmit Payment Proof'];
        } elseif ($pvc['pending'] > 0) {
            $pvBanner = ['info', 'You have ' . $pvc['pending'] . ' payment' . ($pvc['pending'] > 1 ? 's' : '') . ' pending verification.', cu_url('/payments.php'), 'View status'];
        }
    } catch (Throwable $e) {
        $pvBanner = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pageTitle) ?> | Bella Vista Oasis</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(cu_url('/assets/css/customer-login.css')) ?>?v=<?= e((string)@filemtime(__DIR__ . '/../assets/css/customer-login.css')) ?>">

    <link rel="stylesheet" href="<?= e(cu_url('/assets/css/customer-register.css')) ?>?v=<?= e((string)@filemtime(__DIR__ . '/../assets/css/customer-register.css')) ?>">

    <link rel="stylesheet" href="<?= e(cu_url('/assets/css/customer-responsive.css')) ?>?v=<?= e((string)@filemtime(__DIR__ . '/../assets/css/customer-responsive.css')) ?>">

    <link rel="stylesheet" href="<?= e(cu_url('/assets/css/customer-header.css')) ?>?v=<?= e((string)@filemtime(__DIR__ . '/../assets/css/customer-header.css')) ?>">

    <?php foreach (($pageStyles ?? []) as $css): ?>
        <link rel="stylesheet" href="<?= e(cu_url('/assets/css/' . $css)) ?>?v=<?= e((string)@filemtime(__DIR__ . '/../assets/css/' . $css)) ?>">
    <?php endforeach; ?>

    <script src="<?= e(cu_url('/assets/js/customer-header.js')) ?>?v=<?= e((string)@filemtime(__DIR__ . '/../assets/js/customer-header.js')) ?>" defer></script>

</head>

<body>

<div class="cu-topbar">
    <div class="cu-topbar-in">

        <span>
            <?php
            $l1 = cu_setting('address_line1');
            $l3 = cu_setting('address_line3');

            echo e(trim(
                $l1 .
                ($l1 !== '' && $l3 !== '' ? ' · ' : '') .
                $l3
            ));
            ?>
        </span>

        <span class="cu-topbar-contact">

            <?php if ($contactPhone !== ''): ?>
                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contactPhone)) ?>">
                    <?= e($contactPhone) ?>
                </a>
            <?php endif; ?>

            <?php if ($contactEmail !== ''): ?>
                <a href="mailto:<?= e($contactEmail) ?>">
                    <?= e($contactEmail) ?>
                </a>
            <?php endif; ?>

        </span>

    </div>
</div>

<?php $bvhIn = !empty($_SESSION['customer_id']); ?>
<header class="bvh" id="bvh">
    <div class="bvh-in">

        <a class="bvh-brand" href="<?= e(cu_url('/landing.php')) ?>" aria-label="Bella Vista Oasis - Home">
            <img src="<?= e(cu_url('/assets/images/bella-vista-logo.png')) ?>" alt="" width="46" height="46">
            <span>
                <strong>Bella Vista</strong>
                <small>Oasis Spa &amp; Sanctuary</small>
            </span>
        </a>

        <button class="bvh-toggle" type="button" aria-expanded="false" aria-controls="bvhNav" aria-label="Open menu">
            <span></span><span></span><span></span>
        </button>

        <div class="bvh-panel" id="bvhNav">
            <nav class="bvh-links" aria-label="Main">
                <a href="<?= e(cu_url('/landing.php')) ?>"<?= $activeNav === 'home' ? ' class="active" aria-current="page"' : '' ?>>Home</a>
                <a href="<?= e(cu_url('/services.php')) ?>"<?= $activeNav === 'services' ? ' class="active" aria-current="page"' : '' ?>>Services &amp; Rates</a>
                <a href="<?= e(cu_url('/book-appointment.php')) ?>"<?= $activeNav === 'book' ? ' class="active" aria-current="page"' : '' ?>>Book Appointment</a>
                <?php if ($bvhIn): ?>
                    <a href="<?= e(cu_url('/qr-checkin.php')) ?>"<?= $activeNav === 'qr' ? ' class="active" aria-current="page"' : '' ?>>QR Check-In</a>
                    <a href="<?= e(cu_url('/loyalty-rewards.php')) ?>"<?= $activeNav === 'loyalty' ? ' class="active" aria-current="page"' : '' ?>>Loyalty &amp; Rewards</a>
                    <a href="<?= e(cu_url('/payments.php')) ?>"<?= $activeNav === 'payments' ? ' class="active" aria-current="page"' : '' ?>>My Payments</a>
                <?php endif; ?>
                <a href="<?= e(cu_url('/help-support.php')) ?>"<?= $activeNav === 'help' ? ' class="active" aria-current="page"' : '' ?>>Help / Support</a>
            </nav>

            <div class="bvh-actions">
                <?php if ($bvhIn): ?>
                    <a class="bvh-btn bvh-btn-grad<?= $activeNav === 'sanctuary' ? ' is-active' : '' ?>" href="<?= e(cu_url('/dashboard.php')) ?>">My Sanctuary</a>
                    <form class="bvh-logout-form" method="post" action="<?= e(cu_url('/auth/logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button class="bvh-logout" type="submit">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                            Log Out
                        </button>
                    </form>
                <?php else: ?>
                    <a class="bvh-btn bvh-btn-soft" href="<?= e(cu_url('/login.php')) ?>">Sign In</a>
                    <a class="bvh-btn bvh-btn-grad" href="<?= e(cu_url('/register.php')) ?>">Enroll as Guest</a>
                <?php endif; ?>
            </div>
        </div>

    </div>
</header>
<?php if ($pvBanner): ?>
<div class="pv-banner<?= $pvBanner[0] === 'info' ? ' info' : '' ?>" role="status"><div class="pv-banner-in"><svg class="pv-banner-ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.8v.1"/></svg><span class="pv-banner-text"><?= e($pvBanner[1]) ?></span> <a class="pv-banner-link" href="<?= e($pvBanner[2]) ?>"><?= e($pvBanner[3]) ?><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></div></div>
<link rel="stylesheet" href="<?= e(cu_url('/assets/css/payment.css')) ?>?v=<?= e((string)@filemtime(__DIR__ . '/../assets/css/payment.css')) ?>">
<?php endif; ?>

<div id="cuToast"
     class="cu-toast"
     role="status"
     aria-live="polite">
</div>