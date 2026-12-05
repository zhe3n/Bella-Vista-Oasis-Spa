<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/dashboard-data.php';

api_guard();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$today  = dash_today();
$period = (string)($_GET['period'] ?? 'all');
if (!isset(dash_periods()[$period])) {
    $period = 'all';
}

$suiteDate = (string)($_GET['suite_date'] ?? '');
$validDate = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $suiteDate, $m) === 1 && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
if (!$validDate) {
    $suiteDate = $today;
}
$suiteTime = (string)($_GET['suite_time'] ?? '');
if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $suiteTime, $tm) === 1) {
    $suiteMin = (int)$tm[1] * 60 + (int)$tm[2];
} else {
    $suiteMin = dash_clock_minutes();
}

try {
    $pdo       = db();
    $yesterday = date('Y-m-d', strtotime($today . ' -1 day'));
    $stats     = get_dashboard_stats($pdo, $today, $yesterday);
    $view      = dash_stat_view($stats, $today);
    $trend     = get_week_trend($pdo, $today);
    $dist      = get_distribution($pdo, $period, $today);
    $suites    = ($suiteDate === $today && $suiteMin === dash_clock_minutes()) ? $stats['suites'] : dash_suites($pdo, $suiteDate, $suiteMin);

    echo json_encode([
        'ok'    => true,
        'now'   => [
            'date'     => $today,
            'label'    => date('l, F j, Y'),
            'greeting' => dash_greeting(),
            'time'     => date('H:i'),
        ],
        'stats' => $view,
        'extra' => ['members' => $stats['members'], 'lifetime' => $stats['lifetime']],
        'trend' => $trend,
        'dist'  => ['html' => render_distribution($dist), 'total' => $dist['total'], 'label' => $dist['label'], 'period' => $dist['period']],
        'suites' => [
            'html'      => render_suites($suites),
            'available' => $suites['available'],
            'total'     => $suites['total'],
            'label'     => dash_clock_label($suites['minutes']) . ' · ' . date('M j, Y', strtotime($suites['date'])),
            'is_now'    => $suiteDate === $today && $suiteMin === dash_clock_minutes(),
            'gap'       => $suites['gap'],
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[BVO dashboard-live] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to refresh the dashboard right now.']);
}