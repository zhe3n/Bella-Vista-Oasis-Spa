<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/customer-session.php';
require_once __DIR__ . '/../../Admin/includes/payment-verification.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') cu_redirect('/payments.php');
if (!cu_logged_in()) {
    cu_flash('error', 'Please sign in to submit a payment.');
    cu_redirect('/login.php');
}

$cid  = (int)$_SESSION['customer_id'];
$id   = (int)($_POST['appointment_id'] ?? 0);
$back = '/payment.php?id=' . $id;

function pay_fail(string $msg, string $back): never
{
    cu_set_old([
        'payment_type'   => (string)($_POST['payment_type'] ?? ''),
        'payment_method' => (string)($_POST['payment_method'] ?? ''),
        'amount'         => (string)($_POST['amount'] ?? ''),
        'reference'      => (string)($_POST['reference'] ?? ''),
    ]);
    cu_flash('error', $msg);
    cu_redirect($back);
}

if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) pay_fail('That upload was too large. Screenshots must be 5 MB or smaller.', '/payments.php');
if (!csrf_verify()) pay_fail('Your session expired. Please try again.', $back);
if ($id < 1) pay_fail('That reservation could not be found.', '/payments.php');
if (cu_rate_count('paysub', (string)$cid, 60) >= 12) pay_fail('Too many attempts. Please try again later or contact the concierge.', $back);
cu_rate_hit('paysub', (string)$cid);

$type = (string)($_POST['payment_type'] ?? '');
if ($type === 'pay_at_spa') {
    $r = pv_choose_cash(db(), $cid, $id);
    if (!$r['ok']) pay_fail((string)$r['error'], $back);
    cu_clear_old();
    cu_flash('success', 'Pay at Spa selected. Please bring your cash payment on the day of your visit.');
    cu_redirect('/payment.php?id=' . $id . '&spa=1');
}

$file = $_FILES['screenshot'] ?? null;
if (is_array($file) && (int)($file['error'] ?? 0) === UPLOAD_ERR_OK && !is_uploaded_file((string)$file['tmp_name'])) {
    pay_fail('The screenshot upload was not valid. Please try again.', $back);
}

$res = pv_submit(db(), $cid, $id, $_POST, is_array($file) ? $file : null);
if (!$res['ok']) pay_fail((string)$res['error'], $back);

cu_clear_old();
cu_flash('success', $res['resubmitted'] ? 'Corrected payment proof submitted. It is pending verification.' : 'Payment proof submitted. It is pending verification.');
cu_redirect('/payment.php?id=' . $id . '&submitted=1');     