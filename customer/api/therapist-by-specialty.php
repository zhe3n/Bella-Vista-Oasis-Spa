<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/booking-bridge.php';

cu_api_guard();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        cu_json(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = db();

    $serviceId = (int)($_GET['service_id'] ?? 0);
    if ($serviceId < 1) {
        cu_json(['ok' => false, 'error' => 'Select a treatment first.'], 422);
    }

    $date = trim((string)($_GET['date'] ?? ''));
    if (!$date || !av_valid_date($date)) {
        cu_json(['ok' => false, 'error' => 'Select a valid date first.'], 422);
    }

    // Get service name for specialty matching
    $stmt = $pdo->prepare('SELECT service_name FROM services WHERE id = ?');
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    if (!$service) {
        cu_json(['ok' => false, 'error' => 'Treatment not found.'], 404);
    }
    $serviceName = (string)$service['service_name'];

    if (!tg_ready($pdo)) {
        cu_json(['ok' => false, 'error' => 'Therapist assignment system not ready.'], 503);
    }

    $base = ta_base($pdo);
    $start = 0;
    $end = 1439; // Full day
    $apptId = 0;

    $out = [];
    foreach ($base['th'] as $tid => $t) {
        // Check if therapist has matching specialization for this service
        $compat = ta_compat((string)$t['specialization'], $serviceName);

        // ONLY include compatible therapists
        if (!$compat) {
            continue;
        }

        // Also check if therapist is eligible for the given date/time
        $el = ta_eligibility($pdo, $base, $tid, $date, $start, $end, $apptId, $serviceName);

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

    cu_json(['ok' => true, 'service' => $serviceName, 'therapists' => $out]);
} catch (Throwable $e) {
    error_log('[BVO customer therapist by specialty] ' . $e->getMessage());
    cu_json(['ok' => false, 'error' => 'Unable to load therapists right now.'], 500);
}