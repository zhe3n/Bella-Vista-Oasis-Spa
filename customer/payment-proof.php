<?php
declare(strict_types=1);
/* Owner-only screenshot viewer: a customer can only open proofs from their own payments. */
require_once __DIR__ . '/includes/customer-auth-check.php';
require_once __DIR__ . '/../Admin/includes/payment-verification.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
if ($id < 1 || !pv_ready($pdo)) {
    http_response_code(404);
    exit('Not found');
}
$st = $pdo->prepare('SELECT screenshot_path FROM payments WHERE id = ? AND customer_id = ? AND verification_status IS NOT NULL');
$st->execute([$id, (int)$currentCustomer['id']]);
$path = $st->fetchColumn();
pv_serve_proof($path === false ? null : (string)$path);