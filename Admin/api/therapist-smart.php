<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/therapists-data.php';

api_guard();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}
$id = (int)($_GET['appointment_id'] ?? 0);
if ($id < 1) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Select an appointment.']);
    exit;
}
try {
    $pdo = db();
    if (!sa_authorize($pdo, (int)($_SESSION['admin_id'] ?? 0))) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Only an active administrator account can use therapist recommendations.']);
        exit;
    }
    $r = sa_plan($pdo, $id, !empty($_GET['replan']));
} catch (Throwable $e) {
    error_log('[BVO smart assignment] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to calculate recommendations right now.']);
    exit;
}
if (empty($r['ok'])) {
    http_response_code(422);
}
echo json_encode($r);
