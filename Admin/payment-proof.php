<?php
declare(strict_types=1);

/*
 * Payment screenshots are stored outside public access (storage/payment-proofs is deny-all).
 * This endpoint is the only way to view one, and it requires an active administrator session.
 */
require_once __DIR__ . '/includes/auth-check.php';
require_once __DIR__ . '/includes/billing-data.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
if (!bill_can_authorize()) {
    http_response_code(403);
    exit('Your account is not permitted to view payment proofs.');
}
if ($id < 1 || !pv_ready($pdo)) {
    http_response_code(404);
    exit('Not found');
}
$st = $pdo->prepare('SELECT screenshot_path FROM payments WHERE id = ? AND verification_status IS NOT NULL');
$st->execute([$id]);
$path = $st->fetchColumn();
pv_serve_proof($path === false ? null : (string)$path); 