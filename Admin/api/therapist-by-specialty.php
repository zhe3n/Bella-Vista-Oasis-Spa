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

$serviceId = (int)($_GET['service_id'] ?? 0);
if ($serviceId < 1) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Select a treatment first.']);
    exit;
}

$date = trim((string)($_GET['date'] ?? ''));
if (!$date) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Select a date first.']);
    exit;
}

$pdo = db();
try {
    if (!ta_ready($pdo)) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'Run database/therapist-assignment-extensions.sql first.']);
        exit;
    }

    // Get service name for specialty matching
    $stmt = $pdo->prepare('SELECT service_name FROM services WHERE id = ?');
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    if (!$service) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Treatment not found.']);
        exit;
    }
    $serviceName = (string)$service['service_name'];

    $base = ta_base($pdo);
    $s = appt_minutes((string)$_GET['start'] ?? '00:00');
    $e = appt_minutes((string)$_GET['end'] ?? '23:59');
    $apptId = (int)($_GET['appointment_id'] ?? 0);

    $out = [];
    foreach ($base['th'] as $tid => $t) {
        // Check if therapist has matching specialization for this service
        $compat = ta_compat((string)$t['specialization'], $serviceName);

        // Also check if therapist is eligible for the given date/time
        $el = ta_eligibility($pdo, $base, $tid, $date, $s, $e, $apptId, $serviceName);

        $out[] = [
            'id' => $tid,
            'name' => (string)$t['full_name'],
            'specialization' => (string)$t['specialization'],
            'compatible' => $compat,
            'eligible' => $el['eligible'],
            'reason' => $el['reason'],
            'status' => (string)$t['availability_status'],
        ];
    }

    // Sort: compatible & eligible first, then by name
    usort($out, function ($a, $b) {
        $ac = ($a['compatible'] && $a['eligible']) ? 0 : 1;
        $bc = ($b['compatible'] && $b['eligible']) ? 0 : 1;
        return $ac <=> $bc ?: strcmp($a['name'], $b['name']);
    });

    echo json_encode(['ok' => true, 'service' => $serviceName, 'therapists' => $out]);
} catch (Throwable $e) {
    error_log('[BVO therapist by specialty] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to load therapists right now.']);
    exit;
}